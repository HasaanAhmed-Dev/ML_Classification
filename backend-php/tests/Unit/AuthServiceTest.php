<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Http\HttpException;
use App\Http\Request;
use App\Repositories\TokenRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Tests\Support\FixedClock;
use PDO;
use PHPUnit\Framework\TestCase;

final class AuthServiceTest extends TestCase
{
    private PDO $pdo;
    private FixedClock $clock;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->pdo = Connection::open(':memory:');
        $this->clock = new FixedClock();
        $this->auth = new AuthService(new UserRepository($this->pdo, $this->clock), new TokenRepository($this->pdo), $this->clock, 12);
    }

    private function scalar(string $sql): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchColumn();
    }

    private function bearer(string $token): Request
    {
        return new Request('GET', '/me', [], ['authorization' => "Bearer $token"]);
    }

    public function testPasswordIsStoredHashed(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        $hash = $this->scalar('SELECT password_hash FROM users');
        self::assertIsString($hash);
        self::assertNotSame('secret-pass', $hash);
        self::assertTrue(password_verify('secret-pass', $hash));
    }

    public function testDuplicateEmailIs409EvenWithDifferentCase(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        try {
            $this->auth->register('A@B.IO', 'secret-pass', null);
            self::fail('Expected 409');
        } catch (HttpException $e) {
            self::assertSame(409, $e->status);
        }
    }

    public function testLoginIssuesTokenStoredOnlyAsHash(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        $login = $this->auth->login('a@b.io', 'secret-pass');
        self::assertSame(64, strlen($login['token']));
        self::assertSame('2026-12-01T22:00:00+00:00', $login['expires_at']);
        $stored = $this->scalar('SELECT token_hash FROM tokens');
        self::assertSame(hash('sha256', $login['token']), $stored);
        self::assertSame('a@b.io', $this->auth->requireUser($this->bearer($login['token']))['email']);
    }

    public function testWrongPasswordAndUnknownUserGiveSame401(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        foreach ([['a@b.io', 'wrong-pass'], ['nobody@b.io', 'secret-pass']] as [$email, $password]) {
            try {
                $this->auth->login($email, $password);
                self::fail('Expected 401');
            } catch (HttpException $e) {
                self::assertSame([401, 'Invalid email or password'], [$e->status, $e->getMessage()]);
            }
        }
    }

    public function testExpiredTokenIsRejected(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        $token = $this->auth->login('a@b.io', 'secret-pass')['token'];
        $this->clock->advance('+13 hours');
        $this->expectException(HttpException::class);
        $this->auth->requireUser($this->bearer($token));
    }

    public function testLogoutRevokesToken(): void
    {
        $this->auth->register('a@b.io', 'secret-pass', null);
        $token = $this->auth->login('a@b.io', 'secret-pass')['token'];
        $this->auth->logout($this->bearer($token));
        $this->expectException(HttpException::class);
        $this->auth->requireUser($this->bearer($token));
    }
}
