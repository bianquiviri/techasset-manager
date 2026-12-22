<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Model;

final readonly class ExpectedVersion
{
    private const ANY = 'any';

    private const NO_STREAM = 'no_stream';

    private const EXACT = 'exact';

    private function __construct(
        private string $kind,
        private ?StreamVersion $version,
    ) {}

    public static function any(): self
    {
        return new self(self::ANY, null);
    }

    public static function noStream(): self
    {
        return new self(self::NO_STREAM, StreamVersion::zero());
    }

    public static function exact(StreamVersion $version): self
    {
        return new self(self::EXACT, $version);
    }

    public function matches(StreamVersion $current): bool
    {
        return match ($this->kind) {
            self::ANY => true,
            self::NO_STREAM, self::EXACT => $this->version->equals($current),
        };
    }

    public function label(): string
    {
        return $this->kind === self::EXACT
            ? self::EXACT.':'.$this->version->value
            : $this->kind;
    }
}
