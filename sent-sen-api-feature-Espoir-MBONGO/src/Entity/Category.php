<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
#[ORM\Table(name: 'category')]
#[ORM\Index(name: 'idx_category_parent', columns: ['parent_id'])]
#[ORM\Index(name: 'idx_category_enseigne', columns: ['enseigne_id'])]
#[ORM\UniqueConstraint(name: 'uniq_category_parent_name', columns: ['parent_id', 'name'])]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', length: 140, nullable: true)]
    private ?string $slug = null;

    #[ORM\Column(type: 'smallint')]
    private int $position = 0;

    #[ORM\Column(type: 'boolean')]
    private bool $isActive = true;

    #[ORM\Column(name: 'icon_url', type: 'string', length: 255, nullable: true)]
    private ?string $iconUrl = null;

    #[ORM\Column(type: 'string', length: 20)]
    private string $type = 'secondary';

    // Catégories secondaires peuvent avoir un parent
    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'id', onDelete: 'SET NULL', nullable: true)]
    private ?Category $parent = null;

    /** @var Collection<int, Category> */
    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class)]
    private Collection $children;

    // Null = catégorie globale admin, non-null = catégorie personnalisée
    #[ORM\ManyToOne(targetEntity: Enseigne::class)]
    #[ORM\JoinColumn(name: 'enseigne_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
    private ?Enseigne $enseigne = null;

    /** @var Collection<int, Enseigne> */
    #[ORM\OneToMany(targetEntity: Enseigne::class, mappedBy: 'category')]
    private Collection $enseignes;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->enseignes = new ArrayCollection();
    }

    // -------- Getters/Setters --------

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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): self
    {
        $this->position = $position;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $active): self
    {
        $this->isActive = $active;
        return $this;
    }

    public function getIconUrl(): ?string
    {
        return $this->iconUrl;
    }

    public function setIconUrl(?string $iconUrl): self
    {
        $this->iconUrl = $iconUrl;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        if ($parent && $parent === $this) {
            throw new \InvalidArgumentException('Une catégorie ne peut pas être son propre parent.');
        }
        $this->parent = $parent;
        return $this;
    }

    /** @return Collection<int, Category> */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(self $child): self
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }
        return $this;
    }

    public function removeChild(self $child): self
    {
        if ($this->children->removeElement($child)) {
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }
        return $this;
    }

    // Enseigne propriétaire (pour catégories personnalisées)
    public function getEnseigne(): ?Enseigne
    {
        return $this->enseigne;
    }

    public function setEnseigne(?Enseigne $enseigne): self
    {
        $this->enseigne = $enseigne;
        return $this;
    }

    // Enseignes appartenant à cette catégorie
    /** @return Collection<int, Enseigne> */
    public function getEnseignes(): Collection
    {
        return $this->enseignes;
    }

    public function addEnseigne(Enseigne $enseigne): self
    {
        if (!$this->enseignes->contains($enseigne)) {
            $this->enseignes->add($enseigne);
            $enseigne->setCategory($this);
        }
        return $this;
    }

    public function removeEnseigne(Enseigne $enseigne): self
    {
        if ($this->enseignes->removeElement($enseigne)) {
            if ($enseigne->getCategory() === $this) {
                $enseigne->setCategory(null);
            }
        }
        return $this;
    }

    // -------- Helpers --------

    // Catégorie globale (créée par admin)
    public function isGlobal(): bool
    {
        return $this->enseigne === null;
    }

    // Catégorie personnalisée (créée par une enseigne)
    public function isCustom(): bool
    {
        return $this->enseigne !== null;
    }

    // Catégorie principale (Alimentaire, Électronique, etc.)
    public function isPrimary(): bool
    {
        return $this->type === 'primary';
    }

    //Catégorie secondaire (Burgers, Boissons, etc.)
    public function isSecondary(): bool
    {
        return $this->type === 'secondary';
    }

    public function __toString(): string
    {
        return $this->name ?? (string) $this->id;
    }
}