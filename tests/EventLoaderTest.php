<?php

namespace App\Tests;

use App\Event;
use App\EventSourceInterface;
use App\Exception\EventSourceException;
use App\Tests\Support\InMemoryEventStorage;
use App\Tests\Support\InMemorySourceCoordinator;
use App\Tests\Support\RecordingLogger;
use App\Tests\Support\TestableEventLoader;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class EventLoaderTest extends TestCase
{
    public function testLoadsEventsFromSourcesInRoundRobinOrder(): void
    {
        $storage = new InMemoryEventStorage();
        $coordinator = new InMemorySourceCoordinator();
        $fetchLog = [];

        $orders = $this->createSource('orders', [
            0 => [new Event(1, ['type' => 'created'])],
            1 => [new Event(2, ['type' => 'paid'])],
        ], $fetchLog);

        $payments = $this->createSource('payments', [
            0 => [new Event(10, ['amount' => 100])],
        ], $fetchLog);

        $loader = new TestableEventLoader(
            [$orders, $payments],
            $storage,
            $coordinator,
            new NullLogger(),
        );

        $loader->runForRounds(2);

        self::assertSame(
            ['orders:0', 'payments:0', 'orders:1', 'payments:10'],
            $fetchLog,
        );
        self::assertSame(2, $storage->getLastStoredEventId('orders'));
        self::assertSame(10, $storage->getLastStoredEventId('payments'));
        self::assertCount(3, $storage->storedEvents());
    }

    public function testSkipsSourceWhenAnotherInstanceHasClaimedIt(): void
    {
        $storage = new InMemoryEventStorage();
        $coordinator = new InMemorySourceCoordinator();
        $coordinator->lockSource('orders');
        $fetchLog = [];

        $orders = $this->createSource('orders', [
            0 => [new Event(1)],
        ], $fetchLog);

        $loader = new TestableEventLoader(
            [$orders],
            $storage,
            $coordinator,
            new NullLogger(),
        );

        $loader->runForRounds(1);

        self::assertSame([], $fetchLog);
        self::assertSame(0, $storage->getLastStoredEventId('orders'));
    }

    public function testLogsAndSkipsUnavailableSource(): void
    {
        $storage = new InMemoryEventStorage();
        $coordinator = new InMemorySourceCoordinator();
        $logger = new RecordingLogger();

        $failingSource = new class implements EventSourceInterface {
            public function getName(): string
            {
                return 'broken';
            }

            public function fetchEvents(int $afterEventId, int $limit = 1000): array
            {
                throw new EventSourceException('Network failure');
            }
        };

        $loader = new TestableEventLoader(
            [$failingSource],
            $storage,
            $coordinator,
            $logger,
        );

        $loader->runForRounds(1);

        self::assertCount(1, $logger->messages);
        self::assertSame('Event source is unavailable.', $logger->messages[0]['message']);
        self::assertSame('broken', $logger->messages[0]['context']['source']);
    }

    /**
     * @param array<int, Event[]> $responses
     * @param string[]            $fetchLog
     */
    private function createSource(string $name, array $responses, array &$fetchLog): EventSourceInterface
    {
        return new class($name, $responses, $fetchLog) implements EventSourceInterface {
            /**
             * @param array<int, Event[]> $responses
             * @param string[]            $fetchLog
             */
            public function __construct(
                private readonly string $name,
                private readonly array $responses,
                private array &$fetchLog,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function fetchEvents(int $afterEventId, int $limit = 1000): array
            {
                $this->fetchLog[] = $this->name . ':' . $afterEventId;

                return $this->responses[$afterEventId] ?? [];
            }
        };
    }
}
