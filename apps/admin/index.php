<?php
declare(strict_types=1);

use App\Inventory\InventoryRepository;
use App\Inventory\InventoryService;
use App\Sales\SalesRepository;
use App\Sales\SalesService;
use App\Shared\Database;

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'shared' . DIRECTORY_SEPARATOR . 'bootstrap.php';

session_start();
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validInteger(mixed $value): int
{
    if (!is_int($value) && !is_string($value)) {
        throw new \InvalidArgumentException('Ingresa una cantidad válida.');
    }

    $integer = filter_var($value, FILTER_VALIDATE_INT);
    if ($integer === false) {
        throw new \InvalidArgumentException('Ingresa una cantidad válida.');
    }

    return $integer;
}

function postedInteger(string $key): int
{
    return validInteger($_POST[$key] ?? null);
}

function redirectTo(string $page): never
{
    header('Location: ?page=' . rawurlencode($page), true, 303);
    exit;
}

$databaseError = null;
try {
    $pdo = Database::connect();
    $inventory = new InventoryService(new InventoryRepository($pdo), $pdo);
    $sales = new SalesService(new SalesRepository($pdo), $inventory, $pdo);
} catch (\Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    $databaseError = 'No se pudo abrir la base de datos. Revisa la configuración y los permisos de escritura.';
}

$page = (string) ($_GET['page'] ?? 'products');
if (!in_array($page, ['products', 'lots', 'withdrawals', 'sales'], true)) {
    $page = 'products';
}

$error = $databaseError;
if ($databaseError === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if (!hash_equals((string) $_SESSION['csrf_token'], $token)) {
            throw new \InvalidArgumentException('La solicitud expiró. Recarga la página e inténtalo otra vez.');
        }

        switch ((string) ($_POST['action'] ?? '')) {
            case 'create_product':
                $inventory->createProduct(
                    (string) ($_POST['name'] ?? ''),
                    (string) ($_POST['category'] ?? ''),
                    (string) ($_POST['price'] ?? '')
                );
                $_SESSION['flash'] = 'Producto creado.';
                redirectTo('products');

            case 'update_product_price':
                $inventory->updateProductPrice(postedInteger('product_id'), (string) ($_POST['price'] ?? ''));
                $_SESSION['flash'] = 'Precio del producto actualizado. Las ventas anteriores conservan su importe.';
                redirectTo('products');

            case 'create_lot':
                $inventory->createLot(
                    postedInteger('product_id'),
                    postedInteger('quantity_received'),
                    (string) ($_POST['received_at'] ?? ''),
                    (string) ($_POST['note'] ?? '')
                );
                $_SESSION['flash'] = 'Lote creado.';
                redirectTo('lots');

            case 'edit_lot':
                $inventory->editLot(postedInteger('lot_id'), [
                    'productId' => postedInteger('product_id'),
                    'quantityReceived' => postedInteger('quantity_received'),
                    'receivedAt' => (string) ($_POST['received_at'] ?? ''),
                    'note' => (string) ($_POST['note'] ?? ''),
                ]);
                $_SESSION['flash'] = 'Lote actualizado directamente; no se creó un retiro.';
                redirectTo('lots');

            case 'remove_merchandise':
                $inventory->removeMerchandise(
                    postedInteger('lot_id'),
                    postedInteger('quantity'),
                    (string) ($_POST['reason'] ?? ''),
                    (string) ($_POST['removed_at'] ?? '')
                );
                $_SESSION['flash'] = 'Retiro registrado y mercancía aún disponible actualizada.';
                redirectTo('withdrawals');

            case 'record_sale':
                $submittedLines = $_POST['lines'] ?? null;
                if (!is_array($submittedLines) || $submittedLines === []) {
                    throw new \InvalidArgumentException('Agrega al menos un producto a la venta.');
                }

                $saleLines = [];
                foreach ($submittedLines as $submittedLine) {
                    if (!is_array($submittedLine) || !is_array($submittedLine['allocations'] ?? null)) {
                        throw new \InvalidArgumentException('La información de una línea de venta no es válida.');
                    }

                    $allocations = [];
                    foreach ($submittedLine['allocations'] as $allocation) {
                        if (!is_array($allocation)) {
                            throw new \InvalidArgumentException('La información de una asignación no es válida.');
                        }
                        $allocations[] = [
                            'lotId' => validInteger($allocation['lot_id'] ?? null),
                            'quantity' => validInteger($allocation['quantity'] ?? null),
                        ];
                    }

                    $saleLines[] = [
                        'productId' => validInteger($submittedLine['product_id'] ?? null),
                        'quantity' => validInteger($submittedLine['quantity'] ?? null),
                        'lotAllocations' => $allocations,
                    ];
                }

                $saleId = $sales->recordSale($saleLines);
                $_SESSION['flash'] = 'Venta #' . $saleId . ' registrada sin descuentos.';
                redirectTo('sales');

            default:
                throw new \InvalidArgumentException('La acción solicitada no es válida.');
        }
    } catch (\DomainException | \InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (\Throwable $exception) {
        error_log((string) $exception);
        $error = 'No se pudo completar la operación. No se guardaron cambios parciales.';
    }
}

$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);
$csrfToken = (string) $_SESSION['csrf_token'];
$products = $databaseError === null ? $inventory->listProducts() : [];
$lots = $databaseError === null ? $inventory->listLots() : [];
$removals = $databaseError === null ? $inventory->listRemovals() : [];
$saleHistory = $databaseError === null ? $sales->listSales() : [];
$view = __DIR__ . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . $page . '.php';

ob_start();
if ($databaseError === null) {
    require $view;
}
$content = (string) ob_get_clean();
require __DIR__ . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'layout.php';