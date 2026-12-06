<?php

declare(strict_types=1);

namespace App\Exercise\Service;

use App\Exercise\Dto\CreateCategoryRequest;
use App\Exercise\Dto\UpdateCategoryRequest;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Repository\ExerciseCategoryRepository;
use App\Identity\Entity\User;
use App\Shared\Api\ApiProblemException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class CategoryService
{
    public function __construct(
        private ExerciseCategoryRepository $repository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<ExerciseCategory>
     */
    public function list(User $coach): array
    {
        return $this->repository->findAllOwnedBy($coach);
    }

    public function getOwned(Uuid $id, User $coach): ExerciseCategory
    {
        $category = $this->repository->findOneOwnedBy($id, $coach);
        if (null === $category) {
            throw ApiProblemException::notFound('Catégorie introuvable.');
        }

        return $category;
    }

    public function create(User $coach, CreateCategoryRequest $dto): ExerciseCategory
    {
        $name = trim($dto->name);
        if ($this->repository->existsByNameOwnedBy($name, $coach)) {
            throw ApiProblemException::conflict('CATEGORY_NAME_TAKEN', 'Une catégorie avec ce nom existe déjà.');
        }

        $category = new ExerciseCategory($coach, $name);
        $category->setDescription(null !== $dto->description ? trim($dto->description) : null);

        $this->entityManager->persist($category);
        $this->entityManager->flush();

        return $category;
    }

    public function update(User $coach, Uuid $id, UpdateCategoryRequest $dto): ExerciseCategory
    {
        $category = $this->getOwned($id, $coach);
        $name = trim($dto->name);

        if ($this->repository->existsByNameOwnedBy($name, $coach, $category->getId())) {
            throw ApiProblemException::conflict('CATEGORY_NAME_TAKEN', 'Une catégorie avec ce nom existe déjà.');
        }

        $category->setName($name);
        $category->setDescription(null !== $dto->description ? trim($dto->description) : null);
        $this->entityManager->flush();

        return $category;
    }

    public function archive(User $coach, Uuid $id): ExerciseCategory
    {
        $category = $this->getOwned($id, $coach);
        $category->archive();
        $this->entityManager->flush();

        return $category;
    }

    public function restore(User $coach, Uuid $id): ExerciseCategory
    {
        $category = $this->getOwned($id, $coach);
        $category->restore();
        $this->entityManager->flush();

        return $category;
    }
}
