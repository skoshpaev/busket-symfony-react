<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class AdminLocaleSubscriber implements EventSubscriberInterface
{
    private const SUPPORTED_LOCALES = ['ru', 'en'];

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 20]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if ($path !== '/admin' && !str_starts_with($path, '/admin/')) {
            return;
        }

        $locale = $request->cookies->get('admin_locale');
        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = $request->hasSession() ? $request->getSession()->get('admin_locale') : null;
        }

        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'ru';
        }

        $request->setLocale($locale);
        if ($request->hasSession()) {
            $request->getSession()->set('admin_locale', $locale);
        }
    }
}
