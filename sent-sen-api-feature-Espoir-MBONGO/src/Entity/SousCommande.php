<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\SousCommandeRepository;

#[ORM\Entity(repositoryClass: SousCommandeRepository::class)]
#[ORM\Table(name: 'sous_commande')]
#[ORM\Index(name: 'idx_sous_commande_commande', columns: ['commande_id'])]
#[ORM\Index(name: 'idx_sous_commande_enseigne', columns: ['enseigne_id'])]
#[ORM\Index(name: 'idx_sous_commande_livraison', columns: ['livraison_id'])]
#[ORM\Index(name: 'idx_sous_commande_ordre', columns: ['ordre_collecte'])]
class SousCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 20)]
    private string $statut = 'A_VALIDER';

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $prepEtaMinutes = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $ordreCollecte = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isRecuperee = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $recupereeAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(targetEntity: Commande::class, inversedBy: 'sousCommandes')]
    #[ORM\JoinColumn(name: 'commande_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Commande $commande;

    #[ORM\ManyToOne(targetEntity: Enseigne::class)]
    #[ORM\JoinColumn(name: 'enseigne_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Enseigne $enseigne;

    #[ORM\ManyToOne(targetEntity: Livraison::class)]
    #[ORM\JoinColumn(name: 'livraison_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Livraison $livraison = null;

    // ================================= Collection de lignes de commande =====================
    #[ORM\OneToMany(mappedBy: 'sousCommande', targetEntity: LigneCommande::class, cascade: ['persist', 'remove'])]
    private Collection $lignes;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
        $this->statut = 'A_VALIDER';
        $this->lignes = new ArrayCollection(); // Initialiser la collection
    }


    // ======================== Gettes / Setters ========================================

    public function getId(): ?int { return $this->id; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $s): self { $this->statut = $s; return $this; }

    public function getPrepEtaMinutes(): ?int { return $this->prepEtaMinutes; }
    public function setPrepEtaMinutes(?int $m): self { $this->prepEtaMinutes = $m; return $this; }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $dt): self { $this->updatedAt = $dt; return $this; }

    public function getCommande(): Commande { return $this->commande; }
    public function setCommande(Commande $c): self { $this->commande = $c; return $this; }

    public function getEnseigne(): Enseigne { return $this->enseigne; }
    public function setEnseigne(Enseigne $e): self { $this->enseigne = $e; return $this; }

    public function getOrdreCollecte(): ?int { return $this->ordreCollecte; }
    public function setOrdreCollecte(?int $ordre): self { $this->ordreCollecte = $ordre; return $this; }

    public function isRecuperee(): bool { return $this->isRecuperee; }
    public function setIsRecuperee(bool $recuperee): self { $this->isRecuperee = $recuperee; return $this; }

    public function getRecupereeAt(): ?\DateTimeImmutable { return $this->recupereeAt; }
    public function setRecupereeAt(?\DateTimeImmutable $dt): self { $this->recupereeAt = $dt; return $this; }

    public function getLivraison(): ?Livraison { return $this->livraison; }
    public function setLivraison(?Livraison $livraison): self{$this->livraison = $livraison; return $this;}

    /**
     * @return Collection<int, LigneCommande>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): self
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setSousCommande($this);
        }
        return $this;
    }

    public function removeLigne(LigneCommande $ligne): self
    {
        $this->lignes->removeElement($ligne);
        return $this;
    }

    // Calculer le sous-total
    public function getSubtotal(): float
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            $total += (float)$ligne->getTotalLigne();
        }
        return $total;
    }

    public function __toString(): string { return (string)($this->id ?? 'sous_commande'); }
}