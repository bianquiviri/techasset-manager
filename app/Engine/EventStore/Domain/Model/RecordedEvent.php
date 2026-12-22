<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

final readonly class RecordedEvent
{
    public function __construct(
        public EventEnvelope $event,
        public StreamVersion $streamVersion,
        public GlobalSequence $globalSequence,
        public string $recordedAt,
    ) {}

    public function eventId(): EventId
    {
        return $this->event->eventId;
    }
}
