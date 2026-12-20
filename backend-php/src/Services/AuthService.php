<?php

declare(strict_types=1);

namespace App\Services;

use App\Clock;
use App\Http\HttpException;
use App\Http\Request;
use App\Repositories\TokenRepository;
use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TokenRepository $tokens,
        private readonly Clock $clock,
        private readonly int $tokenTtlHours,
    ) {
    }

    /** @return array{id: int, email: string, name: ?string} */
    public function register(string $email, string $password, ?string $name): array
    {
        $id = $this->users->create($email, password_hash($password, PASSWORD_DEFAULT), $name);
        if ($id === null) {
            throw new HttpException(409, 'Email is already registered');
        }

        return ['id' => $id, 'email' => $email, 'name' => $name];
    }

    /** @return array{token: string, token_type: string, expires_at: string} */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);
        // Same message for unknown email and wrong password, so accounts cannot be enumerated.
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            throw new HttpException(401, 'Invalid email or password');
        }
        $now = $this->clock->now();
        $this->tokens->deleteExpired($now->format(DATE_ATOM));
        $token = bin2hex(random_bytes(32));
        $expires = $now->modify(sprintf('+%d hours', $this->tokenTtlHours));
        $this->tokens->store($user['id'], self::hash($token), $expires->format(DATE_ATOM), $now->format(DATE_ATOM));

        return ['token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires->format(DATE_ATOM)];
    }

    /** @return array{id: int, email: string, name: ?string, created_at: string} the authenticated user, or 401 */
    public function requireUser(Request $request): array
    {
        $token = $request->bearerToken();
        $userId = $token === null ? null : $this->tokens->findValidUserId(self::hash($token), $this->clock->now()->format(DATE_ATOM));
        $user = $userId === null ? null : $this->users->findById($userId);
        if ($user === null) {
            throw new HttpException(401, 'Authentication required');
        }

        return $user;
    }

    public function logout(Request $request): void
    {
        $token = $request->bearerToken();
        if ($token !== null) {
            $this->tokens->delete(self::hash($token));
        }
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
