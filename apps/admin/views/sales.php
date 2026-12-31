<section class="panel">
    <h2>Registrar venta</h2>
    <p>Selecciona el producto, indica las unidades y asigna manualmente cada cantidad a uno o más lotes. Se aplica el precio vigente del producto; no se ofrecen descuentos.</p>
    <?php if ($products === []): ?>
        <p>Primero crea un producto con su precio de venta en la sección <a href="?page=products">Productos</a>.</p>
    <?php elseif (array_filter($lots, static fn (array $lot): bool => (int) $lot['quantity_available'] > 0) === []): ?>
        <p>No hay lotes con mercancía aún disponible para vender.</p>
    <?php else: ?>
        <form method="post" id="sale-form">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <input type="hidden" name="action" value="record_sale">
            <div id="sale-lines"></div>
            <div class="sale-actions">
                <button type="button" class="secondary" id="add-sale-line">Agregar producto</button>
                <button type="submit">Registrar venta</button>
            </div>
        </form>

        <template id="sale-line-template">
            <fieldset class="sale-line" data-sale-line>
                <legend>Producto <span data-line-number></span></legend>
                <div class="form-grid">
                    <label>Producto
                        <select data-product-select required>
                            <option value="">Selecciona un producto</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= escape($product['id']) ?>" data-price="<?= escape(\App\Shared\Money::format((int) $product['price_minor'])) ?>"><?= escape($product['name']) ?> — <?= escape($product['category']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Cantidad vendida
                        <input type="number" data-line-quantity min="1" step="1" required>
                    </label>
                    <p class="current-price">Precio aplicado: <strong data-price-display>Selecciona un producto</strong></p>
                </div>
                <div class="allocation-section">
                    <h4>Asignación manual a lotes</h4>
                    <div data-allocations></div>
                    <button type="button" class="text-button" data-add-allocation>Agregar lote a este producto</button>
                </div>
                <button type="button" class="text-button remove-line" data-remove-line>Quitar producto</button>
            </fieldset>
        </template>

        <template id="allocation-template">
            <div class="allocation-row" data-allocation-row>
                <label>Lote
                    <select data-lot-select required>
                        <option value="">Selecciona un lote</option>
                        <?php foreach ($lots as $lot): ?>
                            <option value="<?= escape($lot['id']) ?>" data-product-id="<?= escape($lot['product_id']) ?>" data-available="<?= escape($lot['quantity_available']) ?>">
                                #<?= escape($lot['id']) ?> · <?= escape($lot['product_name']) ?> · disponible: <?= escape($lot['quantity_available']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Unidades de este lote
                    <input type="number" data-allocation-quantity min="1" step="1" required>
                </label>
                <button type="button" class="text-button" data-remove-allocation>Quitar lote</button>
            </div>
        </template>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Ventas registradas</h2>
    <?php if ($saleHistory === []): ?>
        <p>Aún no hay ventas registradas.</p>
    <?php else: ?>
        <?php foreach ($saleHistory as $sale): ?>
            <article class="sale-card">
                <div class="sale-heading">
                    <h3>Venta #<?= escape($sale['id']) ?> <span class="muted">· <?= escape($sale['created_at']) ?></span></h3>
                    <strong>Total: <?= escape(\App\Shared\Money::format($sale['total_minor'])) ?></strong>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio aplicado</th><th>Importe</th><th>Lotes</th></tr></thead>
                        <tbody>
                        <?php foreach ($sale['lines'] as $line): ?>
                            <tr>
                                <td><?= escape($line['product_name']) ?> — <?= escape($line['category']) ?></td>
                                <td><?= escape($line['quantity']) ?></td>
                                <td><?= escape(\App\Shared\Money::format($line['unit_price_minor'])) ?></td>
                                <td><?= escape(\App\Shared\Money::format($line['line_total_minor'])) ?></td>
                                <td><?= escape(implode(', ', array_map(
                                    static fn (array $allocation): string => '#' . $allocation['lot_id'] . ' (' . $allocation['quantity'] . ')',
                                    $line['allocations']
                                ))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<script src="assets/sales.js" defer></script>