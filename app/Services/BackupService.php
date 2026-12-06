<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * RX-22 / RX-24: database backup as a plain .sql file (restorable with
 * phpMyAdmin, HeidiSQL or `mysql db < file.sql`). Written in PHP, so it
 * works on Laragon / shared hosting where mysqldump may not be on the PATH.
 */
class BackupService
{
    public function directory(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /** @return array<int, array{name: string, size: int, time: int}> newest first */
    public function list(): array
    {
        return collect(File::files($this->directory()))
            ->filter(fn ($f) => in_array($f->getExtension(), ['sql', 'gz'], true))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'time' => $f->getMTime()])
            ->sortByDesc('time')->values()->all();
    }

    public function path(string $name): string
    {
        $name = basename($name); // no directory traversal
        $path = $this->directory() . DIRECTORY_SEPARATOR . $name;
        if (! is_file($path)) {
            throw new RuntimeException('Backup not found.');
        }

        return $path;
    }

    public function create(): string
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('SQL backup is only available for MySQL / MariaDB.');
        }

        $file = $this->directory() . DIRECTORY_SEPARATOR . 'digital-rx-' . now()->format('Y-m-d_His') . '.sql.gz';
        $out = gzopen($file, 'wb6');
        $pdo = DB::connection()->getPdo();

        gzwrite($out, "-- Digital Rx backup\n-- Created: " . now()->toDateTimeString() . "\n\n"
            . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'));

        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `$table`");
            gzwrite($out, "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n");

            $stmt = $pdo->query("SELECT * FROM `$table`", \PDO::FETCH_ASSOC);
            $batch = [];
            $columns = null;
            while ($row = $stmt->fetch()) {
                $columns ??= '`' . implode('`, `', array_keys($row)) . '`';
                $batch[] = '(' . implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 200) {
                    gzwrite($out, "INSERT INTO `$table` ($columns) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($out, "INSERT INTO `$table` ($columns) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            gzwrite($out, "\n");
        }

        gzwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($out);

        return $file;
    }

    /** Delete backups older than $days days. Returns how many were removed. */
    public function prune(int $days): int
    {
        $limit = now()->subDays($days)->getTimestamp();
        $removed = 0;
        foreach ($this->list() as $b) {
            if ($b['time'] < $limit) {
                File::delete($this->directory() . DIRECTORY_SEPARATOR . $b['name']);
                $removed++;
            }
        }

        return $removed;
    }
}
