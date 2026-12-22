<?php

declare(strict_types=1);

use App\Engine\EventStore\Application\AppendEventsHandler;
use App\Engine\EventStore\Domain\Exception\ExpectedVersionMismatch;
use App\Engine\EventStore\Domain\Exception\IdempotencyConflict;
use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\EventEnvelope;
use App\Engine\EventStore\Domain\Model\EventId;
use App\Engine\EventStore\Domain\Model\EventType;
use App\Engine\EventStore\Domain\Model\ExpectedVersion;
use App\Engine\EventStore\Domain\Model\IdempotencyKey;
use App\Engine\EventStore\Domain\Model\StreamId;
use App\Engine\EventStore\Infrastructure\Clock\SystemClock;
use App\Engine\EventStore\Infrastructure\Persistence\Pdo\PdoPostgresEventStore;
use App\Engine\EventStore\Infrastructure\Persistence\Pdo\PdoTransactionManager;
use Dotenv\Dotenv;

function eventStorePgConnection(): PDO
{
    $envPath = base_path('.env');

    if (! is_file($envPath)) {
        throw new RuntimeException('The local .env file is required for PostgreSQL integration tests.');
    }

    $env = Dotenv::parse((string) file_get_contents($envPath));
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $env['DB_HOST'] ?? '127.0.0.1',
        $env['DB_PORT'] ?? '5432',
        $env['DB_DATABASE'] ?? 'laravel',
        $env['DB_SSLMODE'] ?? 'prefer',
    );

    return new PDO($dsn, $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

function eventStoreTestStream(string $name): StreamId
{
    return StreamId::fromParts('fixture', $name.'-'.bin2hex(random_bytes(6)));
}

function eventStoreEnvelope(string $id, StreamId $stream, array $payload = []): EventEnvelope
{
    return new EventEnvelope(
        EventId::fromString($id),
        $stream,
        EventType::fromString('fixture.recorded'),
        $payload,
        ['source' => 'fixture-simulator'],
        '2026-01-01T00:00:00Z',
    );
}

function eventStoreCommand(
    StreamId $stream,
    string $key,
    ExpectedVersion $expected,
    array $events,
): AppendEvents {
    return new AppendEvents(
        $stream,
        $expected,
        IdempotencyKey::fromString($key),
        $events,
    );
}

function eventStoreIdempotencyExists(PDO $pdo, string $key): bool
{
    $statement = $pdo->prepare(
        'SELECT 1 FROM event_store_idempotency WHERE idempotency_key = :key',
    );
    $statement->execute(['key' => $key]);

    return $statement->fetchColumn() !== false;
}

function eventStoreCurrentVersion(PDO $pdo, string $streamKey): int
{
    $statement = $pdo->prepare(
        'SELECT current_version FROM event_store_streams WHERE stream_key = :key',
    );
    $statement->execute(['key' => $streamKey]);

    return (int) $statement->fetchColumn();
}

beforeEach(function (): void {
    try {
        $this->eventStorePdo = eventStorePgConnection();
    } catch (PDOException $exception) {
        $this->markTestSkipped('PostgreSQL is unavailable for the Event Store integration test.');
    }

    $schema = $this->eventStorePdo
        ->query("SELECT to_regclass('public.event_store_events')")
        ->fetchColumn();

    if ($schema === null || $schema === false) {
        $this->markTestSkipped('Run the Event Store migration against PostgreSQL first.');
    }

    $this->eventStorePdo->beginTransaction();

    $this->eventStore = new PdoPostgresEventStore($this->eventStorePdo, new SystemClock);
    $this->eventStoreHandler = new AppendEventsHandler(
        $this->eventStore,
        new PdoTransactionManager($this->eventStorePdo),
    );
});

afterEach(function (): void {
    if (isset($this->eventStorePdo) && $this->eventStorePdo->inTransaction()) {
        $this->eventStorePdo->rollBack();
    }
});

it('persists and retrieves events in order with incremental versions', function (): void {
    $stream = eventStoreTestStream('order');
    $suffix = bin2hex(random_bytes(4));
    $key = 'order-'.$suffix;

    $command = eventStoreCommand($stream, $key, ExpectedVersion::noStream(), [
        eventStoreEnvelope('order-1-'.$suffix, $stream, ['sequence' => 1]),
        eventStoreEnvelope('order-2-'.$suffix, $stream, ['sequence' => 2]),
        eventStoreEnvelope('order-3-'.$suffix, $stream, ['sequence' => 3]),
    ]);

    $result = $this->eventStoreHandler->handle($command);

    expect($result->firstVersion->value)->toBe(1)
        ->and($result->lastVersion->value)->toBe(3)
        ->and($result->wasReplayed())->toBeFalse();

    $loaded = $this->eventStore->loadStream($stream);

    expect($loaded)->toHaveCount(3);
    expect(array_map(
        static fn ($recorded): int => $recorded->streamVersion->value,
        $loaded->all(),
    ))->toBe([1, 2, 3]);
    expect(array_map(
        static fn ($recorded): string => $recorded->eventId()->toString(),
        $loaded->all(),
    ))->toBe([
        'order-1-'.$suffix,
        'order-2-'.$suffix,
        'order-3-'.$suffix,
    ]);
    expect($loaded->all()[0]->event->payload)->toBe(['sequence' => 1]);
    expect($loaded->all()[0]->event->metadata)->toBe(['source' => 'fixture-simulator']);

    $next = $this->eventStoreHandler->handle(eventStoreCommand(
        $stream,
        'order-next-'.$suffix,
        ExpectedVersion::exact($result->lastVersion),
        [eventStoreEnvelope('order-4-'.$suffix, $stream, ['sequence' => 4])],
    ));

    expect($next->firstVersion->value)->toBe(4)
        ->and($next->lastVersion->value)->toBe(4);
    expect($this->eventStore->loadStream($stream))->toHaveCount(4);
});

it('rejects an incorrect expected version without persisting events', function (): void {
    $stream = eventStoreTestStream('version');
    $suffix = bin2hex(random_bytes(4));

    $this->eventStoreHandler->handle(eventStoreCommand(
        $stream,
        'version-first-'.$suffix,
        ExpectedVersion::noStream(),
        [eventStoreEnvelope('version-1-'.$suffix, $stream)],
    ));

    $rejectedKey = 'version-rejected-'.$suffix;

    try {
        $this->eventStoreHandler->handle(eventStoreCommand(
            $stream,
            $rejectedKey,
            ExpectedVersion::noStream(),
            [eventStoreEnvelope('version-rejected-'.$suffix, $stream)],
        ));
        $this->fail('An incorrect expected version must be rejected.');
    } catch (ExpectedVersionMismatch) {
        $this->assertTrue(true);
    }

    expect($this->eventStore->loadStream($stream))->toHaveCount(1)
        ->and(eventStoreIdempotencyExists($this->eventStorePdo, $rejectedKey))->toBeFalse()
        ->and(eventStoreCurrentVersion($this->eventStorePdo, $stream->toString()))->toBe(1);
});

it('replays a repeated idempotency key without duplicating events', function (): void {
    $stream = eventStoreTestStream('replay');
    $suffix = bin2hex(random_bytes(4));
    $command = eventStoreCommand(
        $stream,
        'replay-'.$suffix,
        ExpectedVersion::noStream(),
        [eventStoreEnvelope('replay-1-'.$suffix, $stream, ['attempt' => 1])],
    );

    $first = $this->eventStoreHandler->handle($command);
    $replay = $this->eventStoreHandler->handle($command);

    expect($replay->wasReplayed())->toBeTrue()
        ->and($replay->firstVersion->value)->toBe($first->firstVersion->value)
        ->and($replay->lastVersion->value)->toBe($first->lastVersion->value)
        ->and(array_map(
            static fn ($id): string => $id->toString(),
            $replay->eventIds,
        ))->toBe(['replay-1-'.$suffix]);
    expect($this->eventStore->loadStream($stream))->toHaveCount(1);
});

it('rejects reuse of an idempotency key with a different command', function (): void {
    $stream = eventStoreTestStream('conflict');
    $suffix = bin2hex(random_bytes(4));
    $key = 'conflict-'.$suffix;

    $this->eventStoreHandler->handle(eventStoreCommand(
        $stream,
        $key,
        ExpectedVersion::noStream(),
        [eventStoreEnvelope('conflict-1-'.$suffix, $stream)],
    ));

    try {
        $this->eventStoreHandler->handle(eventStoreCommand(
            $stream,
            $key,
            ExpectedVersion::noStream(),
            [eventStoreEnvelope('conflict-2-'.$suffix, $stream, ['different' => true])],
        ));
        $this->fail('Reusing an idempotency key with another command must be rejected.');
    } catch (IdempotencyConflict) {
        $this->assertTrue(true);
    }

    expect($this->eventStore->loadStream($stream))->toHaveCount(1);
});

it('rolls back all events and the idempotency record when an append fails', function (): void {
    $otherStream = eventStoreTestStream('atomic-source');
    $stream = eventStoreTestStream('atomic-target');
    $suffix = bin2hex(random_bytes(4));
    $duplicateId = 'duplicate-'.$suffix;

    $this->eventStoreHandler->handle(eventStoreCommand(
        $otherStream,
        'atomic-source-'.$suffix,
        ExpectedVersion::noStream(),
        [eventStoreEnvelope($duplicateId, $otherStream)],
    ));

    $failedKey = 'atomic-failed-'.$suffix;

    try {
        $this->eventStoreHandler->handle(eventStoreCommand(
            $stream,
            $failedKey,
            ExpectedVersion::noStream(),
            [
                eventStoreEnvelope('atomic-first-'.$suffix, $stream),
                eventStoreEnvelope($duplicateId, $stream),
            ],
        ));
        $this->fail('A duplicate event id must abort the append.');
    } catch (Throwable) {
        $this->assertTrue(true);
    }

    expect($this->eventStore->loadStream($stream)->isEmpty())->toBeTrue()
        ->and(eventStoreIdempotencyExists($this->eventStorePdo, $failedKey))->toBeFalse()
        ->and(eventStoreCurrentVersion($this->eventStorePdo, $stream->toString()))->toBe(0);
});

it('rejects updates and deletions of stored events', function (): void {
    $stream = eventStoreTestStream('immutable');
    $suffix = bin2hex(random_bytes(4));
    $eventId = 'immutable-1-'.$suffix;

    $this->eventStoreHandler->handle(eventStoreCommand(
        $stream,
        'immutable-'.$suffix,
        ExpectedVersion::noStream(),
        [eventStoreEnvelope($eventId, $stream, ['label' => 'original'])],
    ));

    $updateRejected = false;
    $this->eventStorePdo->exec('SAVEPOINT immutability_update');

    try {
        $statement = $this->eventStorePdo->prepare(
            'UPDATE event_store_events SET payload = :payload WHERE event_id = :event_id',
        );
        $statement->execute([
            'payload' => '{"label":"changed"}',
            'event_id' => $eventId,
        ]);
    } catch (PDOException) {
        $updateRejected = true;
    } finally {
        $this->eventStorePdo->exec('ROLLBACK TO SAVEPOINT immutability_update');
        $this->eventStorePdo->exec('RELEASE SAVEPOINT immutability_update');
    }

    $deleteRejected = false;
    $this->eventStorePdo->exec('SAVEPOINT immutability_delete');

    try {
        $statement = $this->eventStorePdo->prepare(
            'DELETE FROM event_store_events WHERE event_id = :event_id',
        );
        $statement->execute(['event_id' => $eventId]);
    } catch (PDOException) {
        $deleteRejected = true;
    } finally {
        $this->eventStorePdo->exec('ROLLBACK TO SAVEPOINT immutability_delete');
        $this->eventStorePdo->exec('RELEASE SAVEPOINT immutability_delete');
    }

    $loaded = $this->eventStore->loadStream($stream);

    expect($updateRejected)->toBeTrue()
        ->and($deleteRejected)->toBeTrue()
        ->and($loaded)->toHaveCount(1)
        ->and($loaded->all()[0]->event->payload)->toBe(['label' => 'original']);
});
