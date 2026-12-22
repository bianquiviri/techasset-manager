<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonException;

final readonly class EventEnvelope
{
    public string $occurredAt;

    public function __construct(
        public EventId $eventId,
        public StreamId $streamId,
        public EventType $eventType,
        public array $payload,
        public array $metadata,
        string $occurredAt,
    ) {
        self::assertJsonEncodable($payload, 'payload');
        self::assertJsonEncodable($metadata, 'metadata');

        $this->occurredAt = self::normalizeDate($occurredAt);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId->toString(),
            'stream_id' => $this->streamId->toString(),
            'event_type' => $this->eventType->toString(),
            'payload' => $this->payload,
            'metadata' => $this->metadata,
            'occurred_at' => $this->occurredAt,
        ];
    }

    private static function assertJsonEncodable(mixed $value, string $field): void
    {
        try {
            json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException) {
            throw new InvalidEventEnvelope(sprintf('Event %s must be JSON encodable.', $field));
        }
    }

    private static function normalizeDate(string $value): string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}(?::?\d{2})?)?$/', $value)) {
            throw new InvalidEventEnvelope('occurred_at must be an RFC 3339 timestamp.');
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (\Exception) {
            throw new InvalidEventEnvelope('occurred_at must be a valid RFC 3339 timestamp.');
        }

        return $date->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::RFC3339_EXTENDED);
    }
}
