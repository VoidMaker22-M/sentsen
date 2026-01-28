<?php

namespace App\Entity;
use App\Repository\WebhookEventDedupRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WebhookEventDedupRepository::class)]
#[ORM\Table(name: 'webhook_event_dedup')]
class WebhookEventDedup
{
    #[ORM\Id]
    #[ORM\Column(length: 40)]
    private string $provider;

    #[ORM\Id]
    #[ORM\Column(length: 120)]
    private string $eventId;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $processedAt;

    public function __construct(string $provider, string $eventId)
    {
        $this->provider = $provider;
        $this->eventId = $eventId;
        $this->processedAt = new \DateTimeImmutable();
    }

    public function getProvider(): string { return $this->provider; }
    public function getEventId(): string { return $this->eventId; }
    public function getProcessedAt(): \DateTimeImmutable { return $this->processedAt; }
}