<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Logger;

final class MemoryLogger extends Logger
{
    /** @var list<string> */
    public array $lines = [];

    public function info(string $message): void
    {
        $this->lines[] = $message;
    }
}
