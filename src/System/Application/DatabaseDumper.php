<?php

declare(strict_types=1);

namespace App\System\Application;

use Doctrine\DBAL\Connection;

/**
 * Pure-PHP MySQL/MariaDB dump (no mysqldump binary needed on shared hosting).
 * Binary columns are written as hex literals; rows are read in chunks.
 */
final readonly class DatabaseDumper
{
    private const int CHUNK = 500;
    /** Tables whose content is transient and not worth restoring. */
    private const array STRUCTURE_ONLY = ['messenger_messages', 'cache_items', 'sessions'];

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param resource $out
     */
    public function dump($out): void
    {
        $database = (string) $this->connection->fetchOne('SELECT DATABASE()');
        fwrite($out, "-- SymfoStore database dump\n-- Database: {$database}\n-- Created: ".date(\DATE_ATOM)."\n\n");
        fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

        /** @var list<string> $tables */
        $tables = $this->connection->fetchFirstColumn("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME");
        foreach ($tables as $table) {
            $quoted = $this->connection->quoteSingleIdentifier($table);
            $create = $this->connection->fetchAssociative('SHOW CREATE TABLE '.$quoted);
            fwrite($out, "DROP TABLE IF EXISTS {$quoted};\n".($create['Create Table'] ?? '').";\n\n");
            if (\in_array($table, self::STRUCTURE_ONLY, true)) {
                continue;
            }
            $this->dumpRows($out, $table);
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n");
    }

    /**
     * @param resource $out
     */
    private function dumpRows($out, string $table): void
    {
        /** @var list<array{COLUMN_NAME: string, DATA_TYPE: string}> $columns */
        $columns = $this->connection->fetchAllAssociative(
            'SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$table],
        );
        $binary = [];
        foreach ($columns as $column) {
            $binary[$column['COLUMN_NAME']] = \in_array(strtolower($column['DATA_TYPE']), ['binary', 'varbinary', 'blob', 'tinyblob', 'mediumblob', 'longblob'], true);
        }
        $quoted = $this->connection->quoteSingleIdentifier($table);
        $columnList = implode(', ', array_map($this->connection->quoteSingleIdentifier(...), array_keys($binary)));
        $primary = $this->connection->fetchFirstColumn(
            "SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = 'PRIMARY' ORDER BY ORDINAL_POSITION",
            [$table],
        );
        $order = [] === $primary ? '' : ' ORDER BY '.implode(', ', array_map(fn (mixed $c): string => $this->connection->quoteSingleIdentifier((string) $c), $primary));

        for ($offset = 0;; $offset += self::CHUNK) {
            $rows = $this->connection->fetchAllAssociative(\sprintf('SELECT * FROM %s%s LIMIT %d OFFSET %d', $quoted, $order, self::CHUNK, $offset));
            if ([] === $rows) {
                break;
            }
            $values = [];
            foreach ($rows as $row) {
                $cells = [];
                foreach ($row as $name => $value) {
                    $cells[] = match (true) {
                        null === $value => 'NULL',
                        $binary[$name] ?? false => '' === $value ? "''" : '0x'.bin2hex((string) $value),
                        \is_int($value), \is_float($value) => (string) $value,
                        default => $this->connection->quote((string) $value),
                    };
                }
                $values[] = '('.implode(', ', $cells).')';
            }
            fwrite($out, "INSERT INTO {$quoted} ({$columnList}) VALUES\n".implode(",\n", $values).";\n");
            if (\count($rows) < self::CHUNK) {
                break;
            }
        }
        fwrite($out, "\n");
    }
}
