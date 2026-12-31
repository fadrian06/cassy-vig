<?php
declare(strict_types=1);

namespace App\Inventory;

use App\Shared\Database;
use App\Shared\Money;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

final class InventoryService
{
    public function __construct(
        private readonly InventoryRepository $repository,
        private readonly PDO $pdo
    ) {
    }

    public function createProduct(string $name, string $category, string $price): int
    {
        $name = $this->requiredText($name, 'El nombre del producto', 120);
        $category = $this->requiredText($category, 'La categoría', 80);
        $priceMinor = Money::parsePositive($price);

        return $this->repository->createProduct($name, $category, $priceMinor);
    }

    public function updateProductPrice(int $productId, string $price): void
    {
        $priceMinor = Money::parsePositive($price);
        if (!$this->repository->productExists($productId)) {
            throw new InvalidArgumentException('No se encontró el producto.');
        }

        $this->repository->updateProductPrice($productId, $priceMinor);
    }

    public function findProduct(int $productId): ?array
    {
        return $this->repository->findProduct($productId);
    }

    public function productExists(int $productId): bool
    {
        return $this->repository->productExists($productId);
    }

    public function allocateForSale(int $productId, int $lotId, int $quantity): void
    {
        $this->positiveQuantity($quantity);
        $lot = $this->repository->findLot($lotId);
        if ($lot === null) {
            throw new InvalidArgumentException('No se encontró el lote seleccionado.');
        }
        if ((int) $lot['product_id'] !== $productId) {
            throw new InvalidArgumentException('El lote seleccionado no pertenece al producto de la venta.');
        }

        $this->repository->decreaseAvailableForSale($lotId, $productId, $quantity);
    }

    public function listProducts(): array
    {
        return $this->repository->listProducts();
    }

    public function createLot(int $productId, int $quantityReceived, string $receivedAt, ?string $note = null): int
    {
        $this->positiveQuantity($quantityReceived);
        $this->validDate($receivedAt);
        $note = $this->optionalText($note, 500);

        if (!$this->repository->productExists($productId)) {
            throw new InvalidArgumentException('Selecciona un producto válido.');
        }

        return $this->repository->createLot($productId, $quantityReceived, $receivedAt, $note);
    }

    public function editLot(int $lotId, array $changes): void
    {
        Database::transaction($this->pdo, function () use ($lotId, $changes): void {
            $lot = $this->repository->findLot($lotId);
            if ($lot === null) {
                throw new InvalidArgumentException('No se encontró el lote.');
            }

            $productId = (int) ($changes['productId'] ?? $lot['product_id']);
            $quantityReceived = (int) ($changes['quantityReceived'] ?? $lot['quantity_received']);
            $receivedAt = (string) ($changes['receivedAt'] ?? $lot['received_at']);
            $note = array_key_exists('note', $changes)
                ? $this->optionalText($changes['note'], 500)
                : $lot['note'];

            $this->positiveQuantity($quantityReceived);
            $this->validDate($receivedAt);
            if (!$this->repository->productExists($productId)) {
                throw new InvalidArgumentException('Selecciona un producto válido.');
            }

            $alreadyAllocated = (int) $lot['quantity_sold'] + (int) $lot['quantity_removed'];
            if ($quantityReceived < $alreadyAllocated) {
                throw new InvalidArgumentException('La cantidad total no puede ser menor que las unidades vendidas y retiradas.');
            }

            $quantityAvailable = $quantityReceived - $alreadyAllocated;
            $this->repository->updateLot(
                $lotId,
                $productId,
                $quantityReceived,
                $quantityAvailable,
                $receivedAt,
                $note
            );
        });
    }

    public function removeMerchandise(int $lotId, int $quantity, string $reason, string $removedAt): void
    {
        $this->positiveQuantity($quantity);
        $reason = $this->requiredText($reason, 'El motivo', 500);
        $this->validDate($removedAt);

        Database::transaction($this->pdo, function () use ($lotId, $quantity, $reason, $removedAt): void {
            if ($this->repository->findLot($lotId) === null) {
                throw new InvalidArgumentException('No se encontró el lote.');
            }

            $this->repository->decreaseAvailableAndRecordRemoval($lotId, $quantity, $reason, $removedAt);
        });
    }

    public function listLots(): array
    {
        return $this->repository->listLots();
    }

    public function listRemovals(): array
    {
        return $this->repository->listRemovals();
    }

    private function positiveQuantity(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('La cantidad debe ser un número entero mayor que cero.');
        }
    }

    private function requiredText(string $value, string $label, int $maximumLength): string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException($label . ' es obligatorio y no debe exceder ' . $maximumLength . ' caracteres.');
        }

        return $value;
    }

    private function optionalText(?string $value, int $maximumLength): ?string
    {
        $value = trim((string) $value);
        if (mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException('La nota no debe exceder ' . $maximumLength . ' caracteres.');
        }

        return $value === '' ? null : $value;
    }

    private function validDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || $parsed->format('Y-m-d') !== $date
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('La fecha debe tener un valor válido en formato AAAA-MM-DD.');
        }
    }
}