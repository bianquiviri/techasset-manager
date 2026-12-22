<?php

declare(strict_types=1);

namespace App\Engine\EventStore\Domain\Exception;

final class ExpectedVersionMismatch extends ConcurrencyConflict {}
