<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Repository\SiteSettingRepository;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PublicPageController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly SiteSettingRepository $settings,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDirectory,
    ) {
    }

    #[Route('/', name: 'public_home_page', methods: ['GET'])]
    public function home(Request $request): Response
    {
        $values = [];
        foreach ($this->settings->findPublicByKeys(['workshop_name', 'tagline', 'intro']) as $setting) {
            $values[$setting->getKey()] = $setting->getValue();
        }

        $workshopName = $this->settingText($values['workshop_name'] ?? null) ?? 'Basket Workshop';
        $tagline = $this->settingText($values['tagline'] ?? null) ?? 'Handcrafted baskets tailored for your pure delight.';
        $description = $this->settingText($values['intro'] ?? null)
            ?? 'Explore handwoven baskets from a Johannesburg workshop, or send an enquiry about a piece and the details you have in mind.';
        $title = 'Handwoven Baskets in Johannesburg | '.$workshopName;
        $canonical = $request->getSchemeAndHttpHost().'/';
        $structuredData = $this->encodeStructuredData([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $workshopName,
            'url' => $canonical,
            'inLanguage' => 'en-ZA',
        ]);
        $body = '<main><section><p>Johannesburg · Woven by hand</p><h1>'.$this->escape($tagline).'</h1>'
            .'<p>'.$this->escape($description).'</p><a href="/catalog">Explore the collection</a> '
            .'<a href="/contact">Make an enquiry</a></section></main>';
        $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            .'<meta name="description" content="'.$this->escape($description).'">'
            .'<meta name="theme-color" content="#f9f7f0">'
            .'<meta property="og:title" content="'.$this->escape($title).'">'
            .'<meta property="og:description" content="'.$this->escape($description).'">'
            .'<meta property="og:type" content="website">'
            .'<meta property="og:url" content="'.$this->escape($canonical).'">'
            .'<meta name="twitter:card" content="summary">'
            .'<link rel="canonical" href="'.$this->escape($canonical).'">'
            .'<title>'.$this->escape($title).'</title>'
            .'<script type="application/ld+json">'.$structuredData.'</script>'
            .$this->assetTags().'</head><body><div id="root">'.$body.'</div></body></html>';

        return new Response($html, Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    #[Route('/baskets/{slug}', name: 'public_product_page', requirements: ['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'], methods: ['GET'])]
    public function product(string $slug, Request $request): Response
    {
        $product = $this->products->findPublishedBySlug($slug);
        $workshopName = $this->workshopName();
        $title = $product === null
            ? 'Basket details | '.$workshopName
            : ($product->getSeoTitle() ?: $product->getName().' | '.$workshopName);
        $description = $product === null
            ? 'Basket details from a Johannesburg weaving workshop.'
            : $this->productDescription($product);
        $canonical = $request->getSchemeAndHttpHost().'/baskets/'.$slug;
        $image = $product === null ? null : $this->productImage($product, $request);
        $structuredData = $product === null ? null : $this->structuredData($product, $image, $description);
        $tags = $this->assetTags();
        $body = $product === null
            ? '<main><h1>This basket is not available.</h1><p>It may no longer be part of the published collection.</p><a href="/catalog">Back to the collection</a></main>'
            : $this->productBody($product);

        $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            .'<meta name="description" content="'.$this->escape($description).'">'
            .'<meta name="theme-color" content="#f9f7f0">'
            .'<meta property="og:title" content="'.$this->escape($title).'">'
            .'<meta property="og:description" content="'.$this->escape($description).'">'
            .'<meta property="og:type" content="product">'
            .'<meta property="og:url" content="'.$this->escape($canonical).'">'
            .'<meta name="twitter:card" content="'.($image === null ? 'summary' : 'summary_large_image').'">'
            .($image === null ? '' : '<meta property="og:image" content="'.$this->escape($image).'">')
            .'<link rel="canonical" href="'.$this->escape($canonical).'">'
            .'<title>'.$this->escape($title).'</title>'
            .($structuredData === null ? '' : '<script type="application/ld+json">'.$structuredData.'</script>')
            .$tags
            .'</head><body><div id="root">'.$body.'</div></body></html>';

        return new Response($html, $product === null ? Response::HTTP_NOT_FOUND : Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function workshopName(): string
    {
        foreach ($this->settings->findPublicByKeys(['workshop_name']) as $setting) {
            $value = $setting->getValue();
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return 'Basket Workshop';
    }

    private function productDescription(Product $product): string
    {
        $description = $product->getSeoDescription()
            ?: $product->getShortDescription()
            ?: $product->getDescription();

        if ($description !== null && trim(strip_tags($description)) !== '') {
            return mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? ''), 0, 320);
        }

        return 'View details for '.$product->getName().' and send an enquiry to the Johannesburg basket workshop.';
    }

    private function productBody(Product $product): string
    {
        $description = $product->getDescription() ?: $product->getShortDescription();
        $body = '<main><article><p>'.$this->escape($product->getCategory()->getName()).'</p>'
            .'<h1>'.$this->escape($product->getName()).'</h1>';
        if ($description !== null && trim(strip_tags($description)) !== '') {
            $plainDescription = trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? '');
            $body .= '<p>'.$this->escape($plainDescription).'</p>';
        }

        return $body.'<p><a href="/contact?product='.$this->escape(rawurlencode($product->getSlug())).'">Ask about this basket</a></p></article></main>';
    }

    private function productImage(Product $product, Request $request): ?string
    {
        $photos = $product->getPhotos()->toArray();
        usort($photos, static fn ($left, $right): int => ($right->isPrimary() <=> $left->isPrimary()) ?: ($left->getPosition() <=> $right->getPosition()));

        foreach ($photos as $photo) {
            $segments = explode('/', trim($photo->getStoragePath(), '/'));
            $valid = $segments !== [];
            foreach ($segments as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..' || !preg_match('/^[A-Za-z0-9._-]+$/', $segment)) {
                    $valid = false;
                    break;
                }
            }

            if ($valid) {
                return $request->getSchemeAndHttpHost().'/media/'.implode('/', array_map('rawurlencode', $segments));
            }
        }

        return null;
    }

    private function structuredData(Product $product, ?string $image, string $description): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->getName(),
            'description' => $description,
            'category' => $product->getCategory()->getName(),
        ];
        if ($image !== null) {
            $data['image'] = [$image];
        }

        return $this->encodeStructuredData($data);
    }

    private function encodeStructuredData(array $data): string
    {
        try {
            return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '{}';
        }
    }

    private function settingText(mixed $value): ?string
    {
        if (is_string($value)) {
            $text = trim($value);

            return $text === '' ? null : $text;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            $items = array_filter(array_map(static fn ($item): string => is_string($item) ? trim($item) : '', $value));
            $text = implode(', ', $items);

            return $text === '' ? null : $text;
        }

        return null;
    }

    private function assetTags(): string
    {
        $manifestPath = $this->projectDirectory.'/public/assets-manifest.json';
        if (!is_file($manifestPath)) {
            return '<script type="module">import RefreshRuntime from "/@react-refresh";'
                .'RefreshRuntime.injectIntoGlobalHook(window);'
                .'window.$RefreshReg$=()=>{};'
                .'window.$RefreshSig$=()=>type=>type;'
                .'window.__vite_plugin_react_preamble_installed__=true;</script>'
                .'<script type="module" src="/@vite/client"></script>'
                .'<script type="module" src="/src/main.tsx"></script>';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $entry = is_array($manifest) ? ($manifest['index.html'] ?? null) : null;
        if (!is_array($entry) || !isset($entry['file'])) {
            return '';
        }

        $tags = '';
        foreach ($entry['css'] ?? [] as $stylesheet) {
            if (is_string($stylesheet)) {
                $tags .= '<link rel="stylesheet" href="/'.$this->escape($stylesheet).'">';
            }
        }

        return $tags.'<script type="module" crossorigin src="/'.$this->escape($entry['file']).'"></script>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
