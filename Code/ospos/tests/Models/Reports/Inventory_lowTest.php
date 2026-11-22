<?php

namespace Tests\Models\Reports;

use App\Models\Reports\Inventory_low;
use App\Database\Seeds\TestDatabaseBootstrapSeeder;
use App\Models\Item;
use App\Models\Item_quantity;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use Config\OSPOS;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FailedQueryConnectionTrait;
use Tests\Support\ItemFixtureTrait;

/**
 * Regression test for Issue #3634: Inventory_low::getData() must degrade to an
 * empty result (not throw "Call to member function ... on false") when the
 * query fails.
 */
class Inventory_lowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FailedQueryConnectionTrait;
    use ItemFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = false;
    protected $namespace   = null;

    private static bool $doneBootstrap = false;

    protected function setUp(): void
    {
        if (!self::$doneBootstrap) {
            TestDatabaseBootstrapSeeder::reset();
            self::$doneBootstrap = true;
        }
        parent::setUp();
        config(OSPOS::class)->update_settings();
    }

    public static function replenishmentCases(): array
    {
        return [
            'below threshold' => ['3', '10', '7'],
            'negative stock' => ['-2', '10', '12'],
            'equal threshold' => ['10', '10', '0'],
            'zero threshold' => ['0', '0', '0'],
            'decimal quantities' => ['3.25', '10.50', '7.25'],
            'above threshold' => ['11', '10', null],
        ];
    }

    #[DataProvider('replenishmentCases')]
    public function testGetData_CalculatesReplenishmentForLowStock(string $quantity, string $reorderLevel, ?string $expected): void
    {
        $itemId = $this->createTestItem();
        $item = model(Item::class);
        $this->assertTrue($item->update($itemId, ['reorder_level' => $reorderLevel]));
        $itemInfo = $item->get_info($itemId);
        $this->assertTrue(model(Item_quantity::class)->save_value([
            'item_id' => $itemId, 'location_id' => 1, 'quantity' => $quantity,
        ], $itemId, 1));

        $rows = array_values(array_filter(model(Inventory_low::class)->getData([]),
            static fn (array $row): bool => $row['item_number'] === $itemInfo->item_number));
        if ($expected === null) {
            $this->assertSame([], $rows);
            return;
        }
        $this->assertCount(1, $rows);
        $this->assertSame(0, bccomp($expected, $rows[0]['replenishment_quantity'], 3));
        $this->assertSame(0, bccomp($quantity, $rows[0]['quantity'], 3));
        $this->assertSame(0, bccomp($reorderLevel, $rows[0]['reorder_level'], 3));
    }

    public function testGetData_KeepsReplenishmentSeparateForEachActiveStockLocation(): void
    {
        $itemId = $this->createTestItem();
        $item = model(Item::class);
        $this->assertTrue($item->update($itemId, ['reorder_level' => '10']));
        $itemInfo = $item->get_info($itemId);
        $db = Database::connect();
        $locationName = uniqid('CR008-warehouse-');
        $this->assertTrue($db->table('stock_locations')->insert(['location_name' => $locationName, 'deleted' => 0]));
        $locationId = (int) $db->insertID();
        foreach ([1 => '3', $locationId => '8'] as $stockLocation => $quantity) {
            $this->assertTrue(model(Item_quantity::class)->save_value([
                'item_id' => $itemId, 'location_id' => $stockLocation, 'quantity' => $quantity,
            ], $itemId, $stockLocation));
        }
        $report = model(Inventory_low::class);
        $rows = array_values(array_filter($report->getData([]),
            static fn (array $row): bool => $row['item_number'] === $itemInfo->item_number));
        $this->assertCount(2, $rows);
        $byLocation = array_column($rows, 'replenishment_quantity', 'location_name');
        $this->assertSame(0, bccomp('2', $byLocation[$locationName], 3));
        $this->assertSame(0, bccomp('7', $byLocation['stock'], 3));

        $db->table('stock_locations')->where('location_id', $locationId)->update(['deleted' => 1]);
        $rows = array_values(array_filter($report->getData([]),
            static fn (array $row): bool => $row['item_number'] === $itemInfo->item_number));
        $this->assertCount(1, $rows);
        $this->assertSame('stock', $rows[0]['location_name']);

        foreach ([['deleted' => 1], ['deleted' => 0, 'stock_type' => HAS_NO_STOCK]] as $changes) {
            $this->assertTrue($item->update($itemId, $changes));
            $rows = array_filter($report->getData([]),
                static fn (array $row): bool => $row['item_number'] === $itemInfo->item_number);
            $this->assertSame([], $rows);
        }
    }

    /**
     * Inventory_low::getData() must return an empty array, not throw, when the query fails.
     */
    public function testInventoryLowGetData_ReturnsEmptyArrayWhenQueryFails(): void
    {
        $report = $this->modelWithFailingQuery(Inventory_low::class);

        $this->assertSame([], $report->getData([]));
    }
}
