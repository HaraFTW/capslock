<?php

namespace App;

interface SourceCoordinatorInterface
{
    /**
     * Attempt to claim the right to fetch the next batch for a source.
     *
     * Returns the event ID to pass as $afterEventId when the claim succeeds,
     * or null when another loader instance is already fetching this source.
     */
    public function claimFetch(string $sourceName, int $lastStoredEventId): ?int;

    /**
     * Block until at least 200 ms have passed since the last request
     * to this source by any loader instance.
     */
    public function waitForRateLimit(string $sourceName): void;

    public function releaseFetch(string $sourceName): void;
}
