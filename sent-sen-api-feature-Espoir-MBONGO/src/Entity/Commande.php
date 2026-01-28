<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\CommandeRepository;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Table(name: 'commande')]
#[ORM\Index(name: 'idx_commande_client', columns: ['client_id'])]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalProduits = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $totalLivraison = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $total = '0.00';

    #[ORM\Column(type: 'string', length: 20)]
    private string $statut = 'BROUILLON';

    #[ORM\Column(type: 'string', length: 64)]
    private string $qrCode = '';

    #[ORM\Column(type: 'string', length: 6)]
    private string $pinCode = '';

    #[ORM\Column(type: 'string', length: 300, nullable: true)]
    private ?string $deliveryAddress = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $deliveryLat = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $deliveryLng = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $canceledAt = null;

    #[ORM\ManyToOne(targetEntity: Client::class)]
    #[ORM\JoinColumn(name: 'client_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private Client $client;

    #[ORM\OneToOne(mappedBy: 'commande', cascade: ['persist', 'remove'])]
    private ?Paiement $paiement = null;

    #[ORM\OneToMany(mappedBy: 'commande', targetEntity: SousCommande::class, cascade: ['persist', 'remove'])]
    private Collection $sousCommandes;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->sousCommandes = new ArrayCollection(); // Initialisation la collection
    }

    public function getId(): ?int { return $this->id; }

    public function getTotalProduits(): string { return $this->totalProduits; }
    public function setTotalProduits(string $v): self { $this->totalProduits = $v; return $this; }

    public function getTotalLivraison(): string { return $this->totalLivraison; }
    public function setTotalLivraison(string $v): self { $this->totalLivraison = $v; return $this; }

    public function getTotal(): string { return $this->total; }
    public function setTotal(string $v): self { $this->total = $v; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getQrCode(): string { return $this->qrCode; }
    public function setQrCode(string $qr): self { $this->qrCode = $qr; return $this; }

    public function getPinCode(): string { return $this->pinCode; }
    public function setPinCode(string $pin): self { $this->pinCode = $pin; return $this; }

    public function getDeliveryAddress(): ?string { return $this->deliveryAddress; }
    public function setDeliveryAddress(?string $address): self { $this->deliveryAddress = $address; return $this; }

    public function getDeliveryLat(): ?float { return $this->deliveryLat; }
    public function setDeliveryLat(?float $lat): self { $this->deliveryLat = $lat; return $this; }

    public function getDeliveryLng(): ?float { return $this->deliveryLng; }
    public function setDeliveryLng(?float $lng): self { $this->deliveryLng = $lng; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $dt): self { $this->createdAt = $dt; return $this; }

    public function getPaidAt(): ?\DateTimeImmutable { return $this->paidAt; }
    public function setPaidAt(?\DateTimeImmutable $dt): self { $this->paidAt = $dt; return $this; }

    public function getCanceledAt(): ?\DateTimeImmutable { return $this->canceledAt; }
    public function setCanceledAt(?\DateTimeImmutable $dt): self { $this->canceledAt = $dt; return $this; }

    public function getClient(): Client { return $this->client; }
    public function setClient(Client $client): self { $this->client = $client; return $this; }

    public function getPaiement(): ?Paiement { return $this->paiement; }
    public function setPaiement(Paiement $paiement): static
    {
        if ($paiement->getCommande() !== $this) { $paiement->setCommande($this); }
        $this->paiement = $paiement;
        return $this;
    }

    /**
     * @return Collection<int, SousCommande>
     */
    public function getSousCommandes(): Collection
    {
        return $this->sousCommandes;
    }

    public function addSousCommande(SousCommande $sousCommande): self
    {
        if (!$this->sousCommandes->contains($sousCommande)) {
            $this->sousCommandes->add($sousCommande);
            $sousCommande->setCommande($this);
        }
        return $this;
    }

    public function removeSousCommande(SousCommande $sousCommande): self
    {
        $this->sousCommandes->removeElement($sousCommande);
        return $this;
    }

    public function __toString(): string { return (string)($this->id ?? 'commande'); }
}