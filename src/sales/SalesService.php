<?php
declare(strict_types=1);

namespace App\Sales;

use App\Inventory\InventoryService;
use App\Shared\Database;
use InvalidArgumentException;
use PDO;

final class SalesService
{
    public function __construct(
        private readonly SalesRepository $repository,
        private readonly InventoryService $inventory,
        private readonly PDO $pdo
    ) {
    }

    public function recordSale(array $lines): int
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Agrega al menos un producto a la venta.');
        }

        $normalizedLines = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new InvalidArgumentException('Una línea de venta no es válida.');
            }

            $productId = $this->positiveInteger($line['productId'] ?? null, 'producto');
            $quantity = $this->positiveInteger($line['quantity'] ?? null, 'cantidad');
            $allocations = $line['lotAllocations'] ?? null;
            if (!is_array($allocations) || $allocations === []) {
                throw new InvalidArgumentException('Asigna la mercancía de cada producto a uno o más lotes.');
            }

            $mergedAllocations = [];
            $allocatedQuantity = 0;
            foreach ($allocations as $allocation) {
                if (!is_array($allocation)) {
                    throw new InvalidArgumentException('Una asignación de lote no es válida.');
                }

                $lotId = $this->positiveInteger($allocation['lotId'] ?? null, 'lote');
                $allocated = $this->positiveInteger($allocation['quantity'] ?? null, 'cantidad asignada');
                $allocatedQuantity = $this->safeAdd($allocatedQuantity, $allocated);
                $mergedAllocations[$lotId] = $this->safeAdd($mergedAllocations[$lotId] ?? 0, $allocated);
            }

            if ($allocatedQuantity !== $quantity) {
                throw new InvalidArgumentException('La suma de las unidades asignadas a lotes debe coincidir con la cantidad vendida.');
            }

            $normalizedLines[] = [
                'productId' => $productId,
                'quantity' => $quantity,
                'lotAllocations' => $mergedAllocations,
            ];
        }

        return Database::transaction($this->pdo, function () use ($normalizedLines): int {
            $totalMinor = 0;
            foreach ($normalizedLines as &$line) {
                $product = $this->inventory->findProduct($line['productId']);
                if ($product === null) {
                    throw new InvalidArgumentException('No se encontró uno de los productos seleccionados.');
                }

                $unitPriceMinor = (int) $product['price_minor'];
                if ($unitPriceMinor < 1) {
                    throw new InvalidArgumentException('Define un precio de venta mayor que cero para cada producto.');
                }
                if ($unitPriceMinor > intdiv(PHP_INT_MAX, $line['quantity'])) {
                    throw new InvalidArgumentException('El importe de la línea excede el máximo permitido.');
                }

                $lineTotalMinor = $unitPriceMinor * $line['quantity'];
                $totalMinor = $this->safeAdd($totalMinor, $lineTotalMinor);
                $line['unitPriceMinor'] = $unitPriceMinor;
                $line['lineTotalMinor'] = $lineTotalMinor;
            }
            unset($line);

            $saleId = $this->repository->createSale($totalMinor);
            foreach ($normalizedLines as $line) {
                $saleLineId = $this->repository->createLine(
                    $saleId,
                    $line['productId'],
                    $line['quantity'],
                    $line['unitPriceMinor'],
                    $line['lineTotalMinor']
                );

                foreach ($line['lotAllocations'] as $lotId => $quantity) {
                    $this->inventory->allocateForSale($line['productId'], $lotId, $quantity);
                    $this->repository->createLotAllocation($saleLineId, $lotId, $quantity);
                }
            }

            return $saleId;
        });
    }

    public function listSales(): array
    {
        return $this->repository->listSales();
    }

    private function positiveInteger(mixed $value, string $label): int
    {
        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException('El ' . $label . ' debe ser un entero positivo.');
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1) {
            throw new InvalidArgumentException('El ' . $label . ' debe ser un entero positivo.');
        }

        return $integer;
    }

    private function safeAdd(int $left, int $right): int
    {
        if ($right > PHP_INT_MAX - $left) {
            throw new InvalidArgumentException('El importe total excede el máximo permitido.');
        }

        return $left + $right;
    }
}