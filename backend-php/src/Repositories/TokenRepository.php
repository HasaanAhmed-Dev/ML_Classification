<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TokenRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function store(int $userId, string $tokenHash, string $expiresAt, string $createdAt): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $tokenHash, $expiresAt, $createdAt]);
    }

    /** @return int|null user id of a token that has not expired at $now */
    public function findValidUserId(string $tokenHash, string $now): ?int
    {
        $stmt = $this->pdo->prepare('SELECT user_id FROM tokens WHERE token_hash = ? AND expires_at > ?');
        $stmt->execute([$tokenHash, $now]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function delete(string $tokenHash): void
    {
        $this->pdo->prepare('DELETE FROM tokens WHERE token_hash = ?')->execute([$tokenHash]);
    }

    public function deleteExpired(string $now): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM tokens WHERE expires_at <= ?');
        $stmt->execute([$now]);

        return $stmt->rowCount();
    }
}
