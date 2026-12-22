<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

final readonly class AppendResult
{
    /**
     * @param  list<EventId>  $eventIds
     */
    public function __construct(
        public StreamId $streamId,
        public StreamVersion $firstVersion,
        public StreamVersion $lastVersion,
        public array $eventIds,
        public bool $replayed,
    ) {}

    public function wasReplayed(): bool
    {
        return $this->replayed;
    }
}
