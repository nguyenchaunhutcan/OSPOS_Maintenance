<?php

namespace Tests\Libraries;

use App\Database\Seeds\TestDatabaseBootstrapSeeder;
use App\Libraries\DatabaseBackup;
use App\Models\Inventory;
use App\Models\Item;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Database;
use RuntimeException;
use Tests\Support\ItemFixtureTrait;

/**
 * @internal
 */
final class DatabaseBackupTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use ItemFixtureTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $refresh     = false;
    protected $namespace;
    private static bool $doneBootstrap = false;

    protected function setUp(): void
    {
        if (! self::$doneBootstrap) {
            TestDatabaseBootstrapSeeder::reset();
            self::$doneBootstrap = true;
        }
        parent::setUp();
    }

    public function testCreate_RestoresAllTablesAndInventoryIntoSeparateDatabase(): void
    {
        $restoreHost = getenv('BACKUP_RESTORE_HOST');
        if (! $restoreHost) {
            $this->markTestSkipped('BACKUP_RESTORE_HOST must point to a disposable restore server.');
        }
        $connection        = config(Database::class)->tests;
        $restoreConnection = array_replace($connection, ['hostname' => $restoreHost, 'database' => 'ospos_restore']);
        $restore           = Database::connect($restoreConnection, false);
        $this->assertSame([], $restore->listTables(), 'Restore target must be empty.');

        $itemId = $this->createTestItem();
        $name   = "Vở 'kiểm thử' \\ sao lưu";
        $this->assertTrue(model(Item::class)->update($itemId, ['name' => $name]));
        $this->assertTrue(model(Inventory::class)->adjustQuantity($itemId, 1, 1, 10, 'CR011 restore verification'));
        $before = $this->db->table('inventory')->countAllResults();
        $path   = (new DatabaseBackup())->create();

        try {
            $this->assertSame(0600, fileperms($path) & 0777);
            $compressed = file_get_contents($path);
            $sql        = gzdecode($compressed);
            $this->assertNotFalse($sql);
            $this->assertStringContainsString('CREATE TABLE', $sql);
            $this->assertStringNotContainsString('CREATE DATABASE', $sql);
            $this->assertSame(10.0, $this->getItemQuantity($itemId, 1));
            $this->assertSame($before, $this->db->table('inventory')->countAllResults());

            $errors  = tempnam(sys_get_temp_dir(), 'ospos_restore_error_');
            $pipes   = [];
            $process = proc_open(
                [
                    // The disposable Docker test server has no TLS configured.
                    'mariadb', '--skip-ssl', '--host=' . $restoreHost, '--user=' . $connection['username'],
                    '--default-character-set=utf8mb4', '--database=ospos_restore',
                ],
                [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', $errors, 'w']],
                $pipes,
                null,
                array_merge(getenv(), ['MYSQL_PWD' => $connection['password']]),
            );
            $input = gzopen($path, 'rb');
            stream_copy_to_stream($input, $pipes[0]);
            gzclose($input);
            fclose($pipes[0]);
            $exitCode     = proc_close($process);
            $restoreError = file_get_contents($errors);
            unlink($errors);
            $this->assertSame(0, $exitCode, 'Restoring the backup must succeed. ' . $restoreError);

            $sourceTables = $this->db->listTables(false);
            $restore->resetDataCache();
            $restoredTables = $restore->listTables(false);
            sort($sourceTables);
            sort($restoredTables);
            $this->assertSame($sourceTables, $restoredTables);

            foreach ($sourceTables as $table) {
                $quoted = $this->db->escapeIdentifiers($table);
                $this->assertSame(
                    $this->db->query('SHOW CREATE TABLE ' . $quoted)->getRowArray()['Create Table'],
                    $restore->query('SHOW CREATE TABLE ' . $quoted)->getRowArray()['Create Table'],
                    $table . ' schema',
                );
                $sourceRows   = array_map('serialize', $this->db->table($table)->get()->getResultArray());
                $restoredRows = array_map('serialize', $restore->table($table)->get()->getResultArray());
                sort($sourceRows);
                sort($restoredRows);
                $this->assertSame($sourceRows, $restoredRows, $table . ' data');
            }
            $this->assertSame($name, $restore->table('items')->where('item_id', $itemId)->get()->getRow()->name);
            $this->assertSame(10.0, (float) $restore->table('item_quantities')->where('item_id', $itemId)->get()->getRow()->quantity);
            $this->assertSame('CR011 restore verification', $restore->table('inventory')->where('trans_items', $itemId)->get()->getRow()->trans_comment);
        } finally {
            unlink($path);
            $restore->close();
        }
    }

    public function testCreate_RejectsNonTransactionalTables(): void
    {
        $this->db->query('CREATE TABLE cr011_non_transactional (id INT) ENGINE=MyISAM');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('InnoDB');
            (new DatabaseBackup())->create();
        } finally {
            $this->db->query('DROP TABLE cr011_non_transactional');
        }
    }

    public function testCreate_RemovesPartialFilesWhenExportFails(): void
    {
        $before = glob(sys_get_temp_dir() . '/ospos_*');

        try {
            (new DatabaseBackup(binary: '/bin/false'))->create();
            $this->fail('Failed export must not produce a downloadable backup.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('export process failed', $exception->getMessage());
        }
        $this->assertSame($before, glob(sys_get_temp_dir() . '/ospos_*'));
    }

    public function testCreate_RemovesPartialFilesWhenTimeoutExpires(): void
    {
        $before = glob(sys_get_temp_dir() . '/ospos_*');

        try {
            (new DatabaseBackup(timeoutSeconds: 0))->create();
            $this->fail('Timed out export must not produce a downloadable backup.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('timed out', $exception->getMessage());
        }
        $this->assertSame($before, glob(sys_get_temp_dir() . '/ospos_*'));
    }
}
