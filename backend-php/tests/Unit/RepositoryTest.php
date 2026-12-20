<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Database\Connection;
use App\Database\Seeder;
use App\Repositories\FlowRepository;
use App\Repositories\ResultRepository;
use App\Repositories\UserRepository;
use App\Tests\Support\FixedClock;
use PDO;
use PHPUnit\Framework\TestCase;

final class RepositoryTest extends TestCase
{
    private PDO $pdo;
    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->pdo = Connection::open(':memory:');
        $this->clock = new FixedClock();
    }

    public function testSeedIsIdempotentAndLoadsFiveClasses(): void
    {
        $flows = new FlowRepository($this->pdo, $this->clock);
        $seeder = new Seeder($flows);
        $file = dirname(__DIR__, 2) . '/database/seed_flows.json';
        self::assertSame(5, $seeder->seedFromFile($file));
        $seeder->seedFromFile($file);
        self::assertSame(5, $flows->count());
        $labels = array_column($flows->list(null, 1, 20)['items'], 'label');
        sort($labels);
        self::assertSame(['Benign', 'Exfiltration', 'Initial access', 'Lateral movement', 'Reconnaissance'], $labels);
    }

    public function testFlowListFiltersAndPaginates(): void
    {
        $flows = new FlowRepository($this->pdo, $this->clock);
        foreach (['A', 'B', 'C'] as $label) {
            $flows->upsert($label, ['x' => 1.0], $label, 0.5, [$label => 0.5]);
        }
        self::assertSame(3, $flows->list(null, 1, 2)['total']);
        self::assertCount(2, $flows->list(null, 1, 2)['items']);
        self::assertCount(1, $flows->list(null, 2, 2)['items']);
        self::assertSame('B', $flows->list('b', 1, 20)['items'][0]['label']);
        self::assertSame(0, $flows->list('Z', 1, 20)['total']);
    }

    public function testFlowDetailDecodesFeaturesAndMissingIsNull(): void
    {
        $flows = new FlowRepository($this->pdo, $this->clock);
        $flows->upsert('Benign', ['Flow Duration' => 12.0, 'Protocol' => 6], 'Benign', 0.99, ['Benign' => 0.99]);
        $flow = $flows->find(1);
        self::assertNotNull($flow);
        self::assertSame(['Flow Duration' => 12.0, 'Protocol' => 6], $flow['features']);
        self::assertNull($flows->find(99));
    }

    public function testResultsAreVisibleOnlyToTheirOwner(): void
    {
        $users = new UserRepository($this->pdo, $this->clock);
        $alice = (int) $users->create('alice@x.io', 'h', null);
        $bob = (int) $users->create('bob@x.io', 'h', null);
        $results = new ResultRepository($this->pdo, $this->clock);
        $id = $results->create($alice, null, ['x' => 1], 'Benign', 0.8, ['Benign' => 0.8], '2.0');

        self::assertSame('Benign', $results->findForUser($id, $alice)['prediction'] ?? null);
        self::assertNull($results->findForUser($id, $bob));
        self::assertSame(1, $results->listForUser($alice, 1, 20)['total']);
        self::assertSame(0, $results->listForUser($bob, 1, 20)['total']);
    }
}
