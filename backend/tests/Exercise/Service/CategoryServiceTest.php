<?php

declare(strict_types=1);

namespace App\Tests\Exercise\Service;

use App\Exercise\Dto\CreateCategoryRequest;
use App\Exercise\Dto\UpdateCategoryRequest;
use App\Exercise\Entity\ExerciseCategory;
use App\Exercise\Repository\ExerciseCategoryRepository;
use App\Exercise\Service\CategoryService;
use App\Identity\Entity\User;
use App\Shared\Api\ApiProblemException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class CategoryServiceTest extends TestCase
{
    public function testCreateTrimsNameAndPersists(): void
    {
        $coach = new User('coach@test.local');
        $repo = $this->createMock(ExerciseCategoryRepository::class);
        $repo->expects(self::once())
            ->method('existsByNameOwnedBy')
            ->with('Force', $coach)
            ->willReturn(false);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('persist');
        $em->expects(self::once())->method('flush');

        $service = new CategoryService($repo, $em);
        $category = $service->create($coach, new CreateCategoryRequest('  Force  ', '  Travail lourd  '));

        self::assertSame('Force', $category->getName());
        self::assertSame('Travail lourd', $category->getDescription());
        self::assertTrue($category->isActive());
    }

    public function testCreateThrows409WhenNameTaken(): void
    {
        $coach = new User('coach@test.local');
        $repo = $this->createMock(ExerciseCategoryRepository::class);
        $repo->method('existsByNameOwnedBy')->willReturn(true);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('persist');

        $service = new CategoryService($repo, $em);

        try {
            $service->create($coach, new CreateCategoryRequest('Cardio'));
            self::fail('ApiProblemException attendue.');
        } catch (ApiProblemException $e) {
            self::assertSame(409, $e->status);
            self::assertSame('CATEGORY_NAME_TAKEN', $e->type);
        }
    }

    public function testUpdateThrows409WhenNameTakenByAnotherCategory(): void
    {
        $coach = new User('coach@test.local');
        $existing = new ExerciseCategory($coach, 'Mobilité');

        $repo = $this->createMock(ExerciseCategoryRepository::class);
        $repo->method('findOneOwnedBy')->willReturn($existing);
        $repo->method('existsByNameOwnedBy')->willReturn(true);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('flush');

        $service = new CategoryService($repo, $em);

        try {
            $service->update($coach, $existing->getId(), new UpdateCategoryRequest('Cardio'));
            self::fail('ApiProblemException attendue.');
        } catch (ApiProblemException $e) {
            self::assertSame(409, $e->status);
            self::assertSame('CATEGORY_NAME_TAKEN', $e->type);
        }
    }

    public function testArchiveAndRestoreToggleIsActive(): void
    {
        $coach = new User('coach@test.local');
        $existing = new ExerciseCategory($coach, 'Gainage');

        $repo = $this->createMock(ExerciseCategoryRepository::class);
        $repo->method('findOneOwnedBy')->willReturn($existing);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::exactly(2))->method('flush');

        $service = new CategoryService($repo, $em);

        $archived = $service->archive($coach, Uuid::v7());
        self::assertFalse($archived->isActive());

        $restored = $service->restore($coach, Uuid::v7());
        self::assertTrue($restored->isActive());
    }
}
