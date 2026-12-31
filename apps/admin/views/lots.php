<section class="panel">
    <h2>Crear un lote nuevo</h2>
    <?php if ($products === []): ?>
        <p>Primero crea un producto en la sección <a href="?page=products">Productos</a>.</p>
    <?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <input type="hidden" name="action" value="create_lot">
            <label>Producto
                <select name="product_id" required>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= escape($product['id']) ?>"><?= escape($product['name']) ?> — <?= escape($product['category']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Cantidad recibida
                <input type="number" name="quantity_received" min="1" step="1" required>
            </label>
            <label>Fecha de recepción
                <input type="date" name="received_at" value="<?= escape(date('Y-m-d')) ?>" required>
            </label>
            <label>Nota (opcional)
                <input name="note" maxlength="500">
            </label>
            <div class="form-action"><button type="submit">Crear lote</button></div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Lotes</h2>
    <?php if ($lots === []): ?>
        <p>Aún no hay lotes registrados.</p>
    <?php else: ?>
        <?php foreach ($lots as $lot): ?>
            <article class="lot-card">
                <div class="lot-heading">
                    <div>
                        <h3><?= escape($lot['product_name']) ?> <span class="muted">· <?= escape($lot['category']) ?></span></h3>
                        <p>Lote #<?= escape($lot['id']) ?> · Recibido <?= escape($lot['received_at']) ?></p>
                    </div>
                    <strong>Mercancía aún disponible: <?= escape($lot['quantity_available']) ?></strong>
                </div>
                <p>Cantidad total recibida: <?= escape($lot['quantity_received']) ?> · Nota: <?= escape($lot['note'] ?: '—') ?></p>
                <details>
                    <summary>Editar lote directamente</summary>
                    <p class="muted">Corrige los datos o la cantidad total. Aumentarla anexa mercancía; esta edición no crea un retiro.</p>
                    <form method="post" class="form-grid compact">
                        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                        <input type="hidden" name="action" value="edit_lot">
                        <input type="hidden" name="lot_id" value="<?= escape($lot['id']) ?>">
                        <label>Producto
                            <select name="product_id" required>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= escape($product['id']) ?>"<?= (int) $product['id'] === (int) $lot['product_id'] ? ' selected' : '' ?>><?= escape($product['name']) ?> — <?= escape($product['category']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Cantidad total recibida
                            <input type="number" name="quantity_received" min="1" step="1" value="<?= escape($lot['quantity_received']) ?>" required>
                        </label>
                        <label>Fecha de recepción
                            <input type="date" name="received_at" value="<?= escape($lot['received_at']) ?>" required>
                        </label>
                        <label>Nota
                            <input name="note" maxlength="500" value="<?= escape($lot['note']) ?>">
                        </label>
                        <div class="form-action"><button type="submit" class="secondary">Guardar edición</button></div>
                    </form>
                </details>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>