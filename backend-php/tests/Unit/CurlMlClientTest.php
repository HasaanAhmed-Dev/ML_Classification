<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\CurlMlClient;
use PHPUnit\Framework\TestCase;

/** Real HTTP calls against a throw-away `php -S` server that imitates the Flask ML service. */
final class CurlMlClientTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $baseUrl = '';

    public static function setUpBeforeClass(): void
    {
        $port = random_int(20000, 40000);
        $router = dirname(__DIR__) . '/Support/fake_ml_server.php';
        $cmd = [PHP_BINARY, '-S', "127.0.0.1:$port", $router];
        $process = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        self::$server = $process === false ? null : $process;
        self::$baseUrl = "http://127.0.0.1:$port";
        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen('127.0.0.1', $port);
            if ($socket !== false) {
                fclose($socket);

                return;
            }
            usleep(100_000);
        }
        self::fail('fake ML server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function testHealthAndPredictRoundTrip(): void
    {
        $client = new CurlMlClient(self::$baseUrl . '/');
        self::assertSame(['status' => 'ok', 'model' => 'fake'], $client->health()->body);
        $result = $client->predict(['x' => 1.0, 'y' => 2]);
        self::assertTrue($result->ok());
        self::assertSame('Benign', $result->body['prediction']);
        self::assertSame(2, $result->body['received']);
    }

    public function testMlValidationErrorIsPassedThrough(): void
    {
        $result = (new CurlMlClient(self::$baseUrl))->predict(['y' => 2]);
        self::assertSame(400, $result->status);
        self::assertSame(['x'], $result->body['missing']);
    }

    public function testNonJsonResponseBecomes502(): void
    {
        self::assertSame(502, (new CurlMlClient(self::$baseUrl . '/broken'))->health()->status);
    }

    public function testUnreachableServiceBecomes502(): void
    {
        $result = (new CurlMlClient('http://127.0.0.1:1', 2))->predict(['x' => 1]);
        self::assertSame(502, $result->status);
        self::assertSame('Model service unreachable', $result->body['error']);
    }
}
