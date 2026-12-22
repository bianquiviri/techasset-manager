<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, RecordedEvent>
 */
final readonly class EventStream implements Countable, IteratorAggregate
{
    /** @var list<RecordedEvent> */
    public array $events;

    /**
     * @param  array<array-key, RecordedEvent>  $events
     */
    public function __construct(array $events)
    {
        $ordered = [];

        foreach ($events as $event) {
            if (! $event instanceof RecordedEvent) {
                throw new InvalidEventEnvelope('Event stream accepts only recorded events.');
            }

            $ordered[] = $event;
        }

        $this->events = $ordered;
    }

    /**
     * @return list<RecordedEvent>
     */
    public function all(): array
    {
        return $this->events;
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }

    public function count(): int
    {
        return count($this->events);
    }

    /**
     * @return Traversable<int, RecordedEvent>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->events);
    }
}
