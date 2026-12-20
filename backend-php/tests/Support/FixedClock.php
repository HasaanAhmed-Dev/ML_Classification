<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Clock;
use DateTimeImmutable;
use DateTimeZone;

final class FixedClock extends Clock
{
    private DateTimeImmutable $now;

    public function __construct(string $now = '2026-12-01T10:00:00')
    {
        $this->now = new DateTimeImmutable($now, new DateTimeZone('UTC'));
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    public function advance(string $modifier): void
    {
        $this->now = $this->now->modify($modifier);
    }
}
