<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Protection CSRF par double-submit cookie (XSRF-TOKEN / X-XSRF-TOKEN)
 * et vérification du Content-Type: application/json sur les écritures API.
 */
final class CsrfProtectionListener
{
    public const COOKIE_NAME = 'XSRF-TOKEN';
    public const HEADER_NAME = 'X-XSRF-TOKEN';

    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 10)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        if (!in_array($request->getMethod(), self::WRITE_METHODS, true)) {
            return;
        }

        $contentType = (string) $request->headers->get('Content-Type', '');
        if (!str_starts_with(mb_strtolower($contentType), 'application/json')) {
            $event->setResponse($this->problemResponse(
                'UNSUPPORTED_MEDIA_TYPE',
                Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
                'Content-Type application/json requis.',
            ));

            return;
        }

        $cookieToken = $request->cookies->get(self::COOKIE_NAME);
        $headerToken = $request->headers->get(self::HEADER_NAME);

        if (
            !is_string($cookieToken)
            || '' === $cookieToken
            || !is_string($headerToken)
            || '' === $headerToken
            || !hash_equals($cookieToken, $headerToken)
        ) {
            $event->setResponse($this->problemResponse(
                'FORBIDDEN',
                Response::HTTP_FORBIDDEN,
                'Jeton CSRF invalide ou manquant.',
            ));
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        if ($request->cookies->has(self::COOKIE_NAME)) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $cookie = Cookie::create(self::COOKIE_NAME)
            ->withValue($token)
            ->withPath('/')
            ->withSecure($request->isSecure())
            ->withHttpOnly(false)
            ->withSameSite(Cookie::SAMESITE_LAX);

        $event->getResponse()->headers->setCookie($cookie);
    }

    private function problemResponse(string $type, int $status, string $title): JsonResponse
    {
        return new JsonResponse(
            [
                'type' => $type,
                'title' => $title,
                'status' => $status,
                'violations' => [],
            ],
            $status,
            ['Content-Type' => 'application/problem+json'],
        );
    }
}
