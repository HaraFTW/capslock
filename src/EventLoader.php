<?php

namespace App;

use App\Exception\EventSourceException;
use Psr\Log\LoggerInterface;
use Throwable;

class EventLoader implements EventLoaderInterface
{
    private const MAX_EVENTS_PER_REQUEST = 1000;

    /** @var EventSourceInterface[] */
    private array $sources;

    /**
     * @param iterable<EventSourceInterface> $sources
     */
    public function __construct(
        iterable $sources,
        private readonly EventStorageInterface $storage,
        private readonly SourceCoordinatorInterface $coordinator,
        private readonly LoggerInterface $logger,
    ) {
        $this->sources = $this->normalizeSources($sources);
    }

    public function run(): void
    {
        if ($this->sources === []) {
            throw new \InvalidArgumentException('At least one event source is required.');
        }

        $sourceCount = count($this->sources);
        $roundRobinIndex = 0;

        while (true) {
            $source = $this->sources[$roundRobinIndex % $sourceCount];
            $roundRobinIndex++;

            try {
                $this->loadFromSource($source);
            } catch (Throwable $exception) {
                $this->logger->error('Unexpected error while loading events.', [
                    'source' => $source->getName(),
                    'exception' => $exception,
                ]);
            }
        }
    }

    private function loadFromSource(EventSourceInterface $source): void
    {
        $sourceName = $source->getName();
        $lastStoredEventId = $this->storage->getLastStoredEventId($sourceName);
        $afterEventId = $this->coordinator->claimFetch($sourceName, $lastStoredEventId);

        if ($afterEventId === null) {
            return;
        }

        try {
            $this->coordinator->waitForRateLimit($sourceName);

            $events = $source->fetchEvents($afterEventId, self::MAX_EVENTS_PER_REQUEST);

            if ($events !== []) {
                $this->storage->storeEvents($sourceName, $events);
            }
        } catch (EventSourceException $exception) {
            $this->logger->error('Event source is unavailable.', [
                'source' => $sourceName,
                'exception' => $exception,
            ]);
        } finally {
            $this->coordinator->releaseFetch($sourceName);
        }
    }

    /**
     * @param iterable<EventSourceInterface> $sources
     *
     * @return EventSourceInterface[]
     */
    private function normalizeSources(iterable $sources): array
    {
        $normalized = [];

        foreach ($sources as $source) {
            $normalized[] = $source;
        }

        return $normalized;
    }
}
