<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $parts = explode('\\', substr($class, strlen($prefix)));
    $module = strtolower(array_shift($parts) ?? '');
    if ($module === '' || $parts === []) {
        return;
    }

    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR
        . implode(DIRECTORY_SEPARATOR, $parts) . '.php';
    if (is_file($path)) {
        require $path;
    }
});