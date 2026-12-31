<?php
declare(strict_types=1);

namespace App\Shared;

use PDO;
use Throwable;

final class Database
{
    public static function connect(?string $path = null): PDO
    {
        $path ??= getenv('APP_DB_PATH') ?: dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'admin.sqlite';

        if ($path !== ':memory:') {
            $directory = dirname($path);
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new \RuntimeException('No se pudo crear el directorio de datos.');
            }
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        self::initializeSchema($pdo);

        return $pdo;
    }

    public static function transaction(PDO $pdo, callable $operation): mixed
    {
        $pdo->exec('BEGIN IMMEDIATE TRANSACTION');

        try {
            $result = $operation();
            $pdo->exec('COMMIT');

            return $result;
        } catch (Throwable $exception) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable) {
            }

            throw $exception;
        }
    }

    private static function initializeSchema(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                category TEXT NOT NULL,
                price_minor INTEGER NOT NULL DEFAULT 0 CHECK (price_minor >= 0),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CHECK (length(trim(name)) > 0),
                CHECK (length(trim(category)) > 0)
            )
            SQL);

        $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('price_minor', $productColumns, true)) {
            $pdo->exec('ALTER TABLE products ADD COLUMN price_minor INTEGER NOT NULL DEFAULT 0 CHECK (price_minor >= 0)');
        }

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS lots (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
                quantity_received INTEGER NOT NULL CHECK (quantity_received > 0),
                quantity_available INTEGER NOT NULL CHECK (quantity_available >= 0),
                quantity_sold INTEGER NOT NULL DEFAULT 0 CHECK (quantity_sold >= 0),
                quantity_removed INTEGER NOT NULL DEFAULT 0 CHECK (quantity_removed >= 0),
                received_at TEXT NOT NULL,
                note TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CHECK (quantity_received = quantity_available + quantity_sold + quantity_removed)
            )
            SQL);

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS merchandise_removals (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                lot_id INTEGER NOT NULL REFERENCES lots(id) ON DELETE RESTRICT,
                quantity INTEGER NOT NULL CHECK (quantity > 0),
                reason TEXT NOT NULL CHECK (length(trim(reason)) > 0),
                removed_at TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
            SQL);

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS sales (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                total_minor INTEGER NOT NULL CHECK (total_minor > 0),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
            SQL);

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS sale_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sale_id INTEGER NOT NULL REFERENCES sales(id) ON DELETE RESTRICT,
                product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
                quantity INTEGER NOT NULL CHECK (quantity > 0),
                unit_price_minor INTEGER NOT NULL CHECK (unit_price_minor > 0),
                line_total_minor INTEGER NOT NULL CHECK (line_total_minor > 0)
            )
            SQL);

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS sale_lot_allocations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sale_line_id INTEGER NOT NULL REFERENCES sale_lines(id) ON DELETE RESTRICT,
                lot_id INTEGER NOT NULL REFERENCES lots(id) ON DELETE RESTRICT,
                quantity INTEGER NOT NULL CHECK (quantity > 0)
            )
            SQL);

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_lots_product_id ON lots(product_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_removals_lot_id ON merchandise_removals(lot_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sale_lines_sale_id ON sale_lines(sale_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sale_allocations_line_id ON sale_lot_allocations(sale_line_id)');
    }
}