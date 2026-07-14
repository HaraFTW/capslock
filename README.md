# Event Loading Mechanism

Design and core implementation for a distributed event loading system.

## Requirements coverage

- **Interfaces** for remote event retrieval, storage, and distributed coordination
- **Implemented** main loader with infinite round-robin loop
- **Not implemented** concrete storage, network clients, or database-backed coordinator (left to future implementations)
- **Parallel safety** delegated to `SourceCoordinatorInterface` (lock + global 200 ms rate limit per source)
- **Error handling** logs unavailable sources and continues the loop

## Project structure

```
src/
  Event.php
  EventSourceInterface.php
  EventStorageInterface.php
  SourceCoordinatorInterface.php
  EventLoaderInterface.php
  EventLoader.php
tests/
  EventLoaderTest.php
  Support/
```

## Setup

Requires PHP 8.1+ and Composer.

```bash
composer install
```

## Run tests

```bash
vendor/bin/phpunit
```

## How the loader works

1. Iterate sources in round-robin forever.
2. Read `lastStoredEventId` from storage.
3. Claim fetch rights via coordinator (skip if another instance already claimed this source).
4. Wait until 200 ms have passed since the last request to this source.
5. Fetch up to 1000 events with `id > lastStoredEventId`.
6. Store returned events.
7. On source failure: log and skip; the loop continues.

## Production implementations (not included)

- `EventSourceInterface`: HTTP client, gRPC, etc.
- `EventStorageInterface`: relational database tables for events and per-source cursors
- `SourceCoordinatorInterface`: shared database row locks or Redis `SET NX` with TTL plus `last_request_at`

## Example wiring

```php
use App\EventLoader;
use Psr\Log\NullLogger;

$loader = new EventLoader(
    sources: [$ordersSource, $paymentsSource],
    storage: $eventStorage,
    coordinator: $sourceCoordinator,
    logger: $logger,
);

$loader->run();
```

`run()` never returns under normal operation.
