<?php

namespace App\Tests\Support;

use App\Event;
use App\EventLoader;
use App\EventSourceInterface;
use App\EventStorageInterface;
use App\SourceCoordinatorInterface;

final class InMemoryEventStorage implements EventStorageInterface
{
    /** @var array<string, int> */
    private array $lastStoredEventIds = [];

    /** @var array<int, array{source: string, event: Event}> */
    private array $storedEvents = [];

    public function getLastStoredEventId(string $sourceName): int
    {
        return $this->lastStoredEventIds[$sourceName] ?? 0;
    }

    public function storeEvents(string $sourceName, array $events): void
    {
        foreach ($events as $event) {
            $this->storedEvents[] = ['source' => $sourceName, 'event' => $event];
            $this->lastStoredEventIds[$sourceName] = max(
                $this->lastStoredEventIds[$sourceName] ?? 0,
                $event->id,
            );
        }
    }

    /**
     * @return array<int, array{source: string, event: Event}>
     */
    public function storedEvents(): array
    {
        return $this->storedEvents;
    }
}
