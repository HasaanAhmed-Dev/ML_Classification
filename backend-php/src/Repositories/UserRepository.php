<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Clock;
use PDO;
use PDOException;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo, private readonly Clock $clock)
    {
    }

    /** @return int|null new user id, or null if the email is already registered */
    public function create(string $email, string $passwordHash, ?string $name): ?int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (email, name, password_hash, created_at) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$email, $name, $passwordHash, $this->clock->now()->format(DATE_ATOM)]);
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'UNIQUE')) {
                return null;
            }
            throw $e;
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array{id: int, email: string, name: ?string, password_hash: string, created_at: string}|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, name, password_hash, created_at FROM users WHERE email = ?');
        $stmt->execute([$email]);
        /** @var array{id: int, email: string, name: ?string, password_hash: string, created_at: string}|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array{id: int, email: string, name: ?string, created_at: string}|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, name, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        /** @var array{id: int, email: string, name: ?string, created_at: string}|false $row */
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}
