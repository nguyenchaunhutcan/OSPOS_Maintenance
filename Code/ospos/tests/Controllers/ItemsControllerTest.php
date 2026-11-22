<?php

namespace Tests\Controllers;

use CodeIgniter\Database\Config;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use App\Models\Item;
use App\Models\Item_quantity;
use App\Models\Inventory;
use App\Models\Item_taxes;
use App\Models\Attribute;
use App\Models\Stock_location;
use App\Models\Supplier;
use App\Models\Appconfig;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Tests\Support\EmployeeFixtureTrait;

class ItemsControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use EmployeeFixtureTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $seedOnce = true;
    protected $refresh = false;
    protected $namespace = null;

    private static $doneBootstrap = false;

    protected $item;
    protected $item_quantity;
    protected $inventory;
    protected $item_taxes;
    protected $attribute;
    protected $stock_location;
    protected $supplier;

    protected function setUp(): void
    {
        if (self::$doneBootstrap === false) {
            Config::seeder($this->DBGroup)->call('App\Database\Seeds\TestDatabaseBootstrapSeeder');
            Config::connect($this->DBGroup)->close();

            self::$doneBootstrap = true;
        }

        parent::setUp();

        helper('importfile');
        helper('attribute');

        $this->item = model(Item::class);
        $this->item_quantity = model(Item_quantity::class);
        $this->inventory = model(Inventory::class);
        $this->item_taxes = model(Item_taxes::class);
        $this->attribute = model(Attribute::class);
        $this->stock_location = model(Stock_location::class);
        $this->supplier = model(Supplier::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    protected function createItemsEmployee(): int
    {
        $personId = $this->createEmployee();

        $db = Config::connect($this->DBGroup);
        $db->table('grants')->insertBatch([
            ['person_id' => $personId, 'permission_id' => 'items', 'menu_group' => 'home'],
            ['person_id' => $personId, 'permission_id' => 'items_stock', 'menu_group' => 'home'],
        ]);

        return $personId;
    }

    protected function loginAsItemsEmployee(int $personId): void
    {
        $this->withSession([
            'person_id'  => $personId,
            'menu_group' => 'home',
        ]);
    }

    protected function baseItemPostData(): array
    {
        return [
            'name'          => 'Test Item ' . uniqid(),
            'category'      => 'Test Category',
            'description'   => 'Test Item',
            'cost_price'    => '1.00',
            'unit_price'    => '5.00',
            'reorder_level' => '0',
            'receiving_quantity' => '0',
            'quantity_1'    => '0',
            'item_type'     => (string) ITEM,
            'tax_percents'  => ['5'],
        ];
    }

    public function testGetSearch_AppliesExactCategoryWithSearchPaginationAndStockFilters(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $prefix = uniqid('CR007-');
        $category = $prefix . " O'Brien & Văn phòng";
        $itemIds = [];
        foreach (['A1' => $category, 'A2' => $category, 'B' => $category . '-CaoCap'] as $suffix => $itemCategory) {
            $postData = $this->baseItemPostData();
            $postData['name'] = $prefix . '-' . $suffix;
            $postData['category'] = $itemCategory;
            $postData['quantity_1'] = $suffix === 'A2' ? '2' : '0';
            $postData['reorder_level'] = '1';
            $postData['tax_names'] = ['VAT'];
            $postData['tax_percents'] = ['0'];
            $created = $this->post('/items/save', $postData);
            $created->assertOK();
            $result = json_decode($created->getJSON(), true);
            $this->assertTrue($result['success']);
            $itemIds[$suffix] = (int) $result['id'];
        }

        $query = ['search' => $prefix, 'stock_location' => '1', 'sort' => 'items.item_id', 'order' => 'asc', 'limit' => 10, 'offset' => 0];
        $cases = [
            [[], 3, array_values($itemIds)],
            [['category' => ''], 3, array_values($itemIds)],
            [['category' => $category], 2, [$itemIds['A1'], $itemIds['A2']]],
            [['category' => $category . '-CaoCap'], 1, [$itemIds['B']]],
            [['category' => $category, 'search' => $prefix . '-A2'], 1, [$itemIds['A2']]],
            [['category' => $category, 'search' => $prefix . '-B'], 0, []],
            [['category' => $category, 'limit' => 1, 'offset' => 1], 2, [$itemIds['A2']]],
            [['category' => $category, 'filters' => ['low_inventory']], 1, [$itemIds['A1']]],
            [['category' => $category . '-missing'], 0, []],
            [['category' => "' OR 1=1 --"], 0, []],
        ];
        foreach ($cases as [$parameters, $expectedTotal, $expectedIds]) {
            $response = $this->get('/items/search?' . http_build_query(array_replace($query, $parameters)));
            $response->assertOK();
            $result = json_decode($response->getJSON(), true);
            $this->assertSame($expectedTotal, $result['total']);
            $this->assertSame($expectedIds, array_map('intval', array_column($result['rows'], 'items.item_id')));
        }

        $this->item->update($itemIds['B'], ['deleted' => 1]);
        $deleted = $this->get('/items/search?' . http_build_query($query + ['category' => $category . '-CaoCap', 'filters' => ['is_deleted']]));
        $deleted->assertOK();
        $deletedResult = json_decode($deleted->getJSON(), true);
        $this->assertSame(1, $deletedResult['total']);
        $this->assertSame($itemIds['B'], (int) $deletedResult['rows'][0]['items.item_id']);

        $page = $this->get('/items');
        $page->assertOK();
        $page->assertSeeElement('select#category_filter');
        $this->assertStringContainsString(esc($category . '-CaoCap'), (string) $page->response()->getBody());
    }

    public function testGetSearch_RejectsCategoryArray(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $this->get('/items/search?' . http_build_query(['category' => ['HT-VanPhong']]))->assertStatus(400);
    }

    /**
     * Regression test: `tax_names[]` containing `<`/`>`
     * (the stored-XSS vector) must be rejected by postSave.
     */
    public function testPostSaveRejectsMaliciousTaxName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['<svg onload=alert(1)>'];

        $response = $this->post('/items/save', $postData);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
    }

    /**
     * Legitimate unicode tax names must not be rejected by the XSS guard.
     */
    public function testPostSaveAcceptsUnicodeTaxName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ["Impôt, incl."];

        $response = $this->post('/items/save', $postData);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);
    }

    /**
     * Apostrophes are common in real tax names (e.g. possessives) and must not be rejected.
     */
    public function testPostSaveAcceptsApostropheInTaxName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ["O'Brien's Tax"];

        $response = $this->post('/items/save', $postData);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);
    }

    public function testPostBulkUpdateRejectsMaliciousTaxName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => '1',
            'tax_names'    => ['<svg onload=alert(1)>'],
            'tax_percents' => ['5'],
        ]);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
    }

    public function testPostBulkUpdateAcceptsUnicodeTaxName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);
        $itemId = $this->createItemForBulkTaxTest();

        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => (string) $itemId,
            'tax_names'    => ["Impôt, incl."],
            'tax_percents' => ['5'],
        ]);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);
        $this->assertSame(['Impôt, incl.'], array_column($this->item_taxes->get_info($itemId), 'name'));
    }

    private function createItemForBulkTaxTest(string $quantity = '0'): int
    {
        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT'];
        $postData['tax_percents'] = ['0'];
        $postData['quantity_1'] = $quantity;
        $response = $this->post('/items/save', $postData);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);

        return $result['id'];
    }

    public static function inventoryFailureTargets(): array
    {
        return [
            'history write failure' => ['inventory', 'INSERT'],
            'quantity write failure' => ['item_quantities', 'UPDATE'],
        ];
    }

    public static function inventoryAdjustmentAmounts(): array
    {
        return [
            'add' => ['2', 7.0],
            'subtract' => ['-2', 3.0],
            'negative stock' => ['-8', -3.0],
            'zero' => ['0', 5.0],
            'fraction' => ['1.25', 6.25],
        ];
    }

    #[DataProvider('inventoryAdjustmentAmounts')]
    public function testPostSaveInventory_AppliesAdjustmentAndRecordsHistory(string $amount, float $expectedQuantity): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);
        $itemId = $this->createItemForBulkTaxTest('5');
        $response = $this->post('/items/saveInventory/' . $itemId, [
            'stock_location' => '1', 'newquantity' => $amount, 'trans_comment' => 'CR010 success',
        ]);
        $response->assertOK();
        $this->assertTrue(json_decode($response->getJSON(), true)['success']);
        $this->assertEqualsWithDelta($expectedQuantity, (float) $this->item_quantity->get_item_quantity($itemId, 1)->quantity, 0.0001);
        $history = Config::connect($this->DBGroup)->table('inventory')
            ->where('trans_items', $itemId)->where('trans_comment', 'CR010 success')->get()->getResultArray();
        $this->assertCount(1, $history);
        $this->assertEqualsWithDelta((float) $amount, (float) $history[0]['trans_inventory'], 0.0001);
        $this->assertSame($employeeId, (int) $history[0]['trans_user']);
        $this->assertSame(1, (int) $history[0]['trans_location']);
    }

    public static function invalidInventoryAdjustments(): array
    {
        return [
            'blank' => [['newquantity' => '']],
            'array' => [['newquantity' => ['2']]],
            'non-number' => [['newquantity' => 'invalid']],
            'unknown location' => [['stock_location' => '99999']],
            'array comment' => [['trans_comment' => ['invalid']]],
        ];
    }

    #[DataProvider('invalidInventoryAdjustments')]
    public function testPostSaveInventory_RejectsInvalidInputWithoutWrites(array $changes): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $itemId = $this->createItemForBulkTaxTest('5');
        $db = Config::connect($this->DBGroup);
        $historyBefore = $db->table('inventory')->where('trans_items', $itemId)->countAllResults();
        $response = $this->post('/items/saveInventory/' . $itemId, array_replace([
            'stock_location' => '1', 'newquantity' => '2', 'trans_comment' => 'CR010 invalid',
        ], $changes));
        $response->assertOK();
        $this->assertFalse(json_decode($response->getJSON(), true)['success']);
        $this->assertSame(5.0, (float) $this->item_quantity->get_item_quantity($itemId, 1)->quantity);
        $this->assertSame($historyBefore, $db->table('inventory')->where('trans_items', $itemId)->countAllResults());
    }

    #[DataProvider('inventoryFailureTargets')]
    public function testPostSaveInventory_RollsBackBothWritesOnFailure(string $table, string $operation): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $itemId = $this->createItemForBulkTaxTest('5');
        $db = Config::connect($this->DBGroup);
        $historyBefore = $db->table('inventory')->where('trans_items', $itemId)->countAllResults();
        $debugProperty = new ReflectionProperty($db, 'DBDebug');
        $debugBefore = $debugProperty->getValue($db);
        $trigger = 'cr010_fail_adjustment';
        $db->query("CREATE TRIGGER $trigger BEFORE $operation ON " . $db->prefixTable($table)
            . " FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'simulated inventory write failure'");
        $debugProperty->setValue($db, false);
        try {
            $response = $this->post('/items/saveInventory/' . $itemId, [
                'stock_location' => '1', 'newquantity' => '2', 'trans_comment' => 'CR010 injected failure',
            ]);
            $response->assertOK();
            $result = json_decode($response->getJSON(), true);
        } finally {
            $db->query("DROP TRIGGER IF EXISTS $trigger");
            $debugProperty->setValue($db, $debugBefore);
            $db->resetTransStatus();
        }
        $this->assertSame([false, 5.0, $historyBefore], [
            $result['success'],
            (float) $this->item_quantity->get_item_quantity($itemId, 1)->quantity,
            $db->table('inventory')->where('trans_items', $itemId)->countAllResults(),
        ]);
        $retry = $this->post('/items/saveInventory/' . $itemId, [
            'stock_location' => '1', 'newquantity' => '2', 'trans_comment' => 'CR010 retry after rollback',
        ]);
        $this->assertTrue(json_decode($retry->getJSON(), true)['success']);
        $this->assertSame(7.0, (float) $this->item_quantity->get_item_quantity($itemId, 1)->quantity);
        $this->assertSame($historyBefore + 1, $db->table('inventory')->where('trans_items', $itemId)->countAllResults());
    }

    public function testPostBulkUpdate_UpdatesTaxesForSelectedItems(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $firstItemId = $this->createItemForBulkTaxTest();
        $secondItemId = $this->createItemForBulkTaxTest();
        $unselectedItemId = $this->createItemForBulkTaxTest();

        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => "$firstItemId:$secondItemId",
            'tax_names'    => ['VAT', 'OTHER'],
            'tax_percents' => ['5', '7'],
        ]);

        $this->assertTrue(json_decode($response->getJSON(), true)['success']);
        foreach ([$firstItemId, $secondItemId] as $itemId) {
            $taxes = $this->item_taxes->get_info($itemId, inFormOrder: true);
            $this->assertSame(['VAT' => 5.0, 'OTHER' => 7.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
        }
        $taxes = $this->item_taxes->get_info($unselectedItemId);
        $this->assertSame(['VAT' => 0.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
    }

    public function testPostBulkUpdate_AcceptsZeroPercentWithUnusedSecondTax(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $itemId = $this->createItemForBulkTaxTest();
        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => (string) $itemId,
            'tax_names'    => ['ZERO', ' '],
            'tax_percents' => ['0', ''],
        ]);

        $this->assertTrue(json_decode($response->getJSON(), true)['success']);
        $taxes = $this->item_taxes->get_info($itemId);
        $this->assertSame(['ZERO' => 0.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
    }

    public function testPostBulkUpdate_PreservesTaxesWithoutATaxChange(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $itemId = $this->createItemForBulkTaxTest();
        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => (string) $itemId,
            'category'     => 'Updated category',
            'tax_names'    => [''],
            'tax_percents' => [''],
        ]);

        $this->assertTrue(json_decode($response->getJSON(), true)['success']);
        $this->assertSame('Updated category', $this->item->get_info($itemId)->category);
        $taxes = $this->item_taxes->get_info($itemId);
        $this->assertSame(['VAT' => 0.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
    }

    public function testPostBulkUpdate_RejectsAnIncompleteTaxRow(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $itemId = $this->createItemForBulkTaxTest();
        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => (string) $itemId,
            'tax_names'    => ['VAT', 'OTHER'],
            'tax_percents' => ['5', ''],
        ]);

        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
        $this->assertSame(lang('Items.tax_percent_required'), $result['message']);
        $taxes = $this->item_taxes->get_info($itemId);
        $this->assertSame(['VAT' => 0.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
    }

    public function testPostBulkUpdate_RejectsFailedTaxWriteAndRollsBackItemChanges(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $firstItemId = $this->createItemForBulkTaxTest();
        $secondItemId = $this->createItemForBulkTaxTest();

        try {
            $response = $this->post('/items/bulkupdate', [
                'item_ids'     => "$firstItemId:$secondItemId",
                'category'     => 'Updated category',
                'tax_names'    => ['VAT', 'VAT'],
                'tax_percents' => ['5', '5'],
            ]);
        } finally {
            // The test process reuses the connection across requests.
            Config::connect($this->DBGroup)->resetTransStatus();
        }

        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
        $this->assertSame(lang('Items.error_updating_multiple'), $result['message']);
        foreach ([$firstItemId, $secondItemId] as $itemId) {
            $this->assertSame('Test Category', $this->item->get_info($itemId)->category);
            $taxes = $this->item_taxes->get_info($itemId);
            $this->assertSame(['VAT' => 0.0], array_map('floatval', array_column($taxes, 'percent', 'name')));
        }
    }

    /**
     * Regression test: a negative tax percent must be
     * rejected by postSave so it can never be persisted to items_taxes.
     */
    public function testPostSave_RejectsNegativeTaxPercent(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT'];
        $postData['tax_percents'] = ['-200'];

        $response = $this->post('/items/save', $postData);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
    }

    /**
     * Boundary: a zero tax percent is valid (>= 0) and must not be rejected.
     */
    public function testPostSave_AcceptsZeroTaxPercent(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT'];
        $postData['tax_percents'] = ['0'];

        $response = $this->post('/items/save', $postData);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);
    }

    public static function secondTaxToSave(): array
    {
        return [
            'blank'      => ['', '', ['VAT' => 0.0]],
            'whitespace' => ['  ', " \t", ['VAT' => 0.0]],
            'zero rate'  => ['OTHER', '0', ['OTHER' => 0.0, 'VAT' => 0.0]],
        ];
    }

    #[DataProvider('secondTaxToSave')]
    public function testPostSave_AcceptsValidSecondTax(string $name, string $percent, array $expectedTaxes): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT', $name];
        $postData['tax_percents'] = ['0', $percent];

        $response = $this->post('/items/save', $postData);
        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertTrue($result['success']);

        $taxes = $this->item_taxes->get_info($result['id']);
        $actualTaxes = array_map('floatval', array_column($taxes, 'percent', 'name'));
        $this->assertEquals($expectedTaxes, $actualTaxes);
    }

    public static function invalidSecondTax(): array
    {
        return [
            'missing name' => ['', '0', 'Tax 2 (Tax Name)'],
            'missing rate' => ['OTHER', '', 'Tax 2 (Tax Percent)'],
            'negative'     => ['OTHER', '-1', 'Tax Percent must be a non-negative value.'],
        ];
    }

    #[DataProvider('invalidSecondTax')]
    public function testPostSave_RejectsInvalidSecondTax(string $name, string $percent, string $expectedMessage): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT', $name];
        $postData['tax_percents'] = ['0', $percent];

        $response = $this->post('/items/save', $postData);
        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString($expectedMessage, $result['message']);
        $this->dontSeeInDatabase('items', ['name' => $postData['name']]);
    }

    public function testPostSave_AcceptsClearingAndResavingSecondTax(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $postData = $this->baseItemPostData();
        $postData['tax_names'] = ['VAT', 'OTHER'];
        $postData['tax_percents'] = ['0', '0'];

        $created = json_decode($this->post('/items/save', $postData)->getJSON(), true);
        $this->assertTrue($created['success']);
        $itemId = $created['id'];
        $editForm = $this->get('/items/view/' . $itemId);
        $editForm->assertStatus(200);
        $this->assertMatchesRegularExpression('/<input\b(?=[^>]*\bid="tax_name_1")(?=[^>]*\bvalue="VAT")/', $editForm->getBody());
        $this->assertMatchesRegularExpression('/<input\b(?=[^>]*\bid="tax_name_2")(?=[^>]*\bvalue="OTHER")/', $editForm->getBody());

        $postData['tax_names'][1] = '';
        $postData['tax_percents'][1] = '';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $updated = json_decode($this->post('/items/save/' . $itemId, $postData)->getJSON(), true);
            $this->assertTrue($updated['success']);
            $this->assertSame(['VAT'], array_column($this->item_taxes->get_info($itemId), 'name'));
        }

        $updatedForm = $this->get('/items/view/' . $itemId);
        $updatedForm->assertStatus(200);
        $this->assertMatchesRegularExpression('/<input\b(?=[^>]*\bid="tax_name_1")(?=[^>]*\bvalue="VAT")/', $updatedForm->getBody());
        $this->assertMatchesRegularExpression('/<input\b(?=[^>]*\bid="tax_name_2")(?=[^>]*\bvalue="")/', $updatedForm->getBody());
    }

    public function testGetView_LeavesAbsentSecondTaxBlankOnEdit(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $appConfig = model(Appconfig::class);
        $originalName = $appConfig->get_value('default_tax_2_name');
        $defaultName = 'Default second tax';
        $this->assertTrue($appConfig->save(['default_tax_2_name' => $defaultName]));

        try {
            $postData = $this->baseItemPostData();
            $postData['tax_names'] = ['VAT'];
            $created = json_decode($this->post('/items/save', $postData)->getJSON(), true);
            $this->assertTrue($created['success']);

            $newForm = $this->get('/items/view');
            $newForm->assertStatus(200);
            $this->assertStringContainsString($defaultName, $newForm->getBody());

            $editForm = $this->get('/items/view/' . $created['id']);
            $editForm->assertStatus(200);
            $this->assertStringContainsString('id="tax_name_2"', $editForm->getBody());
            $this->assertStringNotContainsString($defaultName, $editForm->getBody());
        } finally {
            $appConfig->save(['default_tax_2_name' => $originalName]);
        }
    }

    /**
     * Regression test: a negative tax percent must be
     * rejected by postBulkUpdate so it can never be persisted.
     */
    public function testPostBulkUpdate_RejectsNegativeTaxPercent(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $response = $this->post('/items/bulkupdate', [
            'item_ids'     => '1',
            'tax_names'    => ['VAT'],
            'tax_percents' => ['-50'],
        ]);

        $response->assertStatus(200);
        $result = json_decode($response->getJSON(), true);
        $this->assertFalse($result['success']);
    }

    /**
     * Regression test: a CSV row with a negative Tax N Percent must be
     * rejected by save_tax_data (not silently dropped), so postImportCsvFile
     * fails the row instead of importing the item without its tax.
     */
    public function testSaveTaxData_RejectsNegativePercent(): void
    {
        $controller = (new \ReflectionClass(\App\Controllers\Items::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($controller, 'save_tax_data');
        $method->setAccessible(true);

        $row = [
            'Tax 1 Name'    => 'VAT',
            'Tax 1 Percent' => '-5',
            'Tax 2 Name'    => '',
            'Tax 2 Percent' => '',
        ];

        $this->assertFalse($method->invoke($controller, $row, ['item_id' => 1]));
    }

    /**
     * Regression test: an attribute definition whose
     * `definition_name` contains HTML must be entity-escaped when rendered in the
     * items attributes dropdown, not emitted as a live (executable) tag.
     */
    public function testGetAttributesEscapesMaliciousDefinitionName(): void
    {
        $employeeId = $this->createItemsEmployee();
        $this->loginAsItemsEmployee($employeeId);

        $payload = '<img src=x onerror=alert(1)>';

        $definitionData = [
            'definition_name' => $payload,
            'definition_type' => TEXT,
            'definition_flags' => 0,
            'deleted'         => 0,
        ];
        $this->assertTrue($this->attribute->saveDefinition($definitionData));
        $this->assertNotEmpty($definitionData['definition_id']);

        $response = $this->get('/items/attributes/1');
        $output = (string) $response->getBody();

        // A live, unescaped tag in the dropdown label is the stored-XSS sink.
        $this->assertStringNotContainsString($payload, $output);
        // The payload must be present only in entity-escaped form.
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $output);
    }

    public function testGenerateCsvHeaderBasic(): void
    {
        $stockLocations = ['Warehouse'];
        $attributes = [];

        $csv = generate_import_items_csv($stockLocations, $attributes);

        $this->assertStringContainsString('Id,Barcode,"Item Name"', $csv);
        $this->assertStringContainsString('Category,"Supplier ID"', $csv);
        $this->assertStringContainsString('"Cost Price","Unit Price"', $csv);
        $this->assertStringContainsString('"Tax 1 Name","Tax 1 Percent"', $csv);
        $this->assertStringContainsString('"Tax 2 Name","Tax 2 Percent"', $csv);
        $this->assertStringContainsString('"Reorder Level"', $csv);
        $this->assertStringContainsString('Description,"Allow Alt Description"', $csv);
        $this->assertStringContainsString('"Item has Serial Number"', $csv);
        $this->assertStringContainsString('Image,HSN', $csv);
        $this->assertStringContainsString('"location_Warehouse"', $csv);
        $this->assertStringContainsString("\xEF\xBB\xBF", $csv);
    }

    public function testGenerateCsvHeaderMultipleLocations(): void
    {
        $stockLocations = ['Warehouse', 'Store', 'Backroom'];
        $attributes = [];

        $csv = generate_import_items_csv($stockLocations, $attributes);

        $this->assertStringContainsString('"location_Warehouse"', $csv);
        $this->assertStringContainsString('"location_Store"', $csv);
        $this->assertStringContainsString('"location_Backroom"', $csv);
    }

    public function testGenerateCsvHeaderWithAttributes(): void
    {
        $stockLocations = ['Warehouse'];
        $attributes = ['Color', 'Size', 'Weight'];

        $csv = generate_import_items_csv($stockLocations, $attributes);

        $this->assertStringContainsString('"attribute_Color"', $csv);
        $this->assertStringContainsString('"attribute_Size"', $csv);
        $this->assertStringContainsString('"attribute_Weight"', $csv);
    }

    public function testGenerateStockLocationHeaders(): void
    {
        $locations = ['Warehouse', 'Store'];

        $headers = generate_stock_location_headers($locations);

        $this->assertEquals(',"location_Warehouse","location_Store"', $headers);
    }

    public function testGenerateAttributeHeaders(): void
    {
        $attributes = ['Color', 'Size'];

        $headers = generate_attribute_headers($attributes);

        $this->assertEquals(',"attribute_Color","attribute_Size"', $headers);
    }

    public function testGenerateAttributeHeadersRemovesNegativeOneIndex(): void
    {
        $attributes = [-1 => 'None', 'Color' => 'Color'];
        unset($attributes[-1]);

        $headers = generate_attribute_headers($attributes);

        $this->assertStringContainsString('"attribute_Color"', $headers);
    }

    public function testGetCsvFileBasic(): void
    {
        $csvContent = "Id,Barcode,\"Item Name\",Category,\"Supplier ID\",\"Cost Price\",\"Unit Price\",\"Tax 1 Name\",\"Tax 1 Percent\",\"Tax 2 Name\",\"Tax 2 Percent\",\"Reorder Level\",Description,\"Allow Alt Description\",\"Item has Serial Number\",Image,HSN\n";
        $csvContent .= ",ITEM001,Test Item,Electronics,1,10.00,15.00,,,,,5,Test Description,0,0,,HSN001\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertCount(1, $rows);
        $this->assertEquals('', $rows[0]['Id']);
        $this->assertEquals('ITEM001', $rows[0]['Barcode']);
        $this->assertEquals('Test Item', $rows[0]['Item Name']);
        $this->assertEquals('Electronics', $rows[0]['Category']);

        unlink($tempFile);
    }

    public function testGetCsvFileWithBom(): void
    {
        $bom = pack('CCC', 0xef, 0xbb, 0xbf);
        $csvContent = $bom . "Id,\"Item Name\",Category\n";
        $csvContent .= "1,Test Item,Electronics\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_bom_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertCount(1, $rows);
        $this->assertEquals('1', $rows[0]['Id']);
        $this->assertEquals('Test Item', $rows[0]['Item Name']);

        unlink($tempFile);
    }

    public function testGetCsvFileMultipleRows(): void
    {
        $csvContent = "Id,\"Item Name\",Category\n";
        $csvContent .= "1,Item One,Cat A\n";
        $csvContent .= "2,Item Two,Cat B\n";
        $csvContent .= "3,Item Three,Cat C\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_multi_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertCount(3, $rows);
        $this->assertEquals('Item One', $rows[0]['Item Name']);
        $this->assertEquals('Item Two', $rows[1]['Item Name']);
        $this->assertEquals('Item Three', $rows[2]['Item Name']);

        unlink($tempFile);
    }

    #[DataProvider('itemImportCsvDelimiters')]
    public function testPostImportCsvFile_AcceptsSupportedDelimiter(string $delimiter): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $name = 'CSV ' . uniqid();
        $description = "Cà phê, sữa; đá\nGói thử";

        $result = $this->submitItemImportCsv($delimiter, $name, $description);

        $this->assertTrue($result['success'], $result['message']);
        $item = $this->item->where('name', $name)->first();
        $this->assertNotNull($item);
        $this->assertSame($description, html_entity_decode($item['description'], ENT_QUOTES, 'UTF-8'));
        $this->assertSame(15.0, (float) $item['unit_price']);
        $quantity = $this->item_quantity->get_item_quantity((int) $item['item_id'], 1);
        $this->assertSame(3.0, (float) $quantity->quantity);
    }

    public static function itemImportCsvDelimiters(): array
    {
        return [
            'comma'     => [','],
            'semicolon' => [';'],
        ];
    }

    public function testPostImportCsvFile_RejectsInconsistentRowWidth(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $name = 'Invalid CSV ' . uniqid();

        $result = $this->submitItemImportCsv(';', $name, 'Valid first row', appendShortRow: true);

        $this->assertFalse($result['success']);
        $this->assertSame(lang('Items.csv_import_nodata_wrongformat'), $result['message']);
        $this->assertNull($this->item->where('name', $name)->first());
    }

    #[DataProvider('itemImportCsvDelimiters')]
    public function testPostPreviewCsvFile_ShowsFirstTenRowsWithoutDatabaseChanges(string $delimiter): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $this->createItemForBulkTaxTest();
        $db = Config::connect($this->DBGroup);
        $tables = ['items', 'item_quantities', 'inventory', 'items_taxes', 'attribute_links', 'attribute_values'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = $db->table($table)->get()->getResultArray();
        }
        $name = '<img src=x onerror=alert(1)> Preview ' . uniqid();
        $description = "Cà phê, sữa; đá\nGói thử";
        $result = $this->submitItemImportCsv($delimiter, $name, $description,
            endpoint: '/items/previewCsvFile', rowCount: 13);

        $this->assertTrue($result['success']);
        $this->assertSame(13, $result['total_rows']);
        $this->assertCount(10, $result['rows']);
        $this->assertContains('Item Name', $result['headers']);
        $nameIndex = array_search('Item Name', $result['headers'], true);
        $descriptionIndex = array_search('Description', $result['headers'], true);
        $this->assertSame($name, $result['rows'][0][$nameIndex]);
        $this->assertSame($description, $result['rows'][0][$descriptionIndex]);
        $this->assertSame(lang('Items.csv_preview_summary', [10, 13]), $result['message']);
        foreach ($tables as $table) {
            $this->assertSame($before[$table], $db->table($table)->get()->getResultArray(), $table);
        }
    }

    public static function invalidPreviewCsv(): array
    {
        return [
            'header only' => [0, false],
            'unequal columns' => [1, true],
        ];
    }

    #[DataProvider('invalidPreviewCsv')]
    public function testPostPreviewCsvFile_RejectsInvalidStructure(int $rowCount, bool $shortRow): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $name = uniqid('Invalid preview ');
        $result = $this->submitItemImportCsv(',', $name, '', appendShortRow: $shortRow,
            endpoint: '/items/previewCsvFile', rowCount: $rowCount);
        $this->assertFalse($result['success']);
        $this->assertSame(lang('Items.csv_import_nodata_wrongformat'), $result['message']);
        $this->assertNull($this->item->where('name', $name)->first());
    }

    public function testPostPreviewCsvFile_RequiresUploadedFile(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        unset($_FILES['file_path']);
        $response = $this->post('/items/previewCsvFile');
        $response->assertOK();
        $this->assertFalse(json_decode($response->getJSON(), true)['success']);
    }

    public function testPostPreviewCsvFile_AllowsImportAfterPreview(): void
    {
        $this->loginAsItemsEmployee($this->createItemsEmployee());
        $name = uniqid('Preview then import ');
        $preview = $this->submitItemImportCsv(',', $name, 'Preview first', endpoint: '/items/previewCsvFile');
        $this->assertTrue($preview['success']);
        $this->assertSame(1, $preview['total_rows']);
        $this->assertNull($this->item->where('name', $name)->first());
        $import = $this->submitItemImportCsv(',', $name, 'Preview first');
        $this->assertTrue($import['success'], $import['message']);
        $this->assertNotNull($this->item->where('name', $name)->first());

        $form = $this->get('/items/csvImport');
        $form->assertOK();
        $form->assertSeeElement('button#csv_preview_button');
        $form->assertSeeElement('div#csv_preview_table');
    }

    private function submitItemImportCsv(string $delimiter, string $name, string $description, bool $appendShortRow = false, string $endpoint = '/items/importCsvFile', int $rowCount = 1): array
    {
        $stockLocation = $this->stock_location->get_location_name(1);
        $template = generate_import_items_csv(
            [1 => $stockLocation],
            $this->attribute->getDefinitionNames()
        );
        $headers = str_getcsv(substr($template, 3), escape: '\\');
        $values = [
            'Id'                       => '0',
            'Item Name'                => $name,
            'Category'                 => 'Test Category',
            'Cost Price'               => '10.00',
            'Unit Price'               => '15.00',
            'Reorder Level'            => '1',
            'Description'              => $description,
            "location_$stockLocation" => '3',
        ];
        $row = array_map(static fn ($header) => $values[$header] ?? '', $headers);

        $tempFile = tempnam(sys_get_temp_dir(), 'item_import_');
        $file = fopen($tempFile, 'wb');
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, $headers, $delimiter, escape: '\\');
        for ($rowIndex = 0; $rowIndex < $rowCount; $rowIndex++) {
            fputcsv($file, $row, $delimiter, escape: '\\');
        }
        if ($appendShortRow) {
            fputcsv($file, ['0', 'incomplete'], $delimiter, escape: '\\');
        }
        fclose($file);

        $_FILES['file_path'] = [
            'name'     => 'items.csv',
            'type'     => 'text/csv',
            'tmp_name' => $tempFile,
            'error'    => UPLOAD_ERR_OK,
            'size'     => filesize($tempFile),
        ];

        try {
            $response = $this->post($endpoint);
            $response->assertOK();

            return json_decode($response->getJSON(), true);
        } finally {
            unset($_FILES['file_path']);
            unlink($tempFile);
        }
    }

    public function testRequiredHeadersDetectedForTemplate(): void
    {
        $csvContent = 'Id,Barcode,"Item Name",Category,"Supplier ID","Cost Price","Unit Price","Tax 1 Name","Tax 1 Percent","Tax 2 Name","Tax 2 Percent","Reorder Level",Description,"Allow Alt Description","Item has Serial Number",Image,HSN' . "\n";
        $csvContent .= ",ITEM001,Test Item,Electronics,1,10.00,15.00,,,,,5,Test Description,0,0,,HSN001\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_headers_ok_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertTrue(csvImportHasRequiredItemHeaders($rows, [], []));

        unlink($tempFile);
    }

    public function testMissingIdHeaderIsRejected(): void
    {
        $csvContent = "Barcode,\"Item Name\",Category\n";
        $csvContent .= "ITEM001,Test Item,Electronics\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_headers_bad_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertFalse(csvImportHasRequiredItemHeaders($rows, [], []));

        unlink($tempFile);
    }

    public function testMissingSupplierIdHeaderIsRejected(): void
    {
        $csvContent = 'Id,Barcode,"Item Name",Category,"Cost Price","Unit Price","Tax 1 Name","Tax 1 Percent","Tax 2 Name","Tax 2 Percent","Reorder Level",Description,"Allow Alt Description","Item has Serial Number",Image,HSN' . "\n";
        $csvContent .= ",ITEM001,Test Item,Electronics,10.00,15.00,,,,,5,Test Description,0,0,,HSN001\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_headers_no_supplier_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertFalse(csvImportHasRequiredItemHeaders($rows, [], []));

        unlink($tempFile);
    }

    public function testMissingAttributeColumnIsRejected(): void
    {
        $csvContent = 'Id,Barcode,"Item Name",Category,"Supplier ID","Cost Price","Unit Price","Tax 1 Name","Tax 1 Percent","Tax 2 Name","Tax 2 Percent","Reorder Level",Description,"Allow Alt Description","Item has Serial Number",Image,HSN,"location_Warehouse"' . "\n";
        $csvContent .= ",ITEM001,Test Item,Electronics,1,10.00,15.00,,,,,5,Test Description,0,0,,HSN001,100\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_test_headers_no_attribute_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);

        $this->assertFalse(csvImportHasRequiredItemHeaders($rows, ['Warehouse'], ['Color']));

        unlink($tempFile);
    }

    public function testEmptyCsvHasNoRequiredHeaders(): void
    {
        $this->assertFalse(csvImportHasRequiredItemHeaders([], [], []));
    }

    public function testBomExists(): void
    {
        $bom = pack('CCC', 0xef, 0xbb, 0xbf);
        $contentWithBom = $bom . "test content";

        $tempFile = tempnam(sys_get_temp_dir(), 'bom_test_');
        file_put_contents($tempFile, $contentWithBom);

        $handle = fopen($tempFile, 'r');
        $result = bom_exists($handle);
        fclose($handle);

        $this->assertTrue($result);
        unlink($tempFile);
    }

    public function testBomNotExists(): void
    {
        $contentWithoutBom = "test content without BOM";

        $tempFile = tempnam(sys_get_temp_dir(), 'no_bom_test_');
        file_put_contents($tempFile, $contentWithoutBom);

        $handle = fopen($tempFile, 'r');
        $result = bom_exists($handle);
        fclose($handle);

        $this->assertFalse($result);
        unlink($tempFile);
    }

    public function testImportItemBasicFields(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'CSV Imported Item',
            'description' => 'Description from CSV',
            'category' => 'Electronics',
            'cost_price' => 10.50,
            'unit_price' => 25.99,
            'reorder_level' => 5,
            'supplier_id' => null,
            'item_number' => 'CSV-ITEM-001',
            'allow_alt_description' => 0,
            'is_serialized' => 0,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $row = $this->db->table('items')
            ->where('item_number', $itemData['item_number'])
            ->get()
            ->getRow();

        $this->assertNotNull($row);
        $this->assertIsInt((int) $row->item_id);
        $this->assertGreaterThan(0, (int) $row->item_id);

        $savedItem = $this->item->get_info((int) $row->item_id);
        $this->assertEquals('CSV Imported Item', $savedItem->name);
        $this->assertEquals('Description from CSV', $savedItem->description);
        $this->assertEquals('Electronics', $savedItem->category);
        $this->assertEquals(10.50, (float) $savedItem->cost_price);
        $this->assertEquals(25.99, (float) $savedItem->unit_price);
    }

    public function testImportItemWithQuantity(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item With Quantity',
            'category' => 'Test Category',
            'cost_price' => 5.00,
            'unit_price' => 10.00,
            'reorder_level' => 2,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $locationId = 1;
        $quantity = 100;

        $itemQuantityData = [
            'item_id' => $itemData['item_id'],
            'location_id' => $locationId,
            'quantity' => $quantity
        ];

        $result = $this->item_quantity->save_value($itemQuantityData, $itemData['item_id'], $locationId);
        $this->assertTrue($result);

        $savedQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationId);
        $this->assertEquals($quantity, $savedQuantity->quantity);
    }

    public function testImportItemCreatesInventoryRecord(): void
    {
        $itemData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Item With Inventory',
            'category' => 'Test',
            'cost_price' => 5.00,
            'unit_price' => 10.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $inventoryData = [
            'trans_inventory' => 50,
            'trans_items' => $itemData['item_id'],
            'trans_location' => 1,
            'trans_comment' => 'CSV Import',
            'trans_user' => 1
        ];

        $transId = $this->inventory->insert($inventoryData);

        $this->assertIsInt($transId);
        $this->assertGreaterThan(0, $transId);

        $inventoryRecords = $this->inventory->get_inventory_data_for_item($itemData['item_id'], 1);
        $this->assertGreaterThanOrEqual(1, $inventoryRecords->getNumRows());
    }

    public function testImportItemWithTaxes(): void
    {
        $itemData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Taxable Item',
            'category' => 'Test',
            'cost_price' => 100.00,
            'unit_price' => 150.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $taxesData = [
            ['name' => 'VAT', 'percent' => 20],
            ['name' => 'GST', 'percent' => 10]
        ];

        $result = $this->item_taxes->save_value($taxesData, $itemData['item_id']);
        $this->assertTrue($result);

        $savedTaxes = $this->item_taxes->get_info($itemData['item_id']);

        $taxNames = array_column($savedTaxes, 'name');
        $this->assertContains('VAT', $taxNames);
        $this->assertContains('GST', $taxNames);
    }

    public function testImportMultipleItemsFromSimulatedCsv(): void
    {
        $csvData = [
            [
                'Id' => '',
                'Barcode' => 'ITEM-A',
                'Item Name' => 'First Item',
                'Category' => 'Category A',
                'Supplier ID' => '',
                'Cost Price' => '10.00',
                'Unit Price' => '20.00',
                'Tax 1 Name' => '',
                'Tax 1 Percent' => '',
                'Tax 2 Name' => '',
                'Tax 2 Percent' => '',
                'Reorder Level' => '5',
                'Description' => 'First item description',
                'Allow Alt Description' => '0',
                'Item has Serial Number' => '0',
                'Image' => '',
                'HSN' => '',
                'location_Warehouse' => '100'
            ],
            [
                'Id' => '',
                'Barcode' => 'ITEM-B',
                'Item Name' => 'Second Item',
                'Category' => 'Category B',
                'Supplier ID' => '',
                'Cost Price' => '15.00',
                'Unit Price' => '30.00',
                'Tax 1 Name' => '',
                'Tax 1 Percent' => '',
                'Tax 2 Name' => '',
                'Tax 2 Percent' => '',
                'Reorder Level' => '10',
                'Description' => 'Second item description',
                'Allow Alt Description' => '0',
                'Item has Serial Number' => '0',
                'Image' => '',
                'HSN' => '',
                'location_Warehouse' => '50'
            ]
        ];

        foreach ($csvData as $row) {
            $itemData = [
                'item_id' => (int)$row['Id'] ?: null,
                'name' => $row['Item Name'],
                'description' => $row['Description'],
                'category' => $row['Category'],
                'cost_price' => (float)$row['Cost Price'],
                'unit_price' => (float)$row['Unit Price'],
                'reorder_level' => (int)$row['Reorder Level'],
                'item_number' => $row['Barcode'] ?: null,
                'allow_alt_description' => empty($row['Allow Alt Description']) ? '0' : '1',
                'is_serialized' => empty($row['Item has Serial Number']) ? '0' : '1',
                'deleted' => false
            ];

            $this->assertTrue($this->item->save_value($itemData));
        }

        $item1 = $this->item->get_info_by_id_or_number('ITEM-A');
        $this->assertEquals('First Item', $item1->name);
        $this->assertEquals(10.00, (float) $item1->cost_price);

        $item2 = $this->item->get_info_by_id_or_number('ITEM-B');
        $this->assertEquals('Second Item', $item2->name);
        $this->assertEquals(15.00, (float) $item2->cost_price);
    }

    public function testImportUpdateExistingItem(): void
    {
        $originalData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Original Name',
            'category' => 'Original Category',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($originalData));

        $updatedData = [
            'item_id' => $originalData['item_id'],
            'name' => 'Updated Name',
            'category' => 'Updated Category',
            'cost_price' => 15.00,
            'unit_price' => 30.00,
            'description' => 'New description',
            'reorder_level' => 10,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($updatedData, $updatedData['item_id']));

        $updatedItem = $this->item->get_info($updatedData['item_id']);
        $this->assertEquals('Updated Name', $updatedItem->name);
        $this->assertEquals('Updated Category', $updatedItem->category);
        $this->assertEquals(15.00, (float)$updatedItem->cost_price);
        $this->assertEquals(30.00, (float)$updatedItem->unit_price);
    }

    public function testImportDeleteAttributeFromExistingItem(): void
    {
        $originalData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Original Name',
            'category' => 'Original Category',
            'cost_price' => '10.00',
            'unit_price' => '20.00',
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($originalData));

        $definitionData = [
            'definition_name' => 'Color',
            'definition_type' => TEXT,
            'definition_flags' => 0,
            'deleted' => 0
        ];

        $this->assertTrue($this->attribute->saveDefinition($definitionData));

        //Assign attribute to item
        $attributeValue = 'Red';
        $attributeId = $this->attribute->saveAttributeValue(//need to properly assign an attribute link before this is going to work
            $attributeValue,
            $definitionData['definition_id'],
            $originalData['item_id'],
            false,
            TEXT
        );
        $this->assertGreaterThan(0, $attributeId, 'Attribute fixture must exist before testing _DELETE_');

        //Mock CSV import
        $updatedItemData = ['item_id' => $originalData['item_id']];
        $attributeDefinitionData = [$definitionData];
        $updatedValues = ['Color' => '_DELETE_'];

        $saveSuccess = $this->attribute->saveCSVRowAttributeData($updatedValues, $updatedItemData, $attributeDefinitionData);
        $this->assertTrue($saveSuccess);

        $resultingAttribute = $this->attribute->getAttributeValue($originalData['item_id'], $definitionData['definition_id']);
        $this->assertEquals(NEW_ENTRY, $resultingAttribute->attribute_id);
    }

    public function testImportItemWithAttributeText(): void
    {
        $itemData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Item With Attribute',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $definitionData = [
            'definition_name' => 'Color',
            'definition_type' => TEXT,
            'definition_flags' => 0,
            'deleted' => 0
        ];

        $this->assertTrue($this->attribute->saveDefinition($definitionData));
        $this->assertNotEmpty($definitionData['definition_id']);
        $definitionId = $definitionData['definition_id'];

        $this->assertNotNull($definitionId);


        $attributeValue = 'Red';
        $attributeId = $this->attribute->saveAttributeValue(
            $attributeValue,
            $definitionId,
            $itemData['item_id'],
            false,
            TEXT
        );

        $this->assertNotFalse($attributeId);

        $savedValue = $this->attribute->getAttributeValue($itemData['item_id'], $definitionId);
        $this->assertEquals('Red', $savedValue->attribute_value);
    }

    public function testImportItemWithAttributeDropdown(): void
    {
        $itemData = [
            'item_id' => null,
            'item_number' => '1234567890',
            'name' => 'Item With Dropdown',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        // Mock Attribute DROPDOWN
        $definitionData = [
            'definition_name' => 'Size',
            'definition_type' => DROPDOWN,
            'definition_flags' => 0,
            'deleted' => 0
        ];
        $this->assertTrue($this->attribute->saveDefinition($definitionData));
        $definitionId = $definitionData['definition_id'];

        // Mock Attribute DROPDOWN Values
        $dropdownValues = ['Small', 'Medium', 'Large'];
        foreach ($dropdownValues as $value) {
            $this->attribute->saveAttributeValue(
                $value,
                $definitionId,
                false,
                false,
                DROPDOWN
            );
        }

        // Save dropdown attribute value for item
        $attributeValue = 'Medium';
        $attributeId = $this->attribute->saveAttributeValue(
            $attributeValue,
            $definitionId,
            $itemData['item_id'],
            false,
            DROPDOWN
        );

        $this->assertNotFalse($attributeId);

        $savedValue = $this->attribute->getAttributeValue($itemData['item_id'], $definitionId);
        $this->assertEquals('Medium', $savedValue->attribute_value);
    }

    public function testImportItemQuantityZero(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item Zero Quantity',
            'category' => 'Test',
            'cost_price' => 5.00,
            'unit_price' => 10.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $locationId = 1;

        $itemQuantityData = [
            'item_id' => $itemData['item_id'],
            'location_id' => $locationId,
            'quantity' => 0
        ];

        $result = $this->item_quantity->save_value($itemQuantityData, $itemData['item_id'], $locationId);
        $this->assertTrue($result);

        $savedQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationId);
        $this->assertEquals(0, (int)$savedQuantity->quantity);
    }

    public function testImportItemWithNegativeReorderLevel(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item Negative Reorder',
            'category' => 'Test',
            'cost_price' => 5.00,
            'unit_price' => 10.00,
            'reorder_level' => -1,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $savedItem = $this->item->get_info($itemData['item_id']);
        $this->assertEquals(-1, (int)$savedItem->reorder_level);
    }

    public function testImportItemPriceRoundingBoundaries(): void
    {
        $cases = [
            [
                'cost_price' => 10.004,
                'unit_price' => 25.004,
                'expected_cost_price' => '10.00',
                'expected_unit_price' => '25.00',
            ],
            [
                'cost_price' => 10.005,
                'unit_price' => 25.005,
                'expected_cost_price' => '10.01',
                'expected_unit_price' => '25.01',
            ],
            [
                'cost_price' => 10.006,
                'unit_price' => 25.006,
                'expected_cost_price' => '10.01',
                'expected_unit_price' => '25.01',
            ],
        ];

        foreach ($cases as $case) {
            $itemData = [
                'item_id' => null,
                'name' => 'Rounding Boundary Item ' . $case['cost_price'],
                'category' => 'Test',
                'cost_price' => $case['cost_price'],
                'unit_price' => $case['unit_price'],
                'deleted' => 0
            ];

            $this->assertTrue($this->item->save_value($itemData));

            $savedItem = $this->item->get_info($itemData['item_id']);

            $this->assertSame(
                $case['expected_cost_price'],
                number_format((float) $savedItem->cost_price, 2, '.', ''),
                'Cost price should be rounded correctly at the 3rd decimal boundary'
            );

            $this->assertSame(
                $case['expected_unit_price'],
                number_format((float) $savedItem->unit_price, 2, '.', ''),
                'Unit price should be rounded correctly at the 3rd decimal boundary'
            );
        }
    }

    public function testImportItemWithHsnCode(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item With HSN',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'hsn_code' => '8471',
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $savedItem = $this->item->get_info($itemData['item_id']);
        $this->assertEquals('8471', $savedItem->hsn_code);
    }

    public function testImportItemQuantityMultipleLocations(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item Multi Location',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $locations = [
            'Warehouse' => 100,
            'Store' => 50,
            'Backroom' => 25,
        ];

        $locationIds = [];

        foreach ($locations as $locationName => $quantity) {
            $locationData = [
                'location_name' => $locationName,
                'deleted' => 0
            ];

            $this->assertTrue($this->stock_location->save_value($locationData, NEW_ENTRY));
            $this->assertNotEmpty($locationData['location_id']);

            $locationIds[$locationName] = $locationData['location_id'];

            $result = $this->item_quantity->save_value(
                [
                    'item_id' => $itemData['item_id'],
                    'location_id' => $locationData['location_id'],
                    'quantity' => $quantity
                ],
                $itemData['item_id'],
                $locationData['location_id']
            );

            $this->assertTrue($result);
        }

        $warehouseQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationIds['Warehouse']);
        $this->assertEquals(100, (int) $warehouseQuantity->quantity);

        $storeQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationIds['Store']);
        $this->assertEquals(50, (int) $storeQuantity->quantity);

        $backroomQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationIds['Backroom']);
        $this->assertEquals(25, (int) $backroomQuantity->quantity);
    }

    public function testCsvImportQuantityValidationNumeric(): void
    {
        $csvData = [
            'Id' => '',
            'Barcode' => 'VALID-ITEM',
            'Item Name' => 'Valid Item',
            'Category' => 'Test',
            'Cost Price' => '10.00',
            'Unit Price' => '20.00',
            'location_Warehouse' => '100'
        ];

        $this->assertTrue(is_numeric($csvData['location_Warehouse']));
        $this->assertTrue(is_numeric($csvData['Cost Price']));
        $this->assertTrue(is_numeric($csvData['Unit Price']));
    }

    public function testCsvImportEmptyBarcodeAllowed(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item Without Barcode',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'item_number' => null,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $this->assertIsInt($itemData['item_id']);
        $this->assertGreaterThan(0, $itemData['item_id']);

        $savedItem = $this->item->get_info($itemData['item_id']);
        $this->assertEquals('Item Without Barcode', $savedItem->name);
    }

    public function testCsvImportItemExistsCheck(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Existing Item',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $exists = $this->item->exists($itemData['item_id']);
        $this->assertTrue($exists);

        $notExists = $this->item->exists(999999);
        $this->assertFalse($notExists);
    }

    public function testFullCsvImportFlowSimulated(): void
    {
        $csvRow = [
            'Id' => '',
            'Barcode' => 'FULL-TEST-001',
            'Item Name' => 'Complete Test Item',
            'Category' => 'Electronics',
            'Supplier ID' => '',
            'Cost Price' => '50.00',
            'Unit Price' => '100.00',
            'Tax 1 Name' => 'VAT',
            'Tax 1 Percent' => '20',
            'Tax 2 Name' => '',
            'Tax 2 Percent' => '',
            'Reorder Level' => '10',
            'Description' => 'A complete test item for CSV import',
            'Allow Alt Description' => '1',
            'Item has Serial Number' => '0',
            'Image' => '',
            'HSN' => '84713020'
        ];

        $itemData = [
            'item_id' => (int)$csvRow['Id'] ?: null,
            'name' => $csvRow['Item Name'],
            'description' => $csvRow['Description'],
            'category' => $csvRow['Category'],
            'cost_price' => (float)$csvRow['Cost Price'],
            'unit_price' => (float)$csvRow['Unit Price'],
            'reorder_level' => (int)$csvRow['Reorder Level'],
            'item_number' => $csvRow['Barcode'] ?: null,
            'allow_alt_description' => empty($csvRow['Allow Alt Description']) ? '0' : '1',
            'is_serialized' => empty($csvRow['Item has Serial Number']) ? '0' : '1',
            'hsn_code' => $csvRow['HSN'],
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $taxesData = [];
        if (is_numeric($csvRow['Tax 1 Percent']) && $csvRow['Tax 1 Name'] !== '') {
            $taxesData[] = ['name' => $csvRow['Tax 1 Name'], 'percent' => $csvRow['Tax 1 Percent']];
        }
        if (is_numeric($csvRow['Tax 2 Percent']) && $csvRow['Tax 2 Name'] !== '') {
            $taxesData[] = ['name' => $csvRow['Tax 2 Name'], 'percent' => $csvRow['Tax 2 Percent']];
        }

        if (!empty($taxesData)) {
            $this->item_taxes->save_value($taxesData, $itemData['item_id']);
        }

        $locationId = 1;
        $quantity = 75;

        $quantityData = [
            'item_id' => $itemData['item_id'],
            'location_id' => $locationId,
            'quantity' => $quantity
        ];
        $this->item_quantity->save_value($quantityData, $itemData['item_id'], $locationId);

        $inventoryData = [
            'trans_inventory' => $quantity,
            'trans_items' => $itemData['item_id'],
            'trans_location' => $locationId,
            'trans_comment' => 'CSV import quantity',
            'trans_user' => 1
        ];
        $this->inventory->insert($inventoryData);

        $savedItem = $this->item->get_info($itemData['item_id']);
        $this->assertEquals('Complete Test Item', $savedItem->name);
        $this->assertEquals('Electronics', $savedItem->category);
        $this->assertEquals(50.00, (float)$savedItem->cost_price);
        $this->assertEquals(100.00, (float)$savedItem->unit_price);
        $this->assertEquals('84713020', $savedItem->hsn_code);

        $savedQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $locationId);
        $this->assertEquals($quantity, (int)$savedQuantity->quantity);

        $savedTaxes = $this->item_taxes->get_info($itemData['item_id']);
        $this->assertCount(1, $savedTaxes);
        $this->assertEquals('VAT', $savedTaxes[0]['name']);
        $this->assertEquals(20, (float)$savedTaxes[0]['percent']);

        $inventoryRecords = $this->inventory->get_inventory_data_for_item($itemData['item_id'], $locationId);
        $this->assertGreaterThanOrEqual(1, $inventoryRecords->getNumRows());
    }

    public function testImportCsvInvalidStockLocationColumn(): void
    {
        $csvRow = [
            'Id' => '',
            'Item Name' => 'Test Item Invalid Location',
            'Category' => 'Test',
            'Cost Price' => '10.00',
            'Unit Price' => '20.00',
            'location_NonExistentLocation' => '100'
        ];

        $allowedLocations = [1 => 'Warehouse'];

        $locationColumnsInCsv = [];
        foreach (array_keys($csvRow) as $key) {
            if (str_starts_with($key, 'location_')) {
                $locationColumnsInCsv[$key] = substr($key, 9);
            }
        }

        $invalidLocations = [];
        foreach ($locationColumnsInCsv as $column => $locationName) {
            if (!in_array($locationName, $allowedLocations)) {
                $invalidLocations[] = $locationName;
            }
        }

        $this->assertNotEmpty($invalidLocations, 'Should detect invalid location in CSV');
        $this->assertContains('NonExistentLocation', $invalidLocations);
    }

    public function testImportCsvValidStockLocationColumn(): void
    {
        $csvRow = [
            'Id' => '',
            'Item Name' => 'Test Item Valid Location',
            'Category' => 'Test',
            'Cost Price' => '10.00',
            'Unit Price' => '20.00',
            'location_Warehouse' => '100'
        ];

        $allowedLocations = [1 => 'Warehouse'];

        $locationColumnsInCsv = [];
        foreach (array_keys($csvRow) as $key) {
            if (str_starts_with($key, 'location_')) {
                $locationColumnsInCsv[$key] = substr($key, 9);
            }
        }

        $invalidLocations = [];
        foreach ($locationColumnsInCsv as $column => $locationName) {
            if (!in_array($locationName, $allowedLocations)) {
                $invalidLocations[] = $locationName;
            }
        }

        $this->assertEmpty($invalidLocations, 'Should have no invalid locations');
    }

    public function testImportCsvMixedValidAndInvalidLocations(): void
    {
        $csvRow = [
            'Id' => '',
            'Item Name' => 'Test Item Mixed Locations',
            'Category' => 'Test',
            'Cost Price' => '10.00',
            'Unit Price' => '20.00',
            'location_Warehouse' => '100',
            'location_InvalidLocation' => '50'
        ];

        $allowedLocations = [1 => 'Warehouse', 2 => 'Store'];

        $locationColumnsInCsv = [];
        foreach (array_keys($csvRow) as $key) {
            if (str_starts_with($key, 'location_')) {
                $locationColumnsInCsv[$key] = substr($key, 9);
            }
        }

        $invalidLocations = [];
        foreach ($locationColumnsInCsv as $column => $locationName) {
            if (!in_array($locationName, $allowedLocations)) {
                $invalidLocations[] = $locationName;
            }
        }

        $this->assertCount(1, $invalidLocations, 'Should have exactly one invalid location');
        $this->assertContains('InvalidLocation', $invalidLocations);
    }

    public function testValidateCsvStockLocations(): void
    {
        $csvContent = "Id,\"Item Name\",Category,\"Cost Price\",\"Unit Price\",\"location_Warehouse\",\"location_FakeLocation\"\n";
        $csvContent .= ",Test Item,Test,10.00,20.00,100,50\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv_location_test_');
        file_put_contents($tempFile, $csvContent);

        $rows = get_csv_file($tempFile);
        $this->assertCount(1, $rows);

        $row = $rows[0];
        $this->assertArrayHasKey('location_Warehouse', $row);
        $this->assertArrayHasKey('location_FakeLocation', $row);

        unlink($tempFile);
    }

    public function testImportItemQuantityOnlyForValidLocations(): void
    {
        $itemData = [
            'item_id' => null,
            'name' => 'Item Location Test',
            'category' => 'Test',
            'cost_price' => 10.00,
            'unit_price' => 20.00,
            'deleted' => 0
        ];

        $this->assertTrue($this->item->save_value($itemData));

        $uniqueId = uniqid();
        $locations = ['Warehouse' . $uniqueId, 'Store' . $uniqueId];

        $allowedLocations = [];
        foreach ($locations as $locationName) {
            $currentLocation = ['location_name' => $locationName, 'deleted' => 0];
            $this->assertTrue($this->stock_location->save_value($currentLocation, NEW_ENTRY));
            $allowedLocations[$currentLocation['location_id']] = $locationName;
        }

        $csvRowSimulated = [
            'location_Warehouse' . $uniqueId => '100',
            'location_Store' . $uniqueId => '50',
            'location_NonExistent' => '25'
        ];

        foreach ($allowedLocations as $locationId => $locationName) {
            $columnName = "location_$locationName";
            if (isset($csvRowSimulated[$columnName]) || $csvRowSimulated[$columnName] === '0') {
                $quantityData = [
                    'item_id' => $itemData['item_id'],
                    'location_id' => $locationId,
                    'quantity' => (int)$csvRowSimulated[$columnName]
                ];
                $this->item_quantity->save_value($quantityData, $itemData['item_id'], $locationId);
            }
        }

        $warehouseId = array_search('Warehouse' . $uniqueId, $allowedLocations, true);
        $warehouseQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $warehouseId);
        $this->assertEquals(100, (int)$warehouseQuantity->quantity);

        $storeId = array_search('Store'. $uniqueId, $allowedLocations, true);
        $storeQuantity = $this->item_quantity->get_item_quantity($itemData['item_id'], $storeId);
        $this->assertEquals(50, (int)$storeQuantity->quantity);

        $result = $this->item_quantity->exists($itemData['item_id'], 999);
        $this->assertFalse($result, 'Should not have quantity for non-existent location');
    }

    public function testDetectCsvLocationColumns(): void
    {
        $row = [
            'Id' => '',
            'Item Name' => 'Test',
            'location_Warehouse' => '100',
            'location_Store' => '50',
            'attribute_Color' => 'Red'
        ];

        $locationColumns = [];
        foreach (array_keys($row) as $key) {
            if (str_starts_with($key, 'location_')) {
                $locationColumns[$key] = substr($key, 9);
            }
        }

        $this->assertCount(2, $locationColumns);
        $this->assertArrayHasKey('location_Warehouse', $locationColumns);
        $this->assertArrayHasKey('location_Store', $locationColumns);
        $this->assertEquals('Warehouse', $locationColumns['location_Warehouse']);
        $this->assertEquals('Store', $locationColumns['location_Store']);
    }

    public function testValidateLocationNamesCaseSensitivity(): void
    {
        $allowedLocations = [1 => 'Warehouse', 2 => 'Store'];

        $csvLocationName = 'warehouse';

        $isValid = in_array($csvLocationName, $allowedLocations);
        $this->assertFalse($isValid, 'Location names should be case-sensitive');

        $csvLocationName = 'Warehouse';
        $isValid = in_array($csvLocationName, $allowedLocations);
        $this->assertTrue($isValid, 'Valid location name should pass validation');
    }
}

