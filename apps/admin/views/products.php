<section class="panel">
    <h2>Administrar productos</h2>
    <p>Registra productos de cualquier categoría, como ropa, colonias o joyería.</p>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
        <input type="hidden" name="action" value="create_product">
        <label>Nombre
            <input name="name" maxlength="120" required>
        </label>
        <label>Categoría
            <input name="category" maxlength="80" placeholder="Ropa, colonias, joyería…" required>
        </label>
        <label>Precio de venta
            <input type="number" name="price" min="0.01" step="0.01" placeholder="0.00" required>
        </label>
        <div class="form-action"><button type="submit">Crear producto</button></div>
    </form>
</section>

<section class="panel">
    <h2>Productos</h2>
    <?php if ($products === []): ?>
        <p>Aún no hay productos registrados.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Producto</th><th>Categoría</th><th>Precio de venta</th><th>Mercancía aún disponible</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= escape($product['name']) ?></td>
                        <td><?= escape($product['category']) ?></td>
                        <td><?= escape(\App\Shared\Money::format((int) $product['price_minor'])) ?></td>
                        <td><?= escape($product['merchandise_available']) ?> unidades</td>
                        <td>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
                                <input type="hidden" name="action" value="update_product_price">
                                <input type="hidden" name="product_id" value="<?= escape($product['id']) ?>">
                                <label class="visually-hidden" for="price-<?= escape($product['id']) ?>">Nuevo precio para <?= escape($product['name']) ?></label>
                                <input id="price-<?= escape($product['id']) ?>" type="number" name="price" min="0.01" step="0.01" value="<?= escape(\App\Shared\Money::format((int) $product['price_minor'])) ?>" required>
                                <button type="submit" class="secondary">Actualizar precio</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>