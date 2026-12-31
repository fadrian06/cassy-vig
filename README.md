# Administración de mercancía

Aplicación web administrativa en PHP sencillo para mantener productos de distintas categorías, crear y editar lotes, consultar la «Mercancía aún disponible», registrar retiros y guardar ventas con selección manual de lotes.

## Requisitos

- PHP 8.1 o posterior.
- Extensiones `PDO_SQLITE` y `mbstring` habilitadas.

## Ejecutar localmente

Desde la raíz del proyecto, inicia el servidor integrado de PHP:

```powershell
php -S 127.0.0.1:8000 -t apps/admin
```

Abre `http://127.0.0.1:8000`. La base de datos SQLite se crea en `var/admin.sqlite` al iniciar la aplicación. Para usar otra ubicación, define la variable de entorno `APP_DB_PATH` antes de iniciar el servidor.

## Pruebas

```powershell
php tests/run.php
```

El precio de venta se registra con dos decimales y sin símbolo de moneda, porque la denominación de la moneda no forma parte del alcance acordado. Cada venta guarda una copia del precio vigente; cambiar el precio del producto no modifica las ventas anteriores.