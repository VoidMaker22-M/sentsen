<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\PanierRepository;

#[ORM\Entity(repositoryClass: PanierRepository::class)]
#[ORM\Table(name: 'panier')]
#[ORM\UniqueConstraint(name: 'uniq_panier_client', columns: ['client_id'])]
class Panier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\OneToOne(targetEntity: Client::class, inversedBy: 'panier')]
    #[ORM\JoinColumn(name: 'client_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Client $client;

    /** @var Collection<int, PanierItem> */
    #[ORM\OneToMany(mappedBy: 'panier', targetEntity: PanierItem::class, cascade: ['persist', 'remove'])]
    private Collection $items;

    public function __construct() 
    { 
        $this->updatedAt = new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    public function getClient(): Client { return $this->client; }
    public function setClient(Client $client): self { $this->client = $client; return $this; }

    /** @return Collection<int, PanierItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(PanierItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setPanier($this);
        }
        return $this;
    }

    
    public function removeItem(PanierItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getPanier() === $this) {
                $item->setPanier(null);
            }
        }
        return $this;
    }

    public function __toString(): string { return (string)($this->id ?? 'panier'); }
}
