<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Response;
use App\Services\MlClient;
use PDO;
use Throwable;

final class HealthController
{
    public function __construct(private readonly PDO $pdo, private readonly MlClient $ml)
    {
    }

    /** 200 when the database and the ML service are both usable, otherwise 503 "degraded". */
    public function health(): Response
    {
        try {
            $dbOk = $this->pdo->query('SELECT 1') !== false;
        } catch (Throwable) {
            $dbOk = false;
        }
        $model = $this->ml->health();
        $mlOk = $model->ok() && ($model->body['status'] ?? null) === 'ok';
        $ok = $dbOk && $mlOk;

        return Response::json([
            'status' => $ok ? 'ok' : 'degraded',
            'service' => 'php-api',
            'php_version' => PHP_VERSION,
            'database' => $dbOk ? 'ok' : 'unavailable',
            'ml_service' => $mlOk ? 'ok' : 'unavailable',
            'model' => $mlOk ? array_intersect_key($model->body, array_flip(['model', 'model_version', 'features', 'classes'])) : null,
        ], $ok ? 200 : 503);
    }
}
