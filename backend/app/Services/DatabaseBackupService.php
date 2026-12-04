<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Daily database backup.
 *
 * Dumps the whole MySQL database (tables, data, views, triggers) into one
 * dated .sql file in storage/app/backups, then deletes every older backup
 * file in that folder so exactly one backup file remains. The new file is
 * written to a temporary name first and only renamed into place after the
 * dump is verified complete, so a failed run never destroys the last good
 * backup.
 */
class DatabaseBackupService
{
    /**
     * @return array{path: string, bytes: int, tables: int, removed: array<int, string>}
     */
    public function run(?string $date = null): array
    {
        $date = $date ?: now()->format('Y-m-d');
        $directory = storage_path('app/backups');

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new \RuntimeException("Cannot create backup directory: {$directory}");
        }

        $finalPath = $directory . DIRECTORY_SEPARATOR . "database-{$date}.sql";
        $tempPath = $finalPath . '.tmp';

        $pdo = DB::connection()->getPdo();
        $database = DB::connection()->getDatabaseName();

        $handle = fopen($tempPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Cannot open temporary backup file: {$tempPath}");
        }

        try {
            fwrite($handle, "-- WECONS database backup\n");
            fwrite($handle, '-- Generated: ' . now()->toDateTimeString() . " (Asia/Ho_Chi_Minh)\n");
            fwrite($handle, "-- Database: {$database}\n\n");
            fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = [];
            $views = [];
            foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $row) {
                if (($row[1] ?? '') === 'VIEW') {
                    $views[] = $row[0];
                } else {
                    $tables[] = $row[0];
                }
            }

            foreach ($tables as $table) {
                $this->dumpTable($pdo, $handle, $table);
            }

            foreach ($views as $view) {
                $create = $pdo->query("SHOW CREATE VIEW `{$view}`")->fetch(PDO::FETCH_NUM);
                if (! empty($create[1])) {
                    fwrite($handle, "DROP VIEW IF EXISTS `{$view}`;\n{$create[1]};\n\n");
                }
            }

            $this->dumpTriggers($pdo, $handle);

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n\n");
            fwrite($handle, '-- Dump completed on ' . now()->toDateTimeString() . "\n");
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($tempPath);
            throw $e;
        }

        fclose($handle);

        $bytes = filesize($tempPath) ?: 0;
        $tail = $bytes > 0 ? file_get_contents($tempPath, false, null, max(0, $bytes - 200)) : '';
        if ($bytes === 0 || ! str_contains((string) $tail, 'Dump completed')) {
            @unlink($tempPath);
            throw new \RuntimeException('Backup verification failed: dump file is empty or incomplete.');
        }

        rename($tempPath, $finalPath);

        $removed = [];
        foreach (glob($directory . DIRECTORY_SEPARATOR . 'database-*.sql') ?: [] as $file) {
            if ($file !== $finalPath && @unlink($file)) {
                $removed[] = basename($file);
            }
        }

        return [
            'path' => $finalPath,
            'bytes' => $bytes,
            'tables' => count($tables),
            'removed' => $removed,
        ];
    }

    /**
     * @param  resource  $handle
     */
    private function dumpTable(PDO $pdo, $handle, string $table): void
    {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        if (empty($create[1])) {
            return;
        }

        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$create[1]};\n\n");

        $binaryColumns = [];
        foreach ($pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC) as $column) {
            if (preg_match('/blob|binary/i', (string) ($column['Type'] ?? ''))) {
                $binaryColumns[$column['Field']] = true;
            }
        }

        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $statement = $pdo->query("SELECT * FROM `{$table}`");
            $tuples = [];
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $values = [];
                foreach ($row as $column => $value) {
                    $values[] = $this->escapeValue($pdo, $value, isset($binaryColumns[$column]));
                }
                $tuples[] = '(' . implode(', ', $values) . ')';
                if (count($tuples) >= 200) {
                    fwrite($handle, "INSERT INTO `{$table}` VALUES\n" . implode(",\n", $tuples) . ";\n");
                    $tuples = [];
                }
            }
            if ($tuples) {
                fwrite($handle, "INSERT INTO `{$table}` VALUES\n" . implode(",\n", $tuples) . ";\n");
            }
            $statement->closeCursor();
        } finally {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }

        fwrite($handle, "\n");
    }

    /**
     * @param  resource  $handle
     */
    private function dumpTriggers(PDO $pdo, $handle): void
    {
        try {
            $triggers = $pdo->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) {
            return; // Triggers are best effort (may need extra privileges).
        }

        foreach ($triggers as $trigger) {
            try {
                $create = $pdo->query("SHOW CREATE TRIGGER `{$trigger['Trigger']}`")->fetch(PDO::FETCH_NUM);
                if (! empty($create[2])) {
                    fwrite($handle, "DROP TRIGGER IF EXISTS `{$trigger['Trigger']}`;\n");
                    fwrite($handle, "DELIMITER ;;\n{$create[2]} ;;\nDELIMITER ;\n\n");
                }
            } catch (\Throwable) {
                // Skip triggers that cannot be read.
            }
        }
    }

    private function escapeValue(PDO $pdo, mixed $value, bool $isBinary): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if ($isBinary && $value !== '') {
            return "X'" . bin2hex((string) $value) . "'";
        }

        return $pdo->quote((string) $value);
    }
}
