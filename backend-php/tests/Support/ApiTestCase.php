<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\App;
use App\Config;
use App\Database\Connection;
use App\Database\Seeder;
use App\Http\Request;
use App\Http\Response;
use App\Repositories\FlowRepository;
use PHPUnit\Framework\TestCase;

/** Boots the whole application on an in-memory SQLite database with a fake ML service. */
abstract class ApiTestCase extends TestCase
{
    protected App $app;
    protected FakeMlClient $ml;
    protected FixedClock $clock;
    protected MemoryLogger $logger;

    protected function setUp(): void
    {
        $this->ml = new FakeMlClient();
        $this->clock = new FixedClock();
        $this->logger = new MemoryLogger();
        $pdo = Connection::open(':memory:');
        (new Seeder(new FlowRepository($pdo, $this->clock)))->seedFromFile(dirname(__DIR__, 2) . '/database/seed_flows.json');
        $config = new Config(corsOrigin: 'http://localhost:4200', tokenTtlHours: 12, appEnv: 'testing', maxBodyBytes: 65536);
        $this->app = new App($config, $pdo, $this->ml, $this->clock, $this->logger);
    }

    /**
     * @param array<mixed>|string|null $body
     * @param array<string, mixed>     $query
     */
    protected function call(string $method, string $path, array|string|null $body = null, ?string $token = null, array $query = []): Response
    {
        $headers = ['content-type' => 'application/json'];
        if ($token !== null) {
            $headers['authorization'] = 'Bearer ' . $token;
        }
        $raw = is_array($body) ? (string) json_encode($body, JSON_PRESERVE_ZERO_FRACTION) : (string) $body;

        return $this->app->handle(new Request($method, Request::normalisePath($path), $query, $headers, $raw));
    }

    protected function registerAndLogin(string $email = 'analyst@example.com', string $password = 'correct-horse-1'): string
    {
        $this->call('POST', '/register', ['email' => $email, 'password' => $password, 'name' => 'Analyst']);
        $token = $this->call('POST', '/login', ['email' => $email, 'password' => $password])->data()['token'] ?? null;
        self::assertIsString($token);

        return $token;
    }
}
