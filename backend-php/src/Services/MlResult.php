<?php

declare(strict_types=1);

namespace App\Services;

/** Status code + decoded JSON body returned by the ML service (status 502 = unreachable / invalid). */
final class MlResult
{
    /** @param array<string, mixed> $body */
    public function __construct(public readonly int $status, public readonly array $body)
    {
    }

    public function ok(): bool
    {
        return $this->status === 200;
    }
}
