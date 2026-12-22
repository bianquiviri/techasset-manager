<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;
use JsonException;

final readonly class AppendEvents
{
    /** @var list<EventEnvelope> */
    public array $events;

    /**
     * @param  array<array-key, EventEnvelope>  $events
     */
    public function __construct(
        public StreamId $streamId,
        public ExpectedVersion $expectedVersion,
        public IdempotencyKey $idempotencyKey,
        array $events,
    ) {
        if ($events === []) {
            throw new InvalidEventEnvelope('An append command must contain at least one event.');
        }

        $ordered = [];
        $seenIds = [];

        foreach ($events as $event) {
            if (! $event instanceof EventEnvelope) {
                throw new InvalidEventEnvelope('Append command accepts only event envelopes.');
            }

            if (! $event->streamId->equals($streamId)) {
                throw new InvalidEventEnvelope('All events must belong to the command stream.');
            }

            $eventId = $event->eventId->toString();

            if (isset($seenIds[$eventId])) {
                throw new InvalidEventEnvelope('Event ids must be unique within an append command.');
            }

            $seenIds[$eventId] = true;
            $ordered[] = $event;
        }

        $this->events = $ordered;
    }

    public function fingerprint(): string
    {
        $data = [
            'stream_id' => $this->streamId->toString(),
            'expected_version' => $this->expectedVersion->label(),
            'idempotency_key' => $this->idempotencyKey->toString(),
            'events' => array_map(static fn (EventEnvelope $event): array => $event->toArray(), $this->events),
        ];

        try {
            $encoded = json_encode(
                self::canonicalize($data),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );
        } catch (JsonException) {
            throw new InvalidEventEnvelope('Append command is not fingerprintable.');
        }

        return hash('sha256', $encoded);
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $result = [];

        foreach ($value as $key => $item) {
            $result[$key] = self::canonicalize($item);
        }

        if (! array_is_list($result)) {
            ksort($result);
        }

        return $result;
    }
}
