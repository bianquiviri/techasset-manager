<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Infrastructure\Persistence\Pdo;

use App\Engine\EventStore\Domain\Exception\ConcurrencyConflict;
use App\Engine\EventStore\Domain\Exception\CorruptStoredEvent;
use App\Engine\EventStore\Domain\Exception\EventStoreException;
use App\Engine\EventStore\Domain\Exception\EventStoreUnavailable;
use App\Engine\EventStore\Domain\Exception\ExpectedVersionMismatch;
use App\Engine\EventStore\Domain\Exception\IdempotencyConflict;
use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\AppendResult;
use App\Engine\EventStore\Domain\Model\EventEnvelope;
use App\Engine\EventStore\Domain\Model\EventId;
use App\Engine\EventStore\Domain\Model\EventStream;
use App\Engine\EventStore\Domain\Model\EventType;
use App\Engine\EventStore\Domain\Model\GlobalSequence;
use App\Engine\EventStore\Domain\Model\RecordedEvent;
use App\Engine\EventStore\Domain\Model\StreamId;
use App\Engine\EventStore\Domain\Model\StreamVersion;
use App\Engine\EventStore\Domain\Port\Clock;
use App\Engine\EventStore\Domain\Port\EventStore;
use DateTimeInterface;
use JsonException;
use PDO;
use PDOException;
use Throwable;

