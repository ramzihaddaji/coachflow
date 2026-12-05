<?php

declare(strict_types=1);

namespace App\Member\Entity;

use App\Identity\Entity\User;
use App\Member\Enum\MemberStatus;
use App\Shared\Doctrine\TimestampableTrait;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'member_profiles')]
#[ORM\Index(name: 'idx_member_coach_status', columns: ['coach_id', 'status'])]
#[ORM\HasLifecycleCallbacks]
class MemberProfile
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $coach;

    #[ORM\Column(length: 100)]
    private string $firstName;

    #[ORM\Column(length: 100)]
    private string $lastName;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $phone = null; // format E.164

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $birthDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $joinedAt;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 20, enumType: MemberStatus::class)]
    private MemberStatus $status = MemberStatus::Active;

    public function __construct(User $coach, string $firstName, string $lastName, \DateTimeImmutable $joinedAt)
    {
        $this->id = Uuid::v7();
        $this->coach = $coach;
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->joinedAt = $joinedAt;
    }

    public function getId(): Uuid { return $this->id; }
    public function getCoach(): User { return $this->coach; }
    public function getFirstName(): string { return $this->firstName; }
    public function setFirstName(string $v): void { $this->firstName = trim($v); }
    public function getLastName(): string { return $this->lastName; }
    public function setLastName(string $v): void { $this->lastName = trim($v); }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $v): void { $this->phone = $v; }
    public function getBirthDate(): ?\DateTimeImmutable { return $this->birthDate; }
    public function setBirthDate(?\DateTimeImmutable $v): void { $this->birthDate = $v; }
    public function getJoinedAt(): \DateTimeImmutable { return $this->joinedAt; }
    public function setJoinedAt(\DateTimeImmutable $v): void { $this->joinedAt = $v; }
    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $v): void { $this->notes = $v; }
    public function getStatus(): MemberStatus { return $this->status; }
    public function deactivate(): void { $this->status = MemberStatus::Inactive; }
    public function activate(): void { $this->status = MemberStatus::Active; }
}