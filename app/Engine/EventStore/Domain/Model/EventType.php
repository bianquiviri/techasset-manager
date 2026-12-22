<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;

final readonly class EventType
{
    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        if (! preg_match('/^[a-z][a-z0-9_.-]{0,127}$/', $value)) {
            throw new InvalidEventEnvelope('Invalid event type.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
