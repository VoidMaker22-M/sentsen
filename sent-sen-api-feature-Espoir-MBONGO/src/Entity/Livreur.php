<?php

namespace App\Entity;

use App\Repository\LivreurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LivreurRepository::class)]
class Livreur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private ?string $vehiculeType = null;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $licenseId = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isAvailable = true;

    #[ORM\OneToOne(inversedBy: 'livreur', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $fullName = null;

    public function getId(): ?int { return $this->id; }

    public function getVehiculeType(): ?string { return $this->vehiculeType; }
    public function setVehiculeType(string $vehiculeType): static { $this->vehiculeType = $vehiculeType; return $this; }

    public function getLicenseId(): ?string { return $this->licenseId; }
    public function setLicenseId(?string $licenseId): static { $this->licenseId = $licenseId; return $this; }

    public function isAvailable(): bool { return $this->isAvailable; }
    public function setIsAvailable(bool $isAvailable): static { $this->isAvailable = $isAvailable; return $this; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(User $user): static { $this->user = $user; return $this; }

    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function setAvatarUrl(?string $avatarUrl): static
    {
        $this->avatarUrl = $avatarUrl;

        return $this;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function setFullName(?string $fullName): static
    {
        $this->fullName = $fullName;

        return $this;
    }
}
