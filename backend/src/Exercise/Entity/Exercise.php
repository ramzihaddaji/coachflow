<?php

declare(strict_types=1);

namespace App\Exercise\Entity;

use App\Exercise\Enum\Difficulty;
use App\Identity\Entity\User;
use App\Shared\Doctrine\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'exercises')]
#[ORM\Index(name: 'idx_exercise_coach_active_cat', columns: ['coach_id', 'is_active', 'category_id'])]
#[ORM\HasLifecycleCallbacks]
class Exercise
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $coach;

    #[ORM\ManyToOne(targetEntity: ExerciseCategory::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ExerciseCategory $category;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 20, enumType: Difficulty::class)]
    private Difficulty $difficulty;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $instructions = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $videoUrl = null;

    #[ORM\Column]
    private bool $isActive = true;

    /** @var Collection<int, ExerciseMuscle> */
    #[ORM\OneToMany(targetEntity: ExerciseMuscle::class, mappedBy: 'exercise', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $exerciseMuscles;

    public function __construct(User $coach, ExerciseCategory $category, string $name, Difficulty $difficulty)
    {
        $this->id = Uuid::v7();
        $this->coach = $coach;
        $this->category = $category;
        $this->name = trim($name);
        $this->difficulty = $difficulty;
        $this->exerciseMuscles = new ArrayCollection();
    }

    public function getId(): Uuid { return $this->id; }
    public function getCoach(): User { return $this->coach; }
    public function getCategory(): ExerciseCategory { return $this->category; }
    public function setCategory(ExerciseCategory $v): void { $this->category = $v; }
    public function getName(): string { return $this->name; }
    public function setName(string $v): void { $this->name = trim($v); }
    public function getDifficulty(): Difficulty { return $this->difficulty; }
    public function setDifficulty(Difficulty $v): void { $this->difficulty = $v; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): void { $this->description = $v; }
    public function getInstructions(): ?string { return $this->instructions; }
    public function setInstructions(?string $v): void { $this->instructions = $v; }
    public function getVideoUrl(): ?string { return $this->videoUrl; }
    public function setVideoUrl(?string $v): void { $this->videoUrl = $v; }
    public function isActive(): bool { return $this->isActive; }
    public function archive(): void { $this->isActive = false; }
    public function restore(): void { $this->isActive = true; }

    /** @return Collection<int, ExerciseMuscle> */
    public function getExerciseMuscles(): Collection { return $this->exerciseMuscles; }
    public function clearMuscles(): void { $this->exerciseMuscles->clear(); }

    public function addMuscle(Muscle $muscle, bool $isPrimary): void
    {
        $this->exerciseMuscles->add(new ExerciseMuscle($this, $muscle, $isPrimary));
    }
}