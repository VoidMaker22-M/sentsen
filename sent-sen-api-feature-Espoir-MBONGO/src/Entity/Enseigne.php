<?php

namespace App\Entity;

use App\Repository\EnseigneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EnseigneRepository::class)]
class Enseigne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private ?string $tradeName = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isOpen = true;

    #[ORM\Column(nullable: true)]
    private ?int $avgPreparationsMinutes = null;

    #[ORM\Column(length: 255)]
    private ?string $address = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $longitude = null;

    #[ORM\OneToOne(inversedBy: 'enseigne', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    /** @var Collection<int, Produit> */
    #[ORM\OneToMany(targetEntity: Produit::class, mappedBy: 'enseigne')]
    private Collection $produits;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $coverImageUrl = null;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'enseignes')]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;

    public function __construct()
    {
        $this->produits = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTradeName(): ?string { return $this->tradeName; }
    public function setTradeName(string $tradeName): static { $this->tradeName = $tradeName; return $this; }

    public function isOpen(): bool { return $this->isOpen; }
    public function setIsOpen(bool $isOpen): static { $this->isOpen = $isOpen; return $this; }

    public function getAvgPreparationsMinutes(): ?int { return $this->avgPreparationsMinutes; }
    public function setAvgPreparationsMinutes(?int $m): static { $this->avgPreparationsMinutes = $m; return $this; }

    public function getAddress(): ?string { return $this->address; }
    public function setAddress(string $address): static { $this->address = $address; return $this; }

    public function getLatitude(): ?float { return $this->latitude; }
    public function setLatitude(?float $lat): static { $this->latitude = $lat; return $this; }

    public function getLongitude(): ?float { return $this->longitude; }
    public function setLongitude(?float $lng): static { $this->longitude = $lng; return $this; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(User $user): static { $this->user = $user; return $this; }

    /** @return Collection<int, Produit> */
    public function getProduits(): Collection { return $this->produits; }

    public function addProduit(Produit $produit): static
    {
        if (!$this->produits->contains($produit)) {
            $this->produits->add($produit);
            $produit->setEnseigne($this);
        }
        return $this;
    }

    public function removeProduit(Produit $produit): static
    {
        if ($this->produits->removeElement($produit)) {
            if ($produit->getEnseigne() === $this) {
               $produit->setEnseigne(null);
            }
        }
        return $this;
    }

    public function getLogoUrl(): ?string
    {
        return $this->logoUrl;
    }

    public function setLogoUrl(?string $logoUrl): static
    {
        $this->logoUrl = $logoUrl;
        return $this;
    }

    public function getCoverImageUrl(): ?string
    {
        return $this->coverImageUrl;
    }

    public function setCoverImageUrl(?string $coverImageUrl): static
    {
        $this->coverImageUrl = $coverImageUrl;
        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;
        return $this;
    }
}