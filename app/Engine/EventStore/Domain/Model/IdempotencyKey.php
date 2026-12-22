<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

use App\Engine\EventStore\Domain\Exception\InvalidIdempotencyKey;

final readonly class IdempotencyKey
{
    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,254}$/', $value)) {
            throw new InvalidIdempotencyKey('Invalid idempotency key.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
