<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class HealthController
{
    public function __construct(private readonly Connection $connection)
    {
    }

    #[Route('/api/v1/health', name: 'api_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $this->connection->executeQuery('SELECT 1');

      //  return new JsonResponse(['data' => ['status' => 'ok']]);
        return ApiResponse::item(['status' => 'ok']);
    }
}