<?php

declare(strict_types=1);

namespace App\Dashboard\Controller;

use App\Dashboard\Service\DashboardService;
use App\Identity\Entity\User;
use App\Shared\Api\ApiResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/dashboard')]
final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {
    }

    #[Route('', name: 'api_dashboard', methods: ['GET'])]
    public function index(#[CurrentUser] User $coach): JsonResponse
    {
        return ApiResponse::item($this->dashboardService->getSummary($coach));
    }
}
