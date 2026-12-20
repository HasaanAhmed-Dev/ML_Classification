<?php

declare(strict_types=1);

namespace App\Services;

/** Client of the internal Flask ML service (GET /health, POST /predict). */
interface MlClient
{
    public function health(): MlResult;

    /** @param array<string, float|int> $features */
    public function predict(array $features): MlResult;
}
