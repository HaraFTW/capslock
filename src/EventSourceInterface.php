<?php

namespace App;

use App\Exception\EventSourceException;

interface EventSourceInterface
{
    public function getName(): string;

    /**
     * @return Event[] Events sorted by ID ascending, at most $limit items
     *
     * @throws EventSourceException When the source is unavailable
     */
    public function fetchEvents(int $afterEventId, int $limit = 1000): array;
}
