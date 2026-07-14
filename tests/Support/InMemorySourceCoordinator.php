<?php

namespace App\Tests\Support;

use App\SourceCoordinatorInterface;

final class InMemorySourceCoordinator implements SourceCoordinatorInterface
{
    /** @var array<string, true> */
    private array $lockedSources = [];

    /** @var array<string, float> */
    private array $lastRequestAt = [];

    public function claimFetch(string $sourceName, int $lastStoredEventId): ?int
    {
        if (isset($this->lockedSources[$sourceName])) {
            return null;
        }

        $this->lockedSources[$sourceName] = true;

        return $lastStoredEventId;
    }

    public function waitForRateLimit(string $sourceName): void
    {
        $now = microtime(true);
        $lastRequestAt = $this->lastRequestAt[$sourceName] ?? 0.0;
        $elapsedMs = ($now - $lastRequestAt) * 1000;

        if ($elapsedMs < 200) {
            usleep((int) ((200 - $elapsedMs) * 1000));
        }

        $this->lastRequestAt[$sourceName] = microtime(true);
    }

    public function releaseFetch(string $sourceName): void
    {
        unset($this->lockedSources[$sourceName]);
    }

    public function lockSource(string $sourceName): void
    {
        $this->lockedSources[$sourceName] = true;
    }
}
