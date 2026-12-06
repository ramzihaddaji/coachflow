<?php

declare(strict_types=1);

namespace App\Identity\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

final class ApiLoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new JsonResponse(
                [
                    'type' => 'TOO_MANY_REQUESTS',
                    'title' => 'Trop de tentatives de connexion. Réessayez dans une minute.',
                    'status' => Response::HTTP_TOO_MANY_REQUESTS,
                    'violations' => [],
                ],
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Content-Type' => 'application/problem+json'],
            );
        }

        return new JsonResponse(
            [
                'type' => 'UNAUTHENTICATED',
                'title' => 'Identifiants invalides.',
                'status' => Response::HTTP_UNAUTHORIZED,
                'violations' => [],
            ],
            Response::HTTP_UNAUTHORIZED,
            ['Content-Type' => 'application/problem+json'],
        );
    }
}
