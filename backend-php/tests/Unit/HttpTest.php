<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Http\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class HttpTest extends TestCase
{
    public function testApiPrefixAndTrailingSlashAreNormalised(): void
    {
        self::assertSame('/flows', Request::normalisePath('/api/flows/'));
        self::assertSame('/', Request::normalisePath('/api'));
        self::assertSame('/apikeys', Request::normalisePath('/apikeys'));
    }

    public function testBearerTokenParsing(): void
    {
        self::assertSame('abc123', (new Request('GET', '/', [], ['authorization' => 'Bearer abc123']))->bearerToken());
        self::assertNull((new Request('GET', '/', [], ['authorization' => 'Basic abc123']))->bearerToken());
        self::assertNull((new Request('GET', '/'))->bearerToken());
    }

    public function testJsonBodyErrors(): void
    {
        $cases = ['{bad' => 400, '[1,2]' => 400, str_repeat('x', 70) => 413];
        foreach ($cases as $body => $status) {
            try {
                (new Request('POST', '/', [], [], (string) $body))->json(64);
                self::fail("Expected $status");
            } catch (HttpException $e) {
                self::assertSame($status, $e->status);
            }
        }
    }

    public function testRouterMatchesParamsAndReports404And405(): void
    {
        $router = new Router();
        $router->add('GET', '/flows/{id}', fn (Request $r): Response => Response::json(['id' => $r->routeParam('id')]));

        self::assertSame(['id' => '42'], $router->dispatch(new Request('GET', '/flows/42'))->data());
        self::assertSame(404, $router->dispatch(new Request('GET', '/flows/abc'))->status);
        self::assertSame(404, $router->dispatch(new Request('GET', '/flows/0'))->status);
        $notAllowed = $router->dispatch(new Request('DELETE', '/flows/42'));
        self::assertSame(405, $notAllowed->status);
        self::assertSame('GET', $notAllowed->headers['Allow']);
    }
}
