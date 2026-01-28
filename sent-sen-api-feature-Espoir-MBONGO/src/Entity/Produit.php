<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'produit')]
#[ORM\Index(name: 'idx_produit_enseigne_dispo', columns: ['enseigne_id', 'is_available'])]
#[ORM\Index(name: 'idx_produit_category', columns: ['category_id'])]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $price;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: 'integer')]
    private int $stock = 0;

    #[ORM\Column(name: 'is_available', type: 'boolean')]
    private bool $isAvailable = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    // --- Relations ---

    #[ORM\ManyToOne(targetEntity: Enseigne::class, inversedBy: 'produits')]
    #[ORM\JoinColumn(name: 'enseigne_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private ?Enseigne $enseigne;

    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Category $category = null;

    public function __construct()
    {
        $this->createdAt   = new \DateTimeImmutable();
        $this->isAvailable = true;
        $this->stock       = 0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    /** Prix au format chaîne, ex: "1999.99" */
    public function getPrice(): string
    {
        return $this->price;
    }
    /** Définir un DECIMAL sous forme de chaîne, ex: "1999.99" */
    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }
    public function setImageUrl(?string $imageUrl): self
    {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }
    public function setStock(int $stock): self
    {
        $this->stock = $stock;
        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }
    public function setIsAvailable(bool $isAvailable): self
    {
        $this->isAvailable = $isAvailable;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getEnseigne(): ?Enseigne
    {
        return $this->enseigne;
    }
    public function setEnseigne(?Enseigne $enseigne): self
    {
        $this->enseigne = $enseigne;
        return $this;
    }


    public function getCategory(): ?Category
    {
        return $this->category;
    }
    public function setCategory(?Category $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? (string) $this->id;
    }
}
