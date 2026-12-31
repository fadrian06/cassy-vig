<section class="panel">
    <h2>Retirar mercancía</h2>
    <?php if ($lots === []): ?>
        <p>Crea primero un lote para poder registrar un retiro.</p>
    <?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= escape($csrfToken) ?>">
            <input type="hidden" name="action" value="remove_merchandise">
            <label>Lote
                <select name="lot_id" required>
                    <?php foreach ($lots as $lot): ?>
                        <option value="<?= escape($lot['id']) ?>"<?= (int) $lot['quantity_available'] < 1 ? ' disabled' : '' ?>>
                            #<?= escape($lot['id']) ?> · <?= escape($lot['product_name']) ?> — disponible: <?= escape($lot['quantity_available']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Cantidad a retirar
                <input type="number" name="quantity" min="1" step="1" required>
            </label>
            <label>Fecha del retiro
                <input type="date" name="removed_at" value="<?= escape(date('Y-m-d')) ?>" required>
            </label>
            <label>Motivo
                <input name="reason" maxlength="500" placeholder="Por ejemplo, regalos" required>
            </label>
            <div class="form-action"><button type="submit">Registrar retiro</button></div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Historial de retiros</h2>
    <?php if ($removals === []): ?>
        <p>Aún no hay retiros registrados.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Producto</th><th>Lote</th><th>Cantidad retirada</th><th>Motivo</th></tr></thead>
                <tbody>
                <?php foreach ($removals as $removal): ?>
                    <tr>
                        <td><?= escape($removal['removed_at']) ?></td>
                        <td><?= escape($removal['product_name']) ?> — <?= escape($removal['category']) ?></td>
                        <td>#<?= escape($removal['lot_id']) ?></td>
                        <td><?= escape($removal['quantity']) ?></td>
                        <td><?= escape($removal['reason']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>