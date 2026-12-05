<?php

declare(strict_types=1);

namespace App\Exercise\Entity;

use App\Identity\Entity\User;
use App\Shared\Doctrine\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'exercise_categories')]
#[ORM\HasLifecycleCallbacks]
class ExerciseCategory
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $coach;

    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private bool $isActive = true;

    public function __construct(User $coach, string $name)
    {
        $this->id = Uuid::v7();
        $this->coach = $coach;
        $this->name = trim($name);
    }

    public function getId(): Uuid { return $this->id; }
    public function getCoach(): User { return $this->coach; }
    public function getName(): string { return $this->name; }
    public function setName(string $v): void { $this->name = trim($v); }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $v): void { $this->description = $v; }
    public function isActive(): bool { return $this->isActive; }
    public function archive(): void { $this->isActive = false; }
    public function restore(): void { $this->isActive = true; }
}