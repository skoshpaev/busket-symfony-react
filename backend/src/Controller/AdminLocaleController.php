<?php

namespace App\Controller;

use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class AdminLocaleController extends AbstractController
{
    #[Route('/admin/locale', name: 'admin_locale', methods: ['POST'])]
    public function update(Request $request, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        $token = $request->request->get('_token');
        if (!is_string($token) || !$csrfTokenManager->isTokenValid(new CsrfToken('admin_locale', $token))) {
            throw $this->createAccessDeniedException();
        }

        $locale = $request->request->get('locale');
        if (!is_string($locale) || !in_array($locale, ['ru', 'en'], true)) {
            throw $this->createNotFoundException();
        }

        $request->getSession()->set('admin_locale', $locale);

        $response = $this->redirect($this->safeReturnPath($request->request->get('returnTo')));
        $response->headers->setCookie(new Cookie(
            'admin_locale',
            $locale,
            new DateTimeImmutable('+1 year'),
            '/',
            null,
            $request->isSecure(),
            false,
            false,
            Cookie::SAMESITE_LAX,
        ));

        return $response;
    }

    private function safeReturnPath(mixed $returnPath): string
    {
        if (!is_string($returnPath) || str_starts_with($returnPath, '//') || str_contains($returnPath, '\\') || str_contains($returnPath, "\r") || str_contains($returnPath, "\n")) {
            return '/admin/login';
        }

        $path = parse_url($returnPath, PHP_URL_PATH);
        if (!is_string($path) || ($path !== '/admin' && !str_starts_with($path, '/admin/')) || parse_url($returnPath, PHP_URL_HOST) !== null) {
            return '/admin/login';
        }

        return $returnPath;
    }
}
