<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Identity\Dto\CoachResponse;
use App\Identity\Entity\User;
use App\Shared\Api\ApiProblemException;
use App\Shared\Api\ApiResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/auth')]
final class AuthController extends AbstractController
{
    #[Route('/login', name: 'api_login', methods: ['POST'])]
    public function login(#[CurrentUser] ?User $coach): JsonResponse
    {
        if (null === $coach) {
            throw new ApiProblemException('UNAUTHENTICATED', Response::HTTP_UNAUTHORIZED, 'Identifiants invalides.');
        }

        return ApiResponse::item(CoachResponse::fromUser($coach));
    }

    #[Route('/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('Cette méthode est interceptée par le firewall Symfony.');
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    public function me(#[CurrentUser] User $coach): JsonResponse
    {
        return ApiResponse::item(CoachResponse::fromUser($coach));
    }
}
