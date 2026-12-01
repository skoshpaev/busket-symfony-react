<?php

namespace App\Tests\Api;

use App\Entity\Category;
use App\Entity\Enquiry;
use App\Entity\Product;
use App\Entity\SiteSetting;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\AbstractBrowser;

final class PublicApiControllerTest extends WebTestCase
{
    private AbstractBrowser $client;
    private EntityManagerInterface $entityManager;
    private Category $publishedCategory;
    private Product $publishedProduct;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->setServerParameter('REMOTE_ADDR', sprintf('127.0.%d.%d', random_int(1, 254), random_int(1, 254)));
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        $this->publishedCategory = (new Category('Storage baskets', 'storage-baskets'))
            ->setPublished(true);
        $hiddenCategory = new Category('Hidden', 'hidden');
        $this->publishedProduct = (new Product($this->publishedCategory, 'Market Basket', 'market-basket'))
            ->setShortDescription('A handwoven basket.')
            ->setDescription('A description for the published product.')
            ->setFeatured(true)
            ->setPriceFrom('1250.00')
            ->setCurrency('ZAR')
            ->setPublished(true);
        $hiddenProduct = (new Product($this->publishedCategory, 'Draft Basket', 'draft-basket'))
            ->setPublished(false);

        $this->entityManager->persist($this->publishedCategory);
        $this->entityManager->persist($hiddenCategory);
        $this->entityManager->persist($this->publishedProduct);
        $this->entityManager->persist($hiddenProduct);
        $this->entityManager->persist(new Product($hiddenCategory, 'Hidden Category Product', 'hidden-category-product'));
        $this->entityManager->persist(new SiteSetting('contact_email', 'hello@example.test', true));
        $this->entityManager->persist(new SiteSetting('private_note', 'Never expose this', false));
        $this->entityManager->flush();
    }

    public function testHomePageRendersSearchMetadataBeforeReactRuns(): void
    {
        $this->entityManager->persist(new SiteSetting('workshop_name', 'Confirmed Workshop', true));
        $this->entityManager->persist(new SiteSetting('tagline', 'Baskets for daily life.', true));
        $this->entityManager->flush();

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('<title>Handwoven Baskets in Johannesburg | Confirmed Workshop</title>', $this->client->getResponse()->getContent());
        self::assertStringContainsString('href="http://localhost/"', $this->client->getResponse()->getContent());
        self::assertStringContainsString('<h1>Baskets for daily life.</h1>', $this->client->getResponse()->getContent());
        self::assertStringContainsString('"@type":"WebSite"', $this->client->getResponse()->getContent());
    }

    public function testPublicCatalogOnlyContainsPublishedProductsAndCategories(): void
    {
        $this->client->request('GET', '/api/v1/categories');
        self::assertResponseIsSuccessful();
        $categories = $this->responseData();
        self::assertCount(1, $categories);
        self::assertSame('storage-baskets', $categories[0]['slug']);

        $this->client->request('GET', '/api/v1/products?sort=featured&perPage=10');
        self::assertResponseIsSuccessful();
        $products = $this->responseData();
        self::assertCount(1, $products);
        self::assertSame('market-basket', $products[0]['slug']);
        self::assertSame('storage-baskets', $products[0]['category']['slug']);
    }

    public function testProductDetailOnlyResolvesPublishedProducts(): void
    {
        $this->client->request('GET', '/api/v1/products/market-basket');
        self::assertResponseIsSuccessful();
        self::assertSame('A description for the published product.', $this->responseData()['description']);

        $this->client->request('GET', '/api/v1/products/draft-basket');
        self::assertResponseStatusCodeSame(404);
    }

    public function testProductPageRendersCrawlerMetadataForPublishedProduct(): void
    {
        $this->publishedProduct
            ->setSeoTitle('Market Basket | Johannesburg')
            ->setSeoDescription('A confirmed product description for search results.');
        $this->entityManager->flush();

        $this->client->request('GET', '/baskets/market-basket');

        self::assertResponseIsSuccessful();
        self::assertSame('text/html; charset=UTF-8', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringContainsString('<title>Market Basket | Johannesburg</title>', $this->client->getResponse()->getContent());
        self::assertStringContainsString('property="og:title" content="Market Basket | Johannesburg"', $this->client->getResponse()->getContent());
        self::assertStringContainsString('href="http://localhost/baskets/market-basket"', $this->client->getResponse()->getContent());
        self::assertStringContainsString('"@type":"Product"', $this->client->getResponse()->getContent());
        self::assertStringContainsString('A confirmed product description for search results.', $this->client->getResponse()->getContent());
    }

    public function testProductPageDoesNotExposeUnpublishedProducts(): void
    {
        $this->client->request('GET', '/baskets/draft-basket');

        self::assertResponseStatusCodeSame(404);
        self::assertStringNotContainsString('Draft Basket', $this->client->getResponse()->getContent());
    }

    public function testCatalogFiltersAndPriceSortingAreApplied(): void
    {
        $this->client->request('GET', '/api/v1/products?category=storage-baskets&q=handwoven&featured=true&sort=price_asc');

        self::assertResponseIsSuccessful();
        self::assertSame(['market-basket'], array_column($this->responseData(), 'slug'));
        self::assertSame('1250.00', $this->responseData()[0]['priceFrom']);

        $this->client->request('GET', '/api/v1/products?sort=unknown');
        self::assertResponseStatusCodeSame(400);

        $this->client->request('GET', '/api/v1/products?category=&q=&featured=&sort=position');
        self::assertResponseIsSuccessful();
    }

    public function testSettingsReturnOnlyPublicWhitelistedValues(): void
    {
        $this->client->request('GET', '/api/v1/settings');
        self::assertResponseIsSuccessful();
        $settings = $this->responseData();
        self::assertSame('hello@example.test', $settings['contact_email']);
        self::assertNull($settings['whatsapp_number']);
        self::assertArrayNotHasKey('private_note', $settings);
    }

    public function testValidEnquiryIsStoredWithoutCreatingOrMatchingCustomer(): void
    {
        $this->submitEnquiry(['productSlug' => 'market-basket', 'requestedOptions' => ['size' => 'Large']]);

        self::assertResponseStatusCodeSame(202);
        self::assertSame(1, $this->entityManager->getRepository(Enquiry::class)->count([]));
        $enquiry = $this->entityManager->getRepository(Enquiry::class)->findOneBy([]);
        self::assertNull($enquiry->getCustomer());
        self::assertSame('Market Basket', $enquiry->getProductNameSnapshot());
        self::assertSame(['size' => 'Large'], $enquiry->getRequestedOptions());
    }

    public function testInvalidEnquiryIsRejectedAndNotStored(): void
    {
        $this->submitEnquiry(['email' => 'not-an-email', 'preferredContactMethod' => 'email']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(Enquiry::class)->count([]));
        self::assertArrayHasKey('email', $this->responseJson()['error']['fields']);
    }

    public function testHoneypotSubmissionLooksAcceptedButIsNotStored(): void
    {
        $this->submitEnquiry(['website' => 'filled-by-bot']);

        self::assertResponseStatusCodeSame(202);
        self::assertSame(0, $this->entityManager->getRepository(Enquiry::class)->count([]));
    }

    public function testUnpublishedProductCannotBeAttachedToAnEnquiry(): void
    {
        $this->submitEnquiry(['productSlug' => 'draft-basket']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(Enquiry::class)->count([]));
    }

    public function testPublicVisitorsCannotReadEnquiries(): void
    {
        $this->client->request('GET', '/api/v1/enquiries');

        self::assertResponseStatusCodeSame(405);
        self::assertSame('method_not_allowed', $this->responseJson()['error']['code']);
    }

    public function testEnquiryEndpointReturnsRetryAfterWhenLimited(): void
    {
        for ($attempt = 0; $attempt < 6; ++$attempt) {
            $this->submitEnquiry();
        }

        self::assertResponseStatusCodeSame(429);
        self::assertNotEmpty($this->client->getResponse()->headers->get('Retry-After'));
        self::assertSame('rate_limited', $this->responseJson()['error']['code']);
    }

    private function submitEnquiry(array $overrides = []): void
    {
        $payload = array_replace([
            'name' => 'Test Visitor',
            'preferredContactMethod' => 'phone',
            'phone' => '+27123456789',
            'email' => null,
            'message' => 'Please tell me more about this basket.',
            'productSlug' => null,
            'requestedOptions' => new \stdClass(),
            'website' => '',
        ], $overrides);

        $this->client->request('POST', '/api/v1/enquiries', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function responseData(): array
    {
        return $this->responseJson()['data'];
    }

    private function responseJson(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
