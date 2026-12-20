<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Clock;
use PDO;

final class FlowRepository
{
    public function __construct(private readonly PDO $pdo, private readonly Clock $clock)
    {
    }

    /**
     * @param array<string, float|int> $features
     * @param array<string, float|int> $probabilities
     */
    public function upsert(string $label, array $features, string $prediction, float $confidence, array $probabilities): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO flows (label, features, prediction, confidence, probabilities, created_at)
             VALUES (:label, :features, :prediction, :confidence, :probabilities, :created_at)
             ON CONFLICT(label) DO UPDATE SET features = excluded.features, prediction = excluded.prediction,
                 confidence = excluded.confidence, probabilities = excluded.probabilities'
        );
        $stmt->execute([
            'label' => $label,
            'features' => json_encode($features, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            'prediction' => $prediction,
            'confidence' => $confidence,
            'probabilities' => json_encode($probabilities, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            'created_at' => $this->clock->now()->format(DATE_ATOM),
        ]);
    }

    /**
     * Catalog listing (summary rows, no feature values).
     *
     * @return array{items: list<array{id: int, label: string, prediction: string, confidence: float}>, total: int}
     */
    public function list(?string $class, int $page, int $perPage): array
    {
        $where = $class === null ? '' : 'WHERE label = :class COLLATE NOCASE';
        $count = $this->pdo->prepare("SELECT COUNT(*) FROM flows $where");
        $count->execute($class === null ? [] : ['class' => $class]);

        $stmt = $this->pdo->prepare(
            "SELECT id, label, prediction, confidence FROM flows $where ORDER BY id LIMIT :limit OFFSET :offset"
        );
        if ($class !== null) {
            $stmt->bindValue('class', $class);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            /** @var array{id: int|string, label: string, prediction: string, confidence: float|string} $row */
            $items[] = ['id' => (int) $row['id'], 'label' => $row['label'], 'prediction' => $row['prediction'],
                'confidence' => (float) $row['confidence']];
        }

        return ['items' => $items, 'total' => (int) $count->fetchColumn()];
    }

    /**
     * @return array{id: int, label: string, features: array<string, float|int>, prediction: string,
     *               confidence: float, probabilities: array<string, float|int>}|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, label, features, prediction, confidence, probabilities FROM flows WHERE id = ?');
        $stmt->execute([$id]);
        /** @var array{id: int|string, label: string, features: string, prediction: string, confidence: float|string, probabilities: string}|false $row */
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        /** @var array<string, float|int> $features */
        $features = json_decode($row['features'], true, 512, JSON_THROW_ON_ERROR);
        /** @var array<string, float|int> $probabilities */
        $probabilities = json_decode($row['probabilities'], true, 512, JSON_THROW_ON_ERROR);

        return ['id' => (int) $row['id'], 'label' => $row['label'], 'features' => $features,
            'prediction' => $row['prediction'], 'confidence' => (float) $row['confidence'], 'probabilities' => $probabilities];
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM flows')->fetchColumn();
    }
}
