<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Services\MlClient;
use App\Services\MlResult;

/** In-memory stand-in for the Flask ML service. */
final class FakeMlClient implements MlClient
{
    public bool $up = true;
    public ?MlResult $nextPrediction = null;
    /** @var list<array<string, float|int>> */
    public array $predictCalls = [];

    public function health(): MlResult
    {
        return $this->up
            ? new MlResult(200, ['status' => 'ok', 'model' => 'Random Forest', 'model_version' => '2.0', 'features' => 3,
                'classes' => ['Benign', 'Exfiltration', 'Initial access', 'Lateral movement', 'Reconnaissance']])
            : new MlResult(502, ['error' => 'Model service unreachable']);
    }

    public function predict(array $features): MlResult
    {
        $this->predictCalls[] = $features;
        if (!$this->up) {
            return new MlResult(502, ['error' => 'Model service unreachable']);
        }

        return $this->nextPrediction ?? new MlResult(200, [
            'prediction' => 'Reconnaissance',
            'confidence' => 0.9,
            'probabilities' => ['Benign' => 0.02, 'Exfiltration' => 0.03, 'Initial access' => 0.03,
                'Lateral movement' => 0.02, 'Reconnaissance' => 0.9],
            'model_version' => '2.0',
        ]);
    }
}