final readonly class PdoPostgresEventStore implements EventStore
{
    public function __construct(
        private PDO $pdo,
        private Clock $clock,
    ) {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            throw new EventStoreUnavailable('The PostgreSQL PDO driver is required.');
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function append(AppendEvents $command): AppendResult
    {
        return $this->atomically(function () use ($command): AppendResult {
            $idempotencyKey = $command->idempotencyKey->toString();

            try {
                $lock = $this->pdo->prepare('SELECT pg_advisory_xact_lock(hashtext(?)::bigint)');
                $lock->execute([$idempotencyKey]);

                $existing = $this->findIdempotency($idempotencyKey);

                if ($existing !== null) {
                    $fingerprint = (string) $existing['command_fingerprint'];

                    if (! hash_equals($fingerprint, $command->fingerprint())) {
                        throw new IdempotencyConflict('The idempotency key was used by a different command.');
                    }

                    if ($existing['stream_key'] !== $command->streamId->toString()) {
                        throw new IdempotencyConflict('The idempotency key belongs to another stream.');
                    }

                    return $this->replayResult($command->streamId, $existing);
                }

                $now = $this->clock->now()->format(DateTimeInterface::RFC3339_EXTENDED);
                $streamKey = $command->streamId->toString();

                $insertStream = $this->pdo->prepare(
                    'INSERT INTO event_store_streams
                        (stream_key, category, stream_id, current_version, created_at, updated_at)
                     VALUES
                        (:stream_key, :category, :stream_id, 0, :now, :now)
                     ON CONFLICT (stream_key) DO NOTHING',
                );
                $insertStream->execute([
                    'stream_key' => $streamKey,
                    'category' => $command->streamId->category,
                    'stream_id' => $command->streamId->identifier,
                    'now' => $now,
                ]);

                $selectStream = $this->pdo->prepare(
                    'SELECT current_version FROM event_store_streams WHERE stream_key = :stream_key FOR UPDATE',
                );
                $selectStream->execute(['stream_key' => $streamKey]);
                $currentValue = $selectStream->fetchColumn();

                if ($currentValue === false) {
                    throw new EventStoreUnavailable('The stream row is missing after upsert.');
                }

                $current = StreamVersion::fromInt((int) $currentValue);

                if (! $command->expectedVersion->matches($current)) {
                    throw new ExpectedVersionMismatch(sprintf(
                        'Expected version %s but stream is at version %d.',
                        $command->expectedVersion->label(),
                        $current->value,
                    ));
                }

                $version = $current;
                $eventIds = [];

                $insertEvent = $this->pdo->prepare(
                    'INSERT INTO event_store_events
                        (event_id, stream_key, stream_version, event_type, payload, metadata, occurred_at, recorded_at)
                     VALUES
                        (:event_id, :stream_key, :stream_version, :event_type, :payload, :metadata, :occurred_at, :recorded_at)
                     RETURNING id',
                );

                foreach ($command->events as $event) {
                    $version = $version->next();

                    $insertEvent->execute([
                        'event_id' => $event->eventId->toString(),
                        'stream_key' => $streamKey,
                        'stream_version' => $version->value,
                        'event_type' => $event->eventType->toString(),
                        'payload' => self::encodeJson($event->payload),
                        'metadata' => self::encodeJson($event->metadata),
                        'occurred_at' => $event->occurredAt,
                        'recorded_at' => $now,
                    ]);
                    $insertEvent->fetchColumn();

                    $eventIds[] = $event->eventId;
                }

                $firstVersion = StreamVersion::fromInt($current->value + 1);

                $updateStream = $this->pdo->prepare(
                    'UPDATE event_store_streams
                        SET current_version = :current_version, updated_at = :now
                      WHERE stream_key = :stream_key',
                );
                $updateStream->execute([
                    'current_version' => $version->value,
                    'now' => $now,
                    'stream_key' => $streamKey,
                ]);

                $insertIdempotency = $this->pdo->prepare(
                    'INSERT INTO event_store_idempotency
                        (idempotency_key, stream_key, command_fingerprint, first_version, last_version, event_ids, recorded_at)
                     VALUES
                        (:idempotency_key, :stream_key, :fingerprint, :first_version, :last_version, :event_ids, :recorded_at)',
                );
                $insertIdempotency->execute([
                    'idempotency_key' => $idempotencyKey,
                    'stream_key' => $streamKey,
                    'fingerprint' => $command->fingerprint(),
                    'first_version' => $firstVersion->value,
                    'last_version' => $version->value,
                    'event_ids' => self::encodeJson(array_map(
                        static fn (EventId $id): string => $id->toString(),
                        $eventIds,
                    )),
                    'recorded_at' => $now,
                ]);

                return new AppendResult($command->streamId, $firstVersion, $version, $eventIds, false);
            } catch (PDOException $exception) {
                throw $this->mapPdoException($exception);
            }
        });
    }

    public function loadStream(StreamId $streamId): EventStream
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT id, event_id, stream_version, event_type, payload, metadata, occurred_at, recorded_at
                   FROM event_store_events
                  WHERE stream_key = :stream_key
                  ORDER BY stream_version ASC',
            );
            $statement->execute(['stream_key' => $streamId->toString()]);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            throw $this->mapPdoException($exception);
        }

        $events = [];

        foreach ($rows as $row) {
            try {
                $payload = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
                $metadata = json_decode((string) $row['metadata'], true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new CorruptStoredEvent('Stored event JSON is invalid.', 0, $exception);
            }

            $events[] = new RecordedEvent(
                new EventEnvelope(
                    EventId::fromString((string) $row['event_id']),
                    $streamId,
                    EventType::fromString((string) $row['event_type']),
                    is_array($payload) ? $payload : [],
                    is_array($metadata) ? $metadata : [],
                    (string) $row['occurred_at'],
                ),
                StreamVersion::fromInt((int) $row['stream_version']),
                GlobalSequence::fromInt((int) $row['id']),
                (string) $row['recorded_at'],
            );
        }

        return new EventStream($events);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findIdempotency(string $key): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT stream_key, command_fingerprint, first_version, last_version, event_ids
               FROM event_store_idempotency
              WHERE idempotency_key = :idempotency_key',
        );
        $statement->execute(['idempotency_key' => $key]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function replayResult(StreamId $streamId, array $row): AppendResult
    {
        try {
            $ids = json_decode((string) $row['event_ids'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new CorruptStoredEvent('Stored idempotency result is invalid.', 0, $exception);
        }

        if (! is_array($ids)) {
            throw new CorruptStoredEvent('Stored idempotency result must be a list.');
        }

        return new AppendResult(
            $streamId,
            StreamVersion::fromInt((int) $row['first_version']),
            StreamVersion::fromInt((int) $row['last_version']),
            array_map(static fn (mixed $id): EventId => EventId::fromString((string) $id), $ids),
            true,
        );
    }

    private function atomically(callable $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            $savepoint = 'event_store_'.bin2hex(random_bytes(8));
            $this->pdo->exec('SAVEPOINT '.$savepoint);

            try {
                $result = $operation();
                $this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);

                return $result;
            } catch (Throwable $exception) {
                $this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);
                $this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);

                throw $exception;
            }
        }

        $this->pdo->beginTransaction();

        try {
            $result = $operation();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private static function encodeJson(mixed $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            throw new CorruptStoredEvent('Event payload cannot be encoded.', 0, $exception);
        }
    }

    private function mapPdoException(PDOException $exception): EventStoreException
    {
        $sqlState = (string) $exception->getCode();
        $message = $exception->getMessage();

        if ($sqlState === '40001' || $sqlState === '40P01') {
            return new ConcurrencyConflict('The event store operation must be retried.', 0, $exception);
        }

        if ($sqlState === '23505') {
            if (str_contains($message, 'idempotency')) {
                return new IdempotencyConflict('The idempotency key is already registered.', 0, $exception);
            }

            return new ConcurrencyConflict('An event with the same id or version already exists.', 0, $exception);
        }

        return new EventStoreUnavailable('The event store persistence operation failed.', 0, $exception);
    }
}
