<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\LivraisonRepository;

#[ORM\Entity(repositoryClass: LivraisonRepository::class)]
#[ORM\Table(name: 'livraison')]
#[ORM\Index(name: 'idx_livraison_livreur', columns: ['livreur_id'])]
#[ORM\Index(name: 'idx_livraison_statut', columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
class Livraison
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 30)]
    private string $statut = 'A_AFFECTER';

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $pickupAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $lastLat = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $lastLng = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $pickupQrCode = null;

    #[ORM\Column(type: 'string', length: 6, nullable: true)]
    private ?string $pickupPinCode = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $pickupCodeExpiresAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $pickupRequestedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $pickupVerifiedAt = null;

    #[ORM\Column(type: 'string', length: 10, nullable: true)]
    private ?string $pickupMethod = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $pickupAttempts = 0;

    /****************************************************************
     * ID de l'utilisateur marchand qui a validé la remise
    *****************************************************************/
    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $pickupVerifiedByUserId = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $vehiculeRequis = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $distanceTotaleKm = null;

    #[ORM\ManyToOne(targetEntity: Commande::class)]
    #[ORM\JoinColumn(name: 'commande_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Commande $commande;

    #[ORM\ManyToOne(targetEntity: Livreur::class)]
    #[ORM\JoinColumn(name: 'livreur_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Livreur $livreur = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->pickupAttempts = 0;
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
        if ($this->createdAt === null) {
            $this->createdAt = new \DateTimeImmutable();
        }
    }

    // ============== GETTERS/SETTERS ==============

    public function getId(): ?int { return $this->id; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getPickupAt(): ?\DateTimeImmutable { return $this->pickupAt; }
    public function setPickupAt(?\DateTimeImmutable $dt): self { $this->pickupAt = $dt; return $this; }

    public function getDeliveredAt(): ?\DateTimeImmutable { return $this->deliveredAt; }
    public function setDeliveredAt(?\DateTimeImmutable $dt): self { $this->deliveredAt = $dt; return $this; }

    public function getLastLat(): ?float { return $this->lastLat; }
    public function setLastLat(?float $lat): self { $this->lastLat = $lat; return $this; }

    public function getLastLng(): ?float { return $this->lastLng; }
    public function setLastLng(?float $lng): self { $this->lastLng = $lng; return $this; }

    public function getCommande(): Commande { return $this->commande; }
    public function setCommande(Commande $commande): self { $this->commande = $commande; return $this; }

    public function getLivreur(): ?Livreur { return $this->livreur; }
    public function setLivreur(?Livreur $livreur): self { $this->livreur = $livreur; return $this; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getDistanceTotaleKm(): ?float { return $this->distanceTotaleKm; }
    public function setDistanceTotaleKm(?float $distance): self { $this->distanceTotaleKm = $distance; return $this; }

    public function getVehiculeRequis(): ?string { return $this->vehiculeRequis; }
    public function setVehiculeRequis(?string $vehicule): self { $this->vehiculeRequis = $vehicule; return $this; }

    public function getPickupQrCode(): ?string { return $this->pickupQrCode; }
    public function setPickupQrCode(?string $code): self { $this->pickupQrCode = $code; return $this; }

    public function getPickupPinCode(): ?string { return $this->pickupPinCode; }
    public function setPickupPinCode(?string $code): self { $this->pickupPinCode = $code; return $this; }

    public function getPickupCodeExpiresAt(): ?\DateTimeImmutable { return $this->pickupCodeExpiresAt; }
    public function setPickupCodeExpiresAt(?\DateTimeImmutable $dt): self { $this->pickupCodeExpiresAt = $dt; return $this; }

    public function getPickupRequestedAt(): ?\DateTimeImmutable { return $this->pickupRequestedAt; }
    public function setPickupRequestedAt(?\DateTimeImmutable $dt): self { $this->pickupRequestedAt = $dt; return $this; }

    public function getPickupVerifiedAt(): ?\DateTimeImmutable { return $this->pickupVerifiedAt; }
    public function setPickupVerifiedAt(?\DateTimeImmutable $dt): self { $this->pickupVerifiedAt = $dt; return $this; }

    public function getPickupMethod(): ?string { return $this->pickupMethod; }
    public function setPickupMethod(?string $method): self { $this->pickupMethod = $method; return $this; }

    public function getPickupAttempts(): ?int { return $this->pickupAttempts; }
    public function setPickupAttempts(?int $attempts): self { $this->pickupAttempts = $attempts; return $this; }

    public function getPickupVerifiedByUserId(): ?int { return $this->pickupVerifiedByUserId; }
    public function setPickupVerifiedByUserId(?int $userId): self { $this->pickupVerifiedByUserId = $userId; return $this; }

    // ============== MÉTHODES UTILITAIRES ==============

    // Incrémente le nombre de tentatives de pickup
    public function incrementPickupAttempts(): self
    {
        $this->pickupAttempts = ($this->pickupAttempts ?? 0) + 1;
        return $this;
    }

    // Vérifie si les codes de pickup sont expirés
    public function arePickupCodesExpired(): bool
    {
        if ($this->pickupCodeExpiresAt === null) {
            return true;
        }
        return $this->pickupCodeExpiresAt < new \DateTimeImmutable();
    }

    /*
     *  Génère de nouveaux codes de pickup (QR + PIN)
     * - Utilisé à chaque nouvelle enseigne dans le système multi-points
    */
    public function generatePickupCodes(): self
    {
        // Générer un QR code unique (UUID + timestamp)
        $this->pickupQrCode = bin2hex(random_bytes(16)) . '_' . time();
        
        // Générer un PIN aléatoire de 6 chiffres (100000-999999)
        $this->pickupPinCode = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        
        // Permet au livreur d'avoir plus de temps pour récupérer tous les points
        $this->pickupCodeExpiresAt = (new \DateTimeImmutable())->modify('+60 minutes');
        
        // Marquer la date de demande (écrase la précédente si régénération)
        $this->pickupRequestedAt = new \DateTimeImmutable();
        
        // Réinitialiser les tentatives
        $this->pickupAttempts = 0;
        
        return $this;
    }

    // Réinitialise les codes de pickup
    public function resetPickupCodes(): self
    {
        $this->pickupQrCode = null;
        $this->pickupPinCode = null;
        $this->pickupCodeExpiresAt = null;
        $this->pickupRequestedAt = null;
        $this->pickupAttempts = 0;
        return $this;
    }

    public function __toString(): string { return (string)($this->id ?? 'livraison'); }
}