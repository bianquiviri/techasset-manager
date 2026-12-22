<?php

declare(strict_types=1);

use App\Engine\EventStore\Domain\Exception\InvalidEventEnvelope;
use App\Engine\EventStore\Domain\Exception\InvalidStreamId;
use App\Engine\EventStore\Domain\Model\AppendEvents;
use App\Engine\EventStore\Domain\Model\EventEnvelope;
use App\Engine\EventStore\Domain\Model\EventId;
use App\Engine\EventStore\Domain\Model\EventType;
use App\Engine\EventStore\Domain\Model\ExpectedVersion;
use App\Engine\EventStore\Domain\Model\IdempotencyKey;
use App\Engine\EventStore\Domain\Model\StreamId;
use App\Engine\EventStore\Domain\Model\StreamVersion;

it('builds stable stream identifiers', function (): void {
    $stream = StreamId::fromParts('equipment', 'asset-42');

    expect($stream->toString())->toBe('equipment:asset-42')
        ->and(StreamId::fromString('equipment:asset-42')->equals($stream))->toBeTrue();

    expect(fn () => StreamId::fromParts('Invalid', 'asset-42'))->toThrow(InvalidStreamId::class);
});

it('matches expected stream versions', function (): void {
    expect(ExpectedVersion::any()->matches(StreamVersion::fromInt(7)))->toBeTrue()
        ->and(ExpectedVersion::noStream()->matches(StreamVersion::zero()))->toBeTrue()
        ->and(ExpectedVersion::noStream()->matches(StreamVersion::fromInt(1)))->toBeFalse()
        ->and(ExpectedVersion::exact(StreamVersion::fromInt(3))->matches(StreamVersion::fromInt(3)))->toBeTrue()
        ->and(ExpectedVersion::exact(StreamVersion::fromInt(3))->label())->toBe('exact:3');
});

it('produces a stable command fingerprint regardless of payload key order', function (): void {
    $stream = StreamId::fromParts('fixture', 'fingerprint-1');
    $event = static fn (array $payload): EventEnvelope => new EventEnvelope(
        EventId::fromString('fingerprint-event'),
        $stream,
        EventType::fromString('fixture.recorded'),
        $payload,
        ['source' => 'fixture'],
        '2026-01-01T00:00:00Z',
    );

    $first = new AppendEvents(
        $stream,
        ExpectedVersion::noStream(),
        IdempotencyKey::fromString('fingerprint-key'),
        [$event(['a' => 1, 'b' => 2])],
    );
    $second = new AppendEvents(
        $stream,
        ExpectedVersion::noStream(),
        IdempotencyKey::fromString('fingerprint-key'),
        [$event(['b' => 2, 'a' => 1])],
    );

    expect($first->fingerprint())->toBe($second->fingerprint());
});

it('rejects duplicate event ids inside one append command', function (): void {
    $stream = StreamId::fromParts('fixture', 'duplicate-1');
    $event = new EventEnvelope(
        EventId::fromString('same-event-id'),
        $stream,
        EventType::fromString('fixture.recorded'),
        [],
        [],
        '2026-01-01T00:00:00Z',
    );

    expect(fn () => new AppendEvents(
        $stream,
        ExpectedVersion::noStream(),
        IdempotencyKey::fromString('duplicate-key'),
        [$event, $event],
    ))->toThrow(InvalidEventEnvelope::class);
});
