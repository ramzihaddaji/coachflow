<?php

declare(strict_types=1);

namespace App\Exercise\Service;

use App\Exercise\Dto\CreateExerciseRequest;
use App\Exercise\Dto\ExerciseListQuery;
use App\Exercise\Dto\ExerciseMuscleInput;
use App\Exercise\Dto\UpdateExerciseRequest;
use App\Exercise\Entity\Exercise;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Entity\Muscle;
use App\Exercise\Enum\Difficulty;
use App\Exercise\Repository\ExerciseCategoryRepository;
use App\Exercise\Repository\ExerciseRepository;
use App\Exercise\Repository\MuscleRepository;
use App\Identity\Entity\User;
use App\Shared\Api\ApiProblemException;
use App\Shared\Api\PaginatedResult;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class ExerciseService
{
    public function __construct(
        private ExerciseRepository $exerciseRepository,
        private ExerciseCategoryRepository $categoryRepository,
        private MuscleRepository $muscleRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function list(User $coach, ExerciseListQuery $query): PaginatedResult
    {
        return $this->exerciseRepository->searchOwnedBy($coach, $query);
    }

    public function getOwned(Uuid $id, User $coach): Exercise
    {
        $exercise = $this->exerciseRepository->findOneOwnedBy($id, $coach);
        if (null === $exercise) {
            throw ApiProblemException::notFound('Exercice introuvable.');
        }

        return $exercise;
    }

    public function create(User $coach, CreateExerciseRequest $dto): Exercise
    {
        $category = $this->resolveActiveCategory($coach, Uuid::fromString($dto->categoryId));
        $muscles = $this->resolveMuscles($dto->muscles);

        return $this->entityManager->wrapInTransaction(function () use ($coach, $category, $dto, $muscles): Exercise {
            $exercise = new Exercise(
                $coach,
                $category,
                trim($dto->name),
                Difficulty::from($dto->difficulty),
            );
            $exercise->setDescription(null !== $dto->description ? trim($dto->description) : null);
            $exercise->setInstructions(null !== $dto->instructions ? trim($dto->instructions) : null);
            $exercise->setVideoUrl(null !== $dto->videoUrl && '' !== trim($dto->videoUrl) ? trim($dto->videoUrl) : null);

            foreach ($muscles as $item) {
                $exercise->addMuscle($item['muscle'], $item['isPrimary']);
            }

            $this->entityManager->persist($exercise);
            $this->entityManager->flush();

            return $exercise;
        });
    }

    public function update(User $coach, Uuid $id, UpdateExerciseRequest $dto): Exercise
    {
        $exercise = $this->getOwned($id, $coach);
        $category = $this->resolveActiveCategory($coach, Uuid::fromString($dto->categoryId));
        $muscles = $this->resolveMuscles($dto->muscles);

        return $this->entityManager->wrapInTransaction(function () use ($exercise, $category, $dto, $muscles): Exercise {
            $exercise->setCategory($category);
            $exercise->setName(trim($dto->name));
            $exercise->setDifficulty(Difficulty::from($dto->difficulty));
            $exercise->setDescription(null !== $dto->description ? trim($dto->description) : null);
            $exercise->setInstructions(null !== $dto->instructions ? trim($dto->instructions) : null);
            $exercise->setVideoUrl(null !== $dto->videoUrl && '' !== trim($dto->videoUrl) ? trim($dto->videoUrl) : null);

            $exercise->clearMuscles();
            $this->entityManager->flush();

            foreach ($muscles as $item) {
                $exercise->addMuscle($item['muscle'], $item['isPrimary']);
            }
            $this->entityManager->flush();

            return $exercise;
        });
    }

    public function archive(User $coach, Uuid $id): Exercise
    {
        $exercise = $this->getOwned($id, $coach);
        $exercise->archive();
        $this->entityManager->flush();

        return $exercise;
    }

    public function restore(User $coach, Uuid $id): Exercise
    {
        $exercise = $this->getOwned($id, $coach);
        $exercise->restore();
        $this->entityManager->flush();

        return $exercise;
    }

    private function resolveActiveCategory(User $coach, Uuid $categoryId): ExerciseCategory
    {
        $category = $this->categoryRepository->findOneOwnedBy($categoryId, $coach);
        if (null === $category) {
            throw ApiProblemException::notFound('Catégorie introuvable.');
        }

        if (!$category->isActive()) {
            throw ApiProblemException::unprocessable('CATEGORY_ARCHIVED', 'Impossible d\'utiliser une catégorie archivée.');
        }

        return $category;
    }

    /**
     * @param list<ExerciseMuscleInput> $inputs
     *
     * @return list<array{muscle: Muscle, isPrimary: bool}>
     */
    private function resolveMuscles(array $inputs): array
    {
        $primaryCount = 0;
        $seenIds = [];
        $resolved = [];

        foreach ($inputs as $input) {
            if ($input->isPrimary) {
                ++$primaryCount;
            }

            if (isset($seenIds[$input->muscleId])) {
                throw new ApiProblemException(
                    'VALIDATION_ERROR',
                    Response::HTTP_BAD_REQUEST,
                    'Données invalides.',
                    [['field' => 'muscles', 'message' => 'Un même muscle ne peut pas être sélectionné deux fois.']],
                );
            }
            $seenIds[$input->muscleId] = true;

            $muscle = $this->muscleRepository->find(Uuid::fromString($input->muscleId));
            if (!$muscle instanceof Muscle) {
                throw new ApiProblemException(
                    'VALIDATION_ERROR',
                    Response::HTTP_BAD_REQUEST,
                    'Données invalides.',
                    [['field' => 'muscles', 'message' => 'Muscle introuvable.']],
                );
            }

            $resolved[] = ['muscle' => $muscle, 'isPrimary' => $input->isPrimary];
        }

        if ($primaryCount > 1) {
            throw new ApiProblemException(
                'VALIDATION_ERROR',
                Response::HTTP_BAD_REQUEST,
                'Données invalides.',
                [['field' => 'muscles', 'message' => 'Un exercice ne peut avoir qu\'un seul muscle principal.']],
            );
        }

        return $resolved;
    }
}
