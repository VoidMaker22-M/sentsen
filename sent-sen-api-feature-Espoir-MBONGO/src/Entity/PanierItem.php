<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\PanierItemRepository;

#[ORM\Entity(repositoryClass: PanierItemRepository::class)]
#[ORM\Table(name: 'panier_item')]
#[ORM\Index(name: 'idx_panier_item_panier', columns: ['panier_id'])]
#[ORM\Index(name: 'idx_panier_item_produit', columns: ['produit_id'])]
class PanierItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $quantity = 1;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $unitPrice;

    #[ORM\ManyToOne(targetEntity: Panier::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'panier_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Panier $panier = null;

    #[ORM\ManyToOne(targetEntity: Produit::class)]
    #[ORM\JoinColumn(name: 'produit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Produit $produit;

    public function getId(): ?int { return $this->id; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): self { $this->quantity = $quantity; return $this; }

    public function getUnitPrice(): string { return $this->unitPrice; }
    public function setUnitPrice(string $unitPrice): self { $this->unitPrice = $unitPrice; return $this; }

    public function getPanier(): ?Panier { return $this->panier; }
    public function setPanier(?Panier $panier): self { $this->panier = $panier; return $this; }

    public function getProduit(): Produit { return $this->produit; }
    public function setProduit(Produit $produit): self { $this->produit = $produit; return $this; }

    public function getTotal(): string
    {
        return number_format($this->quantity * (float)$this->unitPrice, 2, '.', '');
    }

    public function __toString(): string { return (string)($this->id ?? 'panier_item'); }
}
