<?php

namespace App\Controller;

use App\Dto\CreateEnquiryInput;
use App\Enum\SiteSettingKey;
use App\Entity\Enquiry;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\SiteSettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use stdClass;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/v1', name: 'api_v1_')]
final class PublicApiController extends AbstractController
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ProductRepository $products,
        private readonly SiteSettingRepository $settings,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        #[Autowire(service: 'limiter.enquiry_submission')]
        private readonly RateLimiterFactory $enquiryLimiter,
    ) {
    }

    #[Route('/settings', name: 'settings', methods: ['GET'])]
    public function settings(): JsonResponse
    {
        $publicKeys = SiteSettingKey::publicValues();
        $values = array_fill_keys($publicKeys, null);
        foreach ($this->settings->findPublicByKeys($publicKeys) as $setting) {
            $values[$setting->getKey()] = $setting->getValue();
        }

        return $this->json(['data' => $values]);
    }

    #[Route('/categories', name: 'categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        $items = array_map(static fn ($category): array => [
            'name' => $category->getName(),
            'slug' => $category->getSlug(),
            'description' => $category->getDescription(),
        ], $this->categories->findPublishedOrdered());

        return $this->json(['data' => $items]);
    }

    #[Route('/products', name: 'products', methods: ['GET'])]
    public function products(Request $request): JsonResponse
    {
        $query = $request->query->all();
        $category = $this->optionalString($query, 'category', 180);
        $search = $this->optionalString($query, 'q', 120);
        $sort = $query['sort'] ?? 'position';
        $page = $this->boundedInteger($query, 'page', 1, 1, 100000);
        $perPage = $this->boundedInteger($query, 'perPage', 12, 1, 50);
        $featured = $this->optionalBoolean($query, 'featured');

        if ($category === false || $search === false || $page === false || $perPage === false || $featured === 'invalid') {
            return $this->error('invalid_query', 'One or more query parameters are invalid.', 400);
        }

        if (!is_string($sort) || !in_array($sort, ['position', 'featured', 'name_asc', 'name_desc', 'price_asc', 'price_desc'], true)) {
            return $this->error('invalid_query', 'Sort must be position, featured, name_asc, name_desc, price_asc or price_desc.', 400);
        }

        $total = $this->products->countPublished($category, $search, $featured);
        $items = $this->products->findPublishedPage($category, $search, $featured, $sort, ($page - 1) * $perPage, $perPage);

        return $this->json([
            'data' => array_map(fn ($product): array => $this->serializeProduct($product), $items),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    #[Route('/products/{slug}', name: 'product_detail', requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'], methods: ['GET'])]
    public function product(string $slug): JsonResponse
    {
        $product = $this->products->findPublishedBySlug($slug);
        if ($product === null) {
            return $this->error('not_found', 'Product not found.', 404);
        }

        return $this->json(['data' => $this->serializeProduct($product, true)]);
    }

    #[Route('/enquiries', name: 'create_enquiry', methods: ['POST'])]
    public function createEnquiry(Request $request): JsonResponse
    {
        $clientIp = $request->getClientIp() ?? 'unknown';
        $limit = $this->enquiryLimiter->create($clientIp)->consume(1);
        if (!$limit->isAccepted()) {
            $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());

            return $this->error('rate_limited', 'Too many requests. Try again later.', 429, ['Retry-After' => (string) $retryAfter]);
        }

        if (!str_contains(strtolower($request->headers->get('Content-Type', '')), 'application/json')) {
            return $this->error('unsupported_media_type', 'Send the request as JSON.', 415);
        }

        try {
            $payload = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->error('invalid_json', 'Request body must contain valid JSON.', 400);
        }

        if (!$payload instanceof stdClass) {
            return $this->error('invalid_json', 'Request body must be a JSON object.', 400);
        }

        [$input, $typeErrors] = $this->createInput($payload);
        [$options, $optionErrors] = $this->readRequestedOptions($payload);
        $errors = [...$typeErrors, ...$optionErrors];

        foreach ($this->validator->validate($input) as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        if ($errors !== []) {
            return $this->json(['error' => ['code' => 'validation_failed', 'message' => 'Check the submitted fields.', 'fields' => $errors]], 422);
        }

        if ($input->website !== '') {
            return $this->json(['data' => ['received' => true]], 202);
        }

        $product = null;
        if ($input->productSlug !== null) {
            $product = $this->products->findPublishedBySlug($input->productSlug);
            if ($product === null) {
                return $this->json([
                    'error' => [
                        'code' => 'validation_failed',
                        'message' => 'Check the submitted fields.',
                        'fields' => ['productSlug' => ['Choose an available product or leave the product address empty.']],
                    ],
                ], 422);
            }
        }

        $enquiry = new Enquiry(
            $input->name,
            $input->preferredContactMethod,
            $input->message,
            $input->phone,
            $input->email,
            $options,
            $product,
        );
        $this->entityManager->persist($enquiry);
        $this->entityManager->flush();

        return $this->json(['data' => ['received' => true]], 202);
    }

    private function createInput(stdClass $payload): array
    {
        $errors = [];
        $read = static function (string $key, bool $optional = false) use ($payload, &$errors): ?string {
            if (!property_exists($payload, $key) || $payload->{$key} === null) {
                return $optional ? null : '';
            }

            if (!is_string($payload->{$key})) {
                $errors[$key][] = 'This field must be a string.';

                return $optional ? null : '';
            }

            $value = trim($payload->{$key});

            return $optional && $value === '' ? null : $value;
        };

        $input = new CreateEnquiryInput(
            $read('name') ?? '',
            $read('preferredContactMethod') ?? '',
            $read('phone', true),
            $read('email', true),
            $read('message') ?? '',
            $read('productSlug', true),
            $read('website') ?? '',
        );

        return [$input, $errors];
    }

    private function readRequestedOptions(stdClass $payload): array
    {
        if (!property_exists($payload, 'requestedOptions')) {
            return [[], []];
        }

        if (!$payload->requestedOptions instanceof stdClass) {
            return [[], ['requestedOptions' => ['Requested options must be an object.']]];
        }

        $options = get_object_vars($payload->requestedOptions);
        $errors = [];
        if (count($options) > 20) {
            $errors['requestedOptions'][] = 'No more than 20 options may be submitted.';
        }

        foreach ($options as $key => $value) {
            if (strlen((string) $key) > 64 || !preg_match('/^[A-Za-z0-9_.-]+$/', (string) $key)) {
                $errors['requestedOptions'][] = 'Option names may contain letters, numbers, dots, underscores and hyphens, up to 64 characters.';
                break;
            }
            if (!is_string($value) || mb_strlen($value) > 200) {
                $errors['requestedOptions'][] = 'Each option value must be text of 200 characters or fewer.';
                break;
            }
        }

        $encoded = json_encode($options);
        if ($encoded === false || strlen($encoded) > 5000) {
            $errors['requestedOptions'][] = 'Requested options are too large.';
        }

        return [$options, $errors];
    }

    private function serializeProduct(object $product, bool $withDescription = false): array
    {
        $data = [
            'name' => $product->getName(),
            'slug' => $product->getSlug(),
            'shortDescription' => $product->getShortDescription(),
            'category' => [
                'name' => $product->getCategory()->getName(),
                'slug' => $product->getCategory()->getSlug(),
            ],
            'configurationOptions' => $product->getConfigurationOptions(),
            'featured' => $product->isFeatured(),
            'priceFrom' => $product->getPriceFrom(),
            'currency' => $product->getCurrency(),
            'availabilityStatus' => $product->getAvailabilityStatus(),
            'photos' => array_map(fn ($photo): array => $this->serializePhoto($photo), $product->getPhotos()->toArray()),
        ];

        if ($withDescription) {
            $data['description'] = $product->getDescription();
            $data['seoTitle'] = $product->getSeoTitle();
            $data['seoDescription'] = $product->getSeoDescription();
        }

        return $data;
    }

    private function serializePhoto(object $photo): array
    {
        $segments = explode('/', trim($photo->getStoragePath(), '/'));
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || !preg_match('/^[A-Za-z0-9._-]+$/', $segment)) {
                return [
                    'url' => null,
                    'alt' => $photo->getAltText(),
                    'position' => $photo->getPosition(),
                    'primary' => $photo->isPrimary(),
                    'width' => $photo->getWidth(),
                    'height' => $photo->getHeight(),
                ];
            }
        }

        return [
            'url' => '/media/'.implode('/', array_map('rawurlencode', $segments)),
            'alt' => $photo->getAltText(),
            'position' => $photo->getPosition(),
            'primary' => $photo->isPrimary(),
            'width' => $photo->getWidth(),
            'height' => $photo->getHeight(),
        ];
    }

    private function optionalString(array $query, string $key, int $maxLength): string|null|false
    {
        if (!array_key_exists($key, $query) || $query[$key] === '') {
            return null;
        }

        if (!is_string($query[$key]) || mb_strlen($query[$key]) > $maxLength) {
            return false;
        }

        $value = trim($query[$key]);

        return $value === '' ? null : $value;
    }

    private function boundedInteger(array $query, string $key, int $default, int $minimum, int $maximum): int|false
    {
        if (!array_key_exists($key, $query)) {
            return $default;
        }

        $value = filter_var($query[$key], FILTER_VALIDATE_INT);
        if ($value === false || $value < $minimum || $value > $maximum) {
            return false;
        }

        return $value;
    }

    private function optionalBoolean(array $query, string $key): bool|null|string
    {
        if (!array_key_exists($key, $query) || $query[$key] === '') {
            return null;
        }

        return match ($query[$key]) {
            'true', '1' => true,
            'false', '0' => false,
            default => 'invalid',
        };
    }

    private function error(string $code, string $message, int $status, array $headers = []): JsonResponse
    {
        return $this->json(['error' => ['code' => $code, 'message' => $message]], $status, $headers);
    }
}
