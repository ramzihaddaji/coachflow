<?php

declare(strict_types=1);

namespace App\Exercise\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'exercise_muscles')]
#[ORM\UniqueConstraint(name: 'uniq_exercise_muscle', columns: ['exercise_id', 'muscle_id'])]
class ExerciseMuscle
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Exercise::class, inversedBy: 'exerciseMuscles')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Exercise $exercise;

    #[ORM\ManyToOne(targetEntity: Muscle::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Muscle $muscle;

    #[ORM\Column]
    private bool $isPrimary;

    public function __construct(Exercise $exercise, Muscle $muscle, bool $isPrimary)
    {
        $this->id = Uuid::v7();
        $this->exercise = $exercise;
        $this->muscle = $muscle;
        $this->isPrimary = $isPrimary;
    }

    public function getId(): Uuid { return $this->id; }
    public function getExercise(): Exercise { return $this->exercise; }
    public function getMuscle(): Muscle { return $this->muscle; }
    public function isPrimary(): bool { return $this->isPrimary; }
}