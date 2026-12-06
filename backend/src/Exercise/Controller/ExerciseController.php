<?php

declare(strict_types=1);

namespace App\Exercise\Controller;

use App\Exercise\Dto\CreateExerciseRequest;
use App\Exercise\Dto\ExerciseListQuery;
use App\Exercise\Dto\ExerciseResponse;
use App\Exercise\Dto\UpdateExerciseRequest;
use App\Exercise\Entity\Exercise;
use App\Exercise\Security\ExerciseVoter;
use App\Exercise\Service\ExerciseService;
use App\Identity\Entity\User;
use App\Shared\Api\ApiResponse;
use App\Shared\Api\PaginatedResult;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/exercises')]
final class ExerciseController extends AbstractController
{
    public function __construct(
        private readonly ExerciseService $exerciseService,
    ) {
    }

    #[Route('', name: 'api_exercises_list', methods: ['GET'])]
    public function list(
        #[CurrentUser] User $coach,
        #[MapQueryString] ExerciseListQuery $query = new ExerciseListQuery(),
    ): JsonResponse {
        $result = $this->exerciseService->list($coach, $query);

        return ApiResponse::list(new PaginatedResult(
            items: array_map(
                static fn (Exercise $e): ExerciseResponse => ExerciseResponse::fromEntity($e),
                $result->items,
            ),
            page: $result->page,
            perPage: $result->perPage,
            total: $result->total,
        ));
    }

    #[Route('', name: 'api_exercises_create', methods: ['POST'])]
    public function create(
        #[CurrentUser] User $coach,
        #[MapRequestPayload] CreateExerciseRequest $dto,
    ): JsonResponse {
        $exercise = $this->exerciseService->create($coach, $dto);

        return ApiResponse::item(ExerciseResponse::fromEntity($exercise), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_exercises_show', methods: ['GET'])]
    public function show(
        #[CurrentUser] User $coach,
        Uuid $id,
    ): JsonResponse {
        $exercise = $this->exerciseService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(ExerciseVoter::VIEW, $exercise);

        return ApiResponse::item(ExerciseResponse::fromEntity($exercise));
    }

    #[Route('/{id}', name: 'api_exercises_update', methods: ['PATCH'])]
    public function update(
        #[CurrentUser] User $coach,
        Uuid $id,
        #[MapRequestPayload] UpdateExerciseRequest $dto,
    ): JsonResponse {
        $exercise = $this->exerciseService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(ExerciseVoter::EDIT, $exercise);

        $updated = $this->exerciseService->update($coach, $id, $dto);

        return ApiResponse::item(ExerciseResponse::fromEntity($updated));
    }

    #[Route('/{id}/archive', name: 'api_exercises_archive', methods: ['POST'])]
    public function archive(
        #[CurrentUser] User $coach,
        Uuid $id,
    ): JsonResponse {
        $exercise = $this->exerciseService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(ExerciseVoter::ARCHIVE, $exercise);

        $archived = $this->exerciseService->archive($coach, $id);

        return ApiResponse::item(ExerciseResponse::fromEntity($archived));
    }

    #[Route('/{id}/restore', name: 'api_exercises_restore', methods: ['POST'])]
    public function restore(
        #[CurrentUser] User $coach,
        Uuid $id,
    ): JsonResponse {
        $exercise = $this->exerciseService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(ExerciseVoter::RESTORE, $exercise);

        $restored = $this->exerciseService->restore($coach, $id);

        return ApiResponse::item(ExerciseResponse::fromEntity($restored));
    }
}
