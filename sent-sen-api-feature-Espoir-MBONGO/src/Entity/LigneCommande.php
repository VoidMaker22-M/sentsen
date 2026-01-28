<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\LigneCommandeRepository;

#[ORM\Entity(repositoryClass: LigneCommandeRepository::class)]
#[ORM\Table(name: 'ligne_commande')]
#[ORM\Index(name: 'idx_ligne_commande_sous_commande', columns: ['sous_commande_id'])]
#[ORM\Index(name: 'idx_ligne_commande_produit', columns: ['produit_id'])]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $quantity;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $unitPrice;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalLigne;

    #[ORM\ManyToOne(targetEntity: SousCommande::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(name: 'sous_commande_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private SousCommande $sousCommande;

    #[ORM\ManyToOne(targetEntity: Produit::class)]
    #[ORM\JoinColumn(name: 'produit_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Produit $produit;

    public function getId(): ?int { return $this->id; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $q): self { $this->quantity = $q; return $this; }

    public function getUnitPrice(): string { return $this->unitPrice; }
    public function setUnitPrice(string $p): self { $this->unitPrice = $p; return $this; }

    public function getTotalLigne(): string { return $this->totalLigne; }
    public function setTotalLigne(string $t): self { $this->totalLigne = $t; return $this; }

    public function getSousCommande(): SousCommande { return $this->sousCommande; }
    public function setSousCommande(SousCommande $sc): self { $this->sousCommande = $sc; return $this; }

    public function getProduit(): Produit { return $this->produit; }
    public function setProduit(Produit $p): self { $this->produit = $p; return $this; }

    public function __toString(): string { return (string)($this->id ?? 'ligne_commande'); }
}