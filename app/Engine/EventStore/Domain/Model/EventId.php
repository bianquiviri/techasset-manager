<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;

final readonly class EventId
{
    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value)) {
            throw new InvalidEventEnvelope('Invalid event id.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
