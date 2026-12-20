<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Clock;
use PDO;

final class ResultRepository
{
    public function __construct(private readonly PDO $pdo, private readonly Clock $clock)
    {
    }

    /**
     * @param array<string, float|int> $features
     * @param array<string, float|int> $probabilities
     */
    public function create(int $userId, ?int $flowId, array $features, string $prediction, float $confidence,
        array $probabilities, ?string $modelVersion): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO results (user_id, flow_id, features, prediction, confidence, probabilities, model_version, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId, $flowId,
            json_encode($features, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            $prediction, $confidence,
            json_encode($probabilities, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            $modelVersion, $this->clock->now()->format(DATE_ATOM),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * The user's saved predictions, newest first (summary rows).
     *
     * @return array{items: list<array{id: int, flow_id: ?int, prediction: string, confidence: float, created_at: string}>, total: int}
     */
    public function listForUser(int $userId, int $page, int $perPage): array
    {
        $count = $this->pdo->prepare('SELECT COUNT(*) FROM results WHERE user_id = ?');
        $count->execute([$userId]);
        $stmt = $this->pdo->prepare(
            'SELECT id, flow_id, prediction, confidence, created_at FROM results WHERE user_id = :user
             ORDER BY id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('user', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            /** @var array{id: int|string, flow_id: int|string|null, prediction: string, confidence: float|string, created_at: string} $row */
            $items[] = ['id' => (int) $row['id'], 'flow_id' => $row['flow_id'] === null ? null : (int) $row['flow_id'],
                'prediction' => $row['prediction'], 'confidence' => (float) $row['confidence'], 'created_at' => $row['created_at']];
        }

        return ['items' => $items, 'total' => (int) $count->fetchColumn()];
    }

    /**
     * A result is only visible to its owner.
     *
     * @return array{id: int, flow_id: ?int, features: array<string, float|int>, prediction: string, confidence: float,
     *               probabilities: array<string, float|int>, model_version: ?string, created_at: string}|null
     */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, flow_id, features, prediction, confidence, probabilities, model_version, created_at
             FROM results WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$id, $userId]);
        /** @var array{id: int|string, flow_id: int|string|null, features: string, prediction: string, confidence: float|string, probabilities: string, model_version: ?string, created_at: string}|false $row */
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        /** @var array<string, float|int> $features */
        $features = json_decode($row['features'], true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, float|int> $probabilities */
        $probabilities = json_decode($row['probabilities'], true, 512, JSON_THROW_ON_ERROR);

        return ['id' => (int) $row['id'], 'flow_id' => $row['flow_id'] === null ? null : (int) $row['flow_id'],
            'features' => $features, 'prediction' => $row['prediction'], 'confidence' => (float) $row['confidence'],
            'probabilities' => $probabilities, 'model_version' => $row['model_version'], 'created_at' => $row['created_at']];
    }
}
