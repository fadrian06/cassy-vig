<?php
declare(strict_types=1);

namespace App\Sales;

use PDO;

final class SalesRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createSale(int $totalMinor): int
    {
        $statement = $this->pdo->prepare('INSERT INTO sales (total_minor) VALUES (:total_minor)');
        $statement->execute(['total_minor' => $totalMinor]);

        return (int) $this->pdo->lastInsertId();
    }

    public function createLine(
        int $saleId,
        int $productId,
        int $quantity,
        int $unitPriceMinor,
        int $lineTotalMinor
    ): int {
        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO sale_lines (sale_id, product_id, quantity, unit_price_minor, line_total_minor)
            VALUES (:sale_id, :product_id, :quantity, :unit_price_minor, :line_total_minor)
            SQL);
        $statement->execute([
            'sale_id' => $saleId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price_minor' => $unitPriceMinor,
            'line_total_minor' => $lineTotalMinor,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function createLotAllocation(int $saleLineId, int $lotId, int $quantity): void
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO sale_lot_allocations (sale_line_id, lot_id, quantity)
            VALUES (:sale_line_id, :lot_id, :quantity)
            SQL);
        $statement->execute([
            'sale_line_id' => $saleLineId,
            'lot_id' => $lotId,
            'quantity' => $quantity,
        ]);
    }

    public function listSales(): array
    {
        $statement = $this->pdo->query(<<<'SQL'
            SELECT s.id AS sale_id, s.total_minor, s.created_at,
                sl.id AS line_id, sl.quantity, sl.unit_price_minor, sl.line_total_minor,
                p.name AS product_name, p.category,
                a.id AS allocation_id, a.lot_id, a.quantity AS allocated_quantity
            FROM sales s
            LEFT JOIN sale_lines sl ON sl.sale_id = s.id
            LEFT JOIN products p ON p.id = sl.product_id
            LEFT JOIN sale_lot_allocations a ON a.sale_line_id = sl.id
            ORDER BY s.created_at DESC, s.id DESC, sl.id, a.id
            SQL);

        $sales = [];
        foreach ($statement->fetchAll() as $row) {
            $saleId = (int) $row['sale_id'];
            if (!isset($sales[$saleId])) {
                $sales[$saleId] = [
                    'id' => $saleId,
                    'total_minor' => (int) $row['total_minor'],
                    'created_at' => $row['created_at'],
                    'lines' => [],
                ];
            }

            if ($row['line_id'] === null) {
                continue;
            }

            $lineId = (int) $row['line_id'];
            if (!isset($sales[$saleId]['lines'][$lineId])) {
                $sales[$saleId]['lines'][$lineId] = [
                    'product_name' => $row['product_name'],
                    'category' => $row['category'],
                    'quantity' => (int) $row['quantity'],
                    'unit_price_minor' => (int) $row['unit_price_minor'],
                    'line_total_minor' => (int) $row['line_total_minor'],
                    'allocations' => [],
                ];
            }

            if ($row['allocation_id'] !== null) {
                $sales[$saleId]['lines'][$lineId]['allocations'][] = [
                    'lot_id' => (int) $row['lot_id'],
                    'quantity' => (int) $row['allocated_quantity'],
                ];
            }
        }

        foreach ($sales as &$sale) {
            $sale['lines'] = array_values($sale['lines']);
        }
        unset($sale);

        return array_values($sales);
    }
}