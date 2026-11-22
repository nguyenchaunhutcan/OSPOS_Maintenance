<?php

namespace Tests\Controllers;

use App\Database\Seeds\TestDatabaseBootstrapSeeder;
use App\Models\Receiving;
use App\Models\Supplier;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Tests\Support\EmployeeFixtureTrait;
use Tests\Support\ItemFixtureTrait;

class ReceivingsControllerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use EmployeeFixtureTrait;
    use FeatureTestTrait;
    use ItemFixtureTrait;

    private const LOCATION_ID = 1;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $refresh = false;
    protected $namespace = null;

    private static bool $bootstrapped = false;

    protected function setUp(): void
    {
        if (!self::$bootstrapped) {
            Database::seeder($this->DBGroup)->call(TestDatabaseBootstrapSeeder::class);
            Database::connect($this->DBGroup)->close();
            self::$bootstrapped = true;
        }

        parent::setUp();
    }

    public function testPostAdd_LoadsPrintedReceivingCodeWithoutSupplier(): void
    {
        [$receivingId, $itemId] = $this->createReceiptForReturn('KS-003', 1, 1);
        $receivings = model(Receiving::class);
        $originalReceiptCount = $receivings->countAll();

        $response = $this->post('/receivings/add', ['item' => "RECV $receivingId"]);

        $response->assertStatus(200);
        $response->assertSee('Test Item');
        $cart = array_values(session()->get('recv_cart'));
        $this->assertCount(1, $cart);
        $this->assertSame($itemId, (int) $cart[0]['item_id']);
        $this->assertSame(-1.0, (float) $cart[0]['quantity']);
        $this->assertSame(1.0, (float) $cart[0]['price']);
        $this->assertSame(-1, session()->get('recv_supplier'));
        $this->assertSame(1.0, $this->getItemQuantity($itemId, self::LOCATION_ID));
        $this->assertSame($originalReceiptCount, $receivings->countAll());
    }

    public function testPostAdd_LoadsReceivingByReferenceWithOriginalQuantityAndPrice(): void
    {
        $personData = ['first_name' => 'Test', 'last_name' => 'Supplier'];
        $supplierData = ['company_name' => 'KS-003 Supplier'];
        $this->assertTrue(model(Supplier::class)->save_supplier($personData, $supplierData));
        $supplierId = (int) $personData['person_id'];
        $reference = 'KS-003-' . uniqid();
        [, $itemId] = $this->createReceiptForReturn($reference, 2.5, 0, $supplierId);

        $response = $this->post('/receivings/add', ['item' => $reference]);

        $response->assertStatus(200);
        $response->assertSee('KS-003 Supplier');
        $cart = array_values(session()->get('recv_cart'));
        $this->assertCount(1, $cart);
        $this->assertSame($itemId, (int) $cart[0]['item_id']);
        $this->assertSame(-2.5, (float) $cart[0]['quantity']);
        $this->assertSame(0.0, (float) $cart[0]['price']);
        $this->assertSame($supplierId, session()->get('recv_supplier'));
    }

    public function testPostAdd_ReportsMissingReceiptWithoutChangingStock(): void
    {
        [$receivingId, $itemId] = $this->createReceiptForReturn('KS-003-missing', 1, 1);
        $missingId = $receivingId + 1;

        $response = $this->post('/receivings/add', ['item' => "RECV $missingId"]);

        $response->assertStatus(200);
        $response->assertSee(lang('Receivings.unable_to_add_item'));
        $this->assertSame([], session()->get('recv_cart'));
        $this->assertSame(1.0, $this->getItemQuantity($itemId, self::LOCATION_ID));
    }

    public function testPostAdd_AcceptsCode128AimPrefixInReceiveMode(): void
    {
        $employeeId = $this->createEmployee(grants: [
            ['permission_id' => 'receivings', 'menu_group' => 'home'],
            ['permission_id' => 'receivings_stock', 'menu_group' => 'home'],
        ]);
        $itemId = $this->createTestItem(HAS_STOCK);
        $barcode = '000' . $itemId;
        $this->db->table('items')->where('item_id', $itemId)->update(['item_number' => $barcode]);
        $this->withSession([
            'person_id'         => $employeeId,
            'menu_group'        => 'home',
            'recv_mode'         => 'receive',
            'recv_stock_source' => self::LOCATION_ID,
            'recv_cart'         => [],
        ]);

        $response = $this->post('/receivings/add', ['item' => ']C0' . $barcode]);

        $response->assertOK();
        $cart = array_values(session()->get('recv_cart'));
        $this->assertCount(1, $cart);
        $this->assertSame($itemId, (int) $cart[0]['item_id']);
        $this->assertSame($barcode, $cart[0]['item_number']);
        $this->assertSame(1.0, (float) $cart[0]['quantity']);
    }

    private function createReceiptForReturn(string $reference, float $quantity, float $price, int $supplierId = NEW_ENTRY): array
    {
        $employeeId = $this->createEmployee(grants: [
            ['permission_id' => 'receivings', 'menu_group' => 'home'],
            ['permission_id' => 'receivings_stock', 'menu_group' => 'home'],
        ]);
        $itemId = $this->createTestItem(HAS_STOCK);
        $receivingId = model(Receiving::class)->save_value([
            [
                'item_id'            => $itemId,
                'line'               => 1,
                'description'        => '',
                'serialnumber'       => '',
                'quantity'           => $quantity,
                'receiving_quantity' => 1,
                'discount'           => 0,
                'discount_type'      => 0,
                'price'              => $price,
                'item_location'      => self::LOCATION_ID,
            ],
        ], $supplierId, $employeeId, '', $reference, 'Cash');
        $this->assertGreaterThan(0, $receivingId);
        $this->withSession([
            'person_id'         => $employeeId,
            'menu_group'        => 'home',
            'recv_mode'         => 'return',
            'recv_stock_source' => self::LOCATION_ID,
            'recv_cart'         => [],
        ]);

        return [$receivingId, $itemId];
    }
}
