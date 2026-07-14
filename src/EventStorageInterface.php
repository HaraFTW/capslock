<?php

namespace App;

interface EventStorageInterface
{
    public function getLastStoredEventId(string $sourceName): int;

    /**
     * @param Event[] $events
     */
    public function storeEvents(string $sourceName, array $events): void;
}
