<?php

declare(strict_types=1);

namespace App;

/** Outcome-only log lines (never feature values, passwords or tokens). Goes to the PHP error log / container stderr. */
class Logger
{
    public function info(string $message): void
    {
        error_log($message);
    }
}
