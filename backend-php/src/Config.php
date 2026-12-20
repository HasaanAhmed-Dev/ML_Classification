<?php

declare(strict_types=1);

namespace App;

/**
 * Runtime configuration, read once from environment variables (see .env.example at the repository root).
 */
final class Config
{
    public function __construct(
        public readonly string $mlServiceUrl = 'http://127.0.0.1:5000',
        public readonly string $corsOrigin = 'http://localhost:4200',
        public readonly string $dbPath = ':memory:',
        public readonly int $tokenTtlHours = 12,
        public readonly string $appEnv = 'production',
        public readonly string $seedFlowsPath = '',
        public readonly int $maxBodyBytes = 65536,
        public readonly int $mlTimeoutSeconds = 10,
    ) {
    }

    public static function fromEnvironment(): self
    {
        $root = dirname(__DIR__);

        return new self(
            mlServiceUrl: self::env('ML_SERVICE_URL', 'http://127.0.0.1:5000'),
            corsOrigin: self::env('CORS_ORIGIN', 'http://localhost:4200'),
            dbPath: self::env('DB_PATH', $root . '/var/app.db'),
            tokenTtlHours: max(1, (int) self::env('TOKEN_TTL_HOURS', '12')),
            appEnv: self::env('APP_ENV', 'production'),
            seedFlowsPath: self::env('SEED_FLOWS_PATH', $root . '/database/seed_flows.json'),
        );
    }

    public function isDevelopment(): bool
    {
        return $this->appEnv === 'development';
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        return ($value === false || $value === '') ? $default : $value;
    }
}
