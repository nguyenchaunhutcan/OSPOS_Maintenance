<?php

namespace Tests\Models;

use App\Database\Seeds\TestDatabaseBootstrapSeeder;
use App\Models\Inventory;
use App\Models\Item_quantity;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ConcurrentDbRaceTrait;
use Tests\Support\ItemFixtureTrait;

class InventoryTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use ConcurrentDbRaceTrait;
    use ItemFixtureTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $refresh = false;
    protected $namespace = null;

    private static bool $doneBootstrap = false;

    protected function setUp(): void
    {
        if (!self::$doneBootstrap) {
            TestDatabaseBootstrapSeeder::reset();
            self::$doneBootstrap = true;
        }
        parent::setUp();
    }

    public static function adjustmentRaces(): array
    {
        return [
            'existing row, additions' => [5.0, 2.0, 3.0, 10.0],
            'existing row, mixed signs' => [5.0, 2.0, -3.0, 4.0],
            'new quantity row' => [null, 2.0, 3.0, 5.0],
        ];
    }

    #[DataProvider('adjustmentRaces')]
    public function testAdjustQuantity_AppliesBothConcurrentChangesWithMatchingHistory(?float $initial, float $first, float $second, float $expected): void
    {
        $itemId = $this->createTestItem();
        if ($initial !== null) {
            $this->assertTrue(model(Item_quantity::class)->save_value([
                'item_id' => $itemId, 'location_id' => 1, 'quantity' => $initial,
            ], $itemId, 1));
            $this->assertNotFalse(model(Inventory::class)->insert([
                'trans_items' => $itemId, 'trans_location' => 1, 'trans_user' => 1,
                'trans_inventory' => $initial, 'trans_comment' => 'CR010 initial',
            ]));
        }
        [$firstResult, $secondResult] = $this->raceTwoProcesses('inventoryAdjustment',
            [$itemId, 1, 1, $first, 'CR010 concurrent first'],
            [$itemId, 1, 1, $second, 'CR010 concurrent second']);
        $this->assertTrue($firstResult);
        $this->assertTrue($secondResult);
        $this->assertEqualsWithDelta($expected, $this->getItemQuantity($itemId, 1), 0.0001);
        $db = Database::connect();
        $history = $db->table('inventory')->where('trans_items', $itemId)->get()->getResultArray();
        $this->assertCount($initial === null ? 2 : 3, $history);
        $this->assertEqualsWithDelta($expected, array_sum(array_column($history, 'trans_inventory')), 0.0001);
        $this->assertSame(1, count(array_filter($history, static fn (array $row): bool => $row['trans_comment'] === 'CR010 concurrent first')));
        $this->assertSame(1, count(array_filter($history, static fn (array $row): bool => $row['trans_comment'] === 'CR010 concurrent second')));
    }

    public function testAdjustQuantity_RollsBackWhenDatabaseThrows(): void
    {
        $itemId = $this->createTestItem();
        $this->assertTrue(model(Item_quantity::class)->save_value([
            'item_id' => $itemId, 'location_id' => 1, 'quantity' => 5,
        ], $itemId, 1));
        $db = Database::connect();
        $db->query('CREATE TRIGGER cr010_throw_quantity BEFORE UPDATE ON ' . $db->prefixTable('item_quantities')
            . " FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'simulated quantity exception'");
        $db->transException(true);
        try {
            $this->assertFalse(model(Inventory::class)->adjustQuantity($itemId, 1, 1, 2, 'CR010 exception'));
        } finally {
            $db->query('DROP TRIGGER IF EXISTS cr010_throw_quantity');
            $db->transException(false);
            $db->resetTransStatus();
        }
        $this->assertSame(5.0, $this->getItemQuantity($itemId, 1));
        $this->assertSame(0, $db->table('inventory')->where('trans_items', $itemId)->countAllResults());
    }
}
