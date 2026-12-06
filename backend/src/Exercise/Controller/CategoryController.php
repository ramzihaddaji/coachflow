<?php

declare(strict_types=1);

namespace App\Exercise\Controller;

use App\Exercise\Dto\CategoryResponse;
use App\Exercise\Dto\CreateCategoryRequest;
use App\Exercise\Dto\UpdateCategoryRequest;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Security\CategoryVoter;
use App\Exercise\Service\CategoryService;
use App\Identity\Entity\User;
use App\Shared\Api\ApiResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/exercise-categories')]
final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {
    }

    #[Route('', name: 'api_exercise_categories_list', methods: ['GET'])]
    public function list(#[CurrentUser] User $coach): JsonResponse
    {
        $items = array_map(
            static fn (ExerciseCategory $category): CategoryResponse => CategoryResponse::fromEntity($category),
            $this->categoryService->list($coach),
        );

        return ApiResponse::item($items);
    }

    #[Route('', name: 'api_exercise_categories_create', methods: ['POST'])]
    public function create(
        #[CurrentUser] User $coach,
        #[MapRequestPayload] CreateCategoryRequest $dto,
    ): JsonResponse {
        $category = $this->categoryService->create($coach, $dto);

        return ApiResponse::item(CategoryResponse::fromEntity($category), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_exercise_categories_update', methods: ['PATCH'])]
    public function update(
        #[CurrentUser] User $coach,
        Uuid $id,
        #[MapRequestPayload] UpdateCategoryRequest $dto,
    ): JsonResponse {
        $category = $this->categoryService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(CategoryVoter::EDIT, $category);

        $updated = $this->categoryService->update($coach, $id, $dto);

        return ApiResponse::item(CategoryResponse::fromEntity($updated));
    }

    #[Route('/{id}/archive', name: 'api_exercise_categories_archive', methods: ['POST'])]
    public function archive(
        #[CurrentUser] User $coach,
        Uuid $id,
    ): JsonResponse {
        $category = $this->categoryService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(CategoryVoter::ARCHIVE, $category);

        $archived = $this->categoryService->archive($coach, $id);

        return ApiResponse::item(CategoryResponse::fromEntity($archived));
    }

    #[Route('/{id}/restore', name: 'api_exercise_categories_restore', methods: ['POST'])]
    public function restore(
        #[CurrentUser] User $coach,
        Uuid $id,
    ): JsonResponse {
        $category = $this->categoryService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(CategoryVoter::RESTORE, $category);

        $restored = $this->categoryService->restore($coach, $id);

        return ApiResponse::item(CategoryResponse::fromEntity($restored));
    }
}
