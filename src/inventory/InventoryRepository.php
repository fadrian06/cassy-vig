<?php
declare(strict_types=1);

namespace App\Inventory;

use PDO;

final class InventoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createProduct(string $name, string $category, int $priceMinor): int
    {
        $statement = $this->pdo->prepare('INSERT INTO products (name, category, price_minor) VALUES (:name, :category, :price_minor)');
        $statement->execute(['name' => $name, 'category' => $category, 'price_minor' => $priceMinor]);

        return (int) $this->pdo->lastInsertId();
    }

    public function productExists(int $productId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM products WHERE id = :id');
        $statement->execute(['id' => $productId]);

        return $statement->fetchColumn() !== false;
    }

    public function findProduct(int $productId): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name, category, price_minor FROM products WHERE id = :id');
        $statement->execute(['id' => $productId]);
        $product = $statement->fetch();

        return $product === false ? null : $product;
    }

    public function updateProductPrice(int $productId, int $priceMinor): void
    {
        $statement = $this->pdo->prepare('UPDATE products SET price_minor = :price_minor, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute(['price_minor' => $priceMinor, 'id' => $productId]);

        if ($statement->rowCount() !== 1) {
            throw new \DomainException('No se encontró el producto.');
        }
    }

    public function listProducts(): array
    {
        return $this->pdo->query(<<<'SQL'
            SELECT p.id, p.name, p.category, p.price_minor,
                COALESCE(SUM(l.quantity_available), 0) AS merchandise_available
            FROM products p
            LEFT JOIN lots l ON l.product_id = p.id
            GROUP BY p.id
            ORDER BY p.name COLLATE NOCASE, p.id
            SQL)->fetchAll();
    }

    public function createLot(int $productId, int $quantityReceived, string $receivedAt, ?string $note): int
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO lots (product_id, quantity_received, quantity_available, received_at, note)
            VALUES (:product_id, :quantity_received, :quantity_available, :received_at, :note)
            SQL);
        $statement->execute([
            'product_id' => $productId,
            'quantity_received' => $quantityReceived,
            'quantity_available' => $quantityReceived,
            'received_at' => $receivedAt,
            'note' => $note,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findLot(int $lotId): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM lots WHERE id = :id');
        $statement->execute(['id' => $lotId]);
        $lot = $statement->fetch();

        return $lot === false ? null : $lot;
    }

    public function listLots(): array
    {
        return $this->pdo->query(<<<'SQL'
            SELECT l.id, l.product_id, p.name AS product_name, p.category,
                l.quantity_received, l.quantity_available, l.quantity_sold, l.quantity_removed,
                l.received_at, l.note
            FROM lots l
            JOIN products p ON p.id = l.product_id
            ORDER BY l.received_at DESC, l.id DESC
            SQL)->fetchAll();
    }

    public function updateLot(
        int $lotId,
        int $productId,
        int $quantityReceived,
        int $quantityAvailable,
        string $receivedAt,
        ?string $note
    ): void {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE lots
            SET product_id = :product_id,
                quantity_received = :quantity_received,
                quantity_available = :quantity_available,
                received_at = :received_at,
                note = :note,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            SQL);
        $statement->execute([
            'product_id' => $productId,
            'quantity_received' => $quantityReceived,
            'quantity_available' => $quantityAvailable,
            'received_at' => $receivedAt,
            'note' => $note,
            'id' => $lotId,
        ]);
    }

    public function decreaseAvailableAndRecordRemoval(int $lotId, int $quantity, string $reason, string $removedAt): void
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE lots
            SET quantity_available = quantity_available - :quantity,
                quantity_removed = quantity_removed + :quantity,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND quantity_available >= :minimum_available
            SQL);
        $statement->execute([
            'quantity' => $quantity,
            'minimum_available' => $quantity,
            'id' => $lotId,
        ]);

        if ($statement->rowCount() !== 1) {
            throw new \DomainException('La cantidad solicitada supera la mercancía aún disponible del lote.');
        }

        $statement = $this->pdo->prepare(<<<'SQL'
            INSERT INTO merchandise_removals (lot_id, quantity, reason, removed_at)
            VALUES (:lot_id, :quantity, :reason, :removed_at)
            SQL);
        $statement->execute([
            'lot_id' => $lotId,
            'quantity' => $quantity,
            'reason' => $reason,
            'removed_at' => $removedAt,
        ]);
    }

    public function decreaseAvailableForSale(int $lotId, int $productId, int $quantity): void
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE lots
            SET quantity_available = quantity_available - :quantity,
                quantity_sold = quantity_sold + :quantity,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id AND product_id = :product_id AND quantity_available >= :minimum_available
            SQL);
        $statement->execute([
            'quantity' => $quantity,
            'minimum_available' => $quantity,
            'id' => $lotId,
            'product_id' => $productId,
        ]);

        if ($statement->rowCount() !== 1) {
            throw new \DomainException('El lote no corresponde al producto o no tiene suficiente mercancía aún disponible.');
        }
    }

    public function listRemovals(): array
    {
        return $this->pdo->query(<<<'SQL'
            SELECT r.id, r.lot_id, r.quantity, r.reason, r.removed_at,
                p.name AS product_name, p.category
            FROM merchandise_removals r
            JOIN lots l ON l.id = r.lot_id
            JOIN products p ON p.id = l.product_id
            ORDER BY r.removed_at DESC, r.id DESC
            SQL)->fetchAll();
    }
}