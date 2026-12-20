<?php

declare(strict_types=1);

namespace App\Database;

use App\Repositories\FlowRepository;
use InvalidArgumentException;
use RuntimeException;

/** Idempotent catalog seed: inserts or updates one flow per class label. */
final class Seeder
{
    public function __construct(private readonly FlowRepository $flows)
    {
    }

    /** @return int number of flows in the seed file */
    public function seedFromFile(string $path): int
    {
        $raw = is_file($path) ? file_get_contents($path) : false;
        if ($raw === false) {
            throw new RuntimeException("Seed file not found: $path");
        }
        $items = json_decode($raw, true);
        if (!is_array($items) || !array_is_list($items)) {
            throw new InvalidArgumentException('Seed file must contain a JSON list');
        }
        foreach ($items as $item) {
            if (!is_array($item) || !is_string($item['label'] ?? null) || !is_array($item['values'] ?? null)
                || !is_string($item['prediction'] ?? null) || !is_numeric($item['confidence'] ?? null)
                || !is_array($item['probabilities'] ?? null)) {
                throw new InvalidArgumentException('Invalid flow entry in seed file');
            }
            /** @var array<string, float|int> $values */
            $values = $item['values'];
            /** @var array<string, float|int> $probabilities */
            $probabilities = $item['probabilities'];
            $this->flows->upsert($item['label'], $values, $item['prediction'], (float) $item['confidence'], $probabilities);
        }

        return count($items);
    }
}
