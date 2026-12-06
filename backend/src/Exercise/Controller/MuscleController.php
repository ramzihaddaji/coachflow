<?php

declare(strict_types=1);

namespace App\Exercise\Controller;

use App\Exercise\Dto\MuscleResponse;
use App\Exercise\Repository\MuscleRepository;
use App\Shared\Api\ApiResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/muscles')]
final class MuscleController extends AbstractController
{
    public function __construct(
        private readonly MuscleRepository $muscleRepository,
    ) {
    }

    #[Route('', name: 'api_muscles_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $muscles = array_map(
            static fn ($muscle): MuscleResponse => MuscleResponse::fromEntity($muscle),
            $this->muscleRepository->findAllOrdered(),
        );

        return ApiResponse::item($muscles);
    }
}
