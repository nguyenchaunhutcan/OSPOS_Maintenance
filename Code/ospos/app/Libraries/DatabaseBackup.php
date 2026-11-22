<?php

namespace App\Libraries;

use Config\Database;
use RuntimeException;

class DatabaseBackup
{
    private array $connection;

    public function __construct(?array $connection = null, private string $binary = 'mariadb-dump', private int $timeoutSeconds = 120)
    {
        $configuration    = config(Database::class);
        $this->connection = $connection ?? $configuration->{$configuration->defaultGroup};
    }

    public function create(): string
    {
        $database         = Database::connect($this->connection, false);
        $nonTransactional = $database->query(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'",
            [$this->connection['database']],
        )->getRow()->total;
        $database->close();
        if ((int) $nonTransactional !== 0) {
            throw new RuntimeException('Consistent backup requires InnoDB tables.');
        }

        $outputPath = tempnam(sys_get_temp_dir(), 'ospos_backup_');
        $errorPath  = tempnam(sys_get_temp_dir(), 'ospos_dump_error_');
        if ($outputPath === false || $errorPath === false) {
            if ($outputPath !== false) {
                unlink($outputPath);
            }
            if ($errorPath !== false) {
                unlink($errorPath);
            }

            throw new RuntimeException('Could not allocate backup files.');
        }

        $process    = null;
        $compressed = null;
        $pipes      = [];
        $complete   = false;

        try {
            // Passwords stay in the child environment rather than command-line arguments.
            $environment = array_merge(getenv(), ['MYSQL_PWD' => (string) $this->connection['password']]);
            $process     = proc_open([
                $this->binary,
                '--host=' . $this->connection['hostname'],
                '--port=' . ($this->connection['port'] ?? 3306),
                '--user=' . $this->connection['username'],
                '--single-transaction', '--skip-lock-tables', '--quick', '--hex-blob',
                '--routines', '--events', '--triggers',
                '--default-character-set=utf8mb4',
                '--', $this->connection['database'],
            ], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorPath, 'w']], $pipes, null, $environment);
            if (! is_resource($process)) {
                throw new RuntimeException('Could not start the backup process.');
            }
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            $compressed = gzopen($outputPath, 'wb6');
            if ($compressed === false) {
                throw new RuntimeException('Could not create the compressed backup.');
            }
            $deadline = microtime(true) + $this->timeoutSeconds;

            while (! feof($pipes[1])) {
                if (microtime(true) >= $deadline) {
                    throw new RuntimeException('Database backup timed out.');
                }
                $read   = [$pipes[1]];
                $write  = null;
                $except = null;
                if (stream_select($read, $write, $except, 1) === false) {
                    throw new RuntimeException('Could not read the backup process.');
                }
                if ($read === []) {
                    continue;
                }
                $chunk = fread($pipes[1], 65536);
                if ($chunk === false || gzwrite($compressed, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('Could not write the compressed backup.');
                }
            }
            fclose($pipes[1]);
            $exitCode = proc_close($process);
            $process  = null;
            if ($exitCode !== 0) {
                throw new RuntimeException('The database export process failed.');
            }
            if (! gzclose($compressed)) {
                throw new RuntimeException('Could not finish the compressed backup.');
            }
            $compressed = null;
            $complete   = true;

            return $outputPath;
        } finally {
            if (is_resource($process)) {
                proc_terminate($process);

                foreach ($pipes as $pipe) {
                    if (is_resource($pipe)) {
                        fclose($pipe);
                    }
                }
                proc_close($process);
            }
            if (is_resource($compressed)) {
                gzclose($compressed);
            }
            unlink($errorPath);
            if (! $complete) {
                unlink($outputPath);
            }
        }
    }
}
