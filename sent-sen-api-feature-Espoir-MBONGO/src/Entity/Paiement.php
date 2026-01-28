<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\PaiementRepository;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[ORM\Table(name: 'paiement')]
#[ORM\UniqueConstraint(name: 'uniq_paiement_commande', columns: ['commande_id'])]
#[ORM\Index(name: 'idx_paiement_statut', columns: ['statut'])]
#[ORM\Index(name: 'idx_paiement_reference', columns: ['reference'])]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 10)]
    private string $methode;

    #[ORM\Column(type: 'string', length: 80, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(type: 'string', length: 12)]
    private string $statut = 'INITIE';

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payload = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToOne(inversedBy: 'paiement', targetEntity: Commande::class)]
    #[ORM\JoinColumn(name: 'commande_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Commande $commande;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
        $this->statut = 'INITIE';
    }

    public function getId(): ?int { return $this->id; }

    public function getMethode(): string { return $this->methode; }
    public function setMethode(string $methode): self { $this->methode = $methode; return $this; }

    public function getReference(): ?string { return $this->reference; }
    public function setReference(?string $reference): self { $this->reference = $reference; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getPayload(): ?array { return $this->payload; }
    public function setPayload(?array $payload): self { $this->payload = $payload; return $this; }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $dt): self { $this->updatedAt = $dt; return $this; }

    public function getCommande(): Commande { return $this->commande; }
    public function setCommande(Commande $commande): self { $this->commande = $commande; return $this; }

    public function __toString(): string { return (string)($this->id ?? 'paiement'); }
}
