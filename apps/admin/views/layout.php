<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración de mercancía</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <p class="eyebrow">Administración interna</p>
        <h1>Mercancía y lotes</h1>
        <nav aria-label="Navegación principal">
            <a href="?page=products"<?= $page === 'products' ? ' aria-current="page"' : '' ?>>Productos</a>
            <a href="?page=lots"<?= $page === 'lots' ? ' aria-current="page"' : '' ?>>Lotes</a>
            <a href="?page=withdrawals"<?= $page === 'withdrawals' ? ' aria-current="page"' : '' ?>>Retiros</a>
            <a href="?page=sales"<?= $page === 'sales' ? ' aria-current="page"' : '' ?>>Ventas</a>
        </nav>
    </div>
</header>
<main class="container">
    <?php if ($flash !== ''): ?>
        <p class="notice success" role="status"><?= escape($flash) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="notice error" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>
    <?= $content ?>
</main>
</body>
</html>