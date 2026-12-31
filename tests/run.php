<?php
declare(strict_types=1);

use App\Inventory\InventoryRepository;
use App\Inventory\InventoryService;
use App\Sales\SalesRepository;
use App\Sales\SalesService;
use App\Shared\Database;

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'shared' . DIRECTORY_SEPARATOR . 'bootstrap.php';

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.');
    }
}

function assertThrows(string $exceptionClass, callable $operation, string $message): void
{
    try {
        $operation();
    } catch (Throwable $exception) {
        if ($exception instanceof $exceptionClass) {
            return;
        }

        throw new RuntimeException($message . ' Unexpected exception: ' . $exception::class, previous: $exception);
    }

    throw new RuntimeException($message . ' No exception was thrown.');
}

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$pdo = Database::connect(':memory:');
$repository = new InventoryRepository($pdo);
$inventory = new InventoryService($repository, $pdo);
$checks = 0;

foreach (['Ropa', 'Colonias', 'Joyería'] as $category) {
    $productId = $inventory->createProduct('Artículo ' . $category, $category, '8.00');
    $inventory->createLot($productId, 8, '2026-12-01', 'Recepción inicial');
    $checks++;
}

$lots = $inventory->listLots();
assertSameValue(3, count($lots), 'Se deben crear lotes para categorías distintas.');
assertSameValue(8, (int) $lots[0]['quantity_available'], 'El lote nuevo debe comenzar con toda su mercancía disponible.');
$checks += 2;

$productId = $inventory->createProduct('Camisa', 'Ropa', '20.00');
$lotId = $inventory->createLot($productId, 10, '2026-12-02', 'Primer lote');
$inventory->editLot($lotId, [
    'quantityReceived' => 14,
    'receivedAt' => '2026-12-03',
    'note' => 'Se anexaron unidades',
]);
$lot = $repository->findLot($lotId);
assertSameValue(14, (int) $lot['quantity_available'], 'Aumentar la cantidad total anexa mercancía al lote directamente.');
assertSameValue('2026-12-03', $lot['received_at'], 'La edición debe corregir los datos del lote.');
assertSameValue(0, count($inventory->listRemovals()), 'La edición directa no debe crear un retiro.');
$checks += 3;

$inventory->removeMerchandise($lotId, 3, 'Regalos', '2026-12-04');
$lot = $repository->findLot($lotId);
$removals = $inventory->listRemovals();
assertSameValue(11, (int) $lot['quantity_available'], 'El retiro debe reducir la mercancía aún disponible.');
assertSameValue(3, (int) $removals[0]['quantity'], 'El historial debe conservar la cantidad retirada.');
assertSameValue('Regalos', $removals[0]['reason'], 'El historial debe conservar el motivo.');
assertSameValue('2026-12-04', $removals[0]['removed_at'], 'El historial debe conservar la fecha.');
$checks += 4;

assertThrows(DomainException::class, fn () => $inventory->removeMerchandise($lotId, 12, 'Regalos', '2026-12-05'), 'No se debe retirar más de lo disponible.');
$lotAfterFailedRemoval = $repository->findLot($lotId);
assertSameValue(11, (int) $lotAfterFailedRemoval['quantity_available'], 'Un retiro rechazado no debe cambiar la cantidad.');
assertSameValue(1, count($inventory->listRemovals()), 'Un retiro rechazado no debe guardar un movimiento parcial.');
$checks += 3;

$pdo->prepare('UPDATE lots SET quantity_available = 9, quantity_sold = 2 WHERE id = :id')->execute(['id' => $lotId]);
assertThrows(InvalidArgumentException::class, fn () => $inventory->editLot($lotId, ['quantityReceived' => 4]), 'No se debe corregir la cantidad por debajo de lo vendido y retirado.');
$lotAfterInvalidEdit = $repository->findLot($lotId);
assertSameValue(14, (int) $lotAfterInvalidEdit['quantity_received'], 'La edición inválida debe dejar el lote intacto.');
assertSameValue(9, (int) $lotAfterInvalidEdit['quantity_available'], 'La edición inválida debe conservar la disponibilidad.');
$checks += 3;

assertThrows(InvalidArgumentException::class, fn () => $inventory->createLot($productId, 0, '2026-12-01'), 'La cantidad recibida debe ser positiva.');
assertThrows(InvalidArgumentException::class, fn () => $inventory->createLot($productId, 2, '2026-02-30'), 'La fecha debe ser válida.');
$checks += 2;

$salesRepository = new SalesRepository($pdo);
$sales = new SalesService($salesRepository, $inventory, $pdo);
$perfumeId = $inventory->createProduct('Colonia', 'Colonias', '12.50');
$firstLotId = $inventory->createLot($perfumeId, 4, '2026-12-10');
$secondLotId = $inventory->createLot($perfumeId, 5, '2026-12-11');
$saleId = $sales->recordSale([[
    'productId' => $perfumeId,
    'quantity' => 5,
    'lotAllocations' => [
        ['lotId' => $firstLotId, 'quantity' => 2],
        ['lotId' => $secondLotId, 'quantity' => 3],
    ],
]]);
$sale = $sales->listSales()[0];
assertSameValue($saleId, $sale['id'], 'La venta registrada debe aparecer en su consulta operativa.');
assertSameValue(6250, $sale['total_minor'], 'El importe se calcula como precio vigente por cantidad, sin descuentos.');
assertSameValue(1250, $sale['lines'][0]['unit_price_minor'], 'La venta conserva el precio aplicado al registrarse.');
assertSameValue(2, count($sale['lines'][0]['allocations']), 'La venta conserva la asignación manual a ambos lotes.');
assertSameValue(2, (int) $repository->findLot($firstLotId)['quantity_available'], 'La venta reduce la disponibilidad del primer lote.');
assertSameValue(2, (int) $repository->findLot($secondLotId)['quantity_available'], 'La venta reduce la disponibilidad del segundo lote.');
$checks += 6;

$inventory->updateProductPrice($perfumeId, '14.00');
$saleAfterPriceChange = $sales->listSales()[0];
assertSameValue(1250, $saleAfterPriceChange['lines'][0]['unit_price_minor'], 'Cambiar el precio del producto no altera el precio histórico de la venta.');
assertSameValue(6250, $saleAfterPriceChange['total_minor'], 'Cambiar el precio del producto no altera el total histórico.');
$checks += 2;

$saleCountBeforeFailure = count($sales->listSales());
assertThrows(DomainException::class, fn () => $sales->recordSale([[
    'productId' => $perfumeId,
    'quantity' => 5,
    'lotAllocations' => [
        ['lotId' => $secondLotId, 'quantity' => 2],
        ['lotId' => $firstLotId, 'quantity' => 3],
    ],
]]), 'Una asignación que excede un lote debe rechazarse.');
assertSameValue($saleCountBeforeFailure, count($sales->listSales()), 'Una venta fallida no debe persistir cabecera ni líneas.');
assertSameValue(2, (int) $repository->findLot($secondLotId)['quantity_available'], 'El fallo no debe dejar un descuento parcial en el primer lote.');
assertSameValue(2, (int) $repository->findLot($firstLotId)['quantity_available'], 'El lote insuficiente debe conservar su disponibilidad.');
$checks += 4;

assertThrows(InvalidArgumentException::class, fn () => $sales->recordSale([[
    'productId' => $perfumeId,
    'quantity' => 2,
    'lotAllocations' => [['lotId' => $firstLotId, 'quantity' => 1]],
]]), 'Las cantidades asignadas deben sumar las unidades vendidas.');
assertThrows(InvalidArgumentException::class, fn () => $inventory->updateProductPrice($perfumeId, '0.001'), 'El precio no debe aceptar más de dos decimales.');
$checks += 2;

$products = $inventory->listProducts();
$lots = $inventory->listLots();
$saleHistory = $sales->listSales();
$csrfToken = 'test-token';
ob_start();
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'apps' . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'sales.php';
$saleView = (string) ob_get_clean();
if (!str_contains($saleView, 'Asignación manual a lotes')
    || !str_contains($saleView, 'data-price="14.00"')
    || !str_contains($saleView, '12.50')) {
    throw new RuntimeException('La pantalla de ventas debe mostrar asignación manual, precio vigente y precio histórico.');
}
$checks++;

printf("OK: %d comprobaciones de inventario y ventas completadas.\n", $checks);