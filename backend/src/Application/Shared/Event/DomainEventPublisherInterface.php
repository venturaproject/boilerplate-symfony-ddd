<?php

declare(strict_types=1);

namespace App\Application\Shared\Event;

use App\Domain\Shared\DomainEvent;

interface DomainEventPublisherInterface
{
    /**
     * Persists an event for at-least-once delivery. Callers must invoke this from
     * their use case transaction so state and outbox registration are atomic.
     */
    public function publish(DomainEvent $event): void;
}
