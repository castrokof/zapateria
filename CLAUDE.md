# Zapatería · notas para agentes

- Laravel 12, PHP 8.2+ (composer.json fija platform.php=8.2.0 para que el lock instale en el hosting; no subir a Laravel 13 sin confirmar PHP del servidor), Blade sin build de frontend (CSS/JS planos en `public/css`, `public/js`). No usar Vite/npm.
- Idioma de la UI y del código de dominio: español. Moneda COP como enteros (sin decimales). Zona horaria America/Bogota.
- Modelos: `Cliente`, `Orden` (tabla `ordenes`, remisión), `OrdenItem`, `Abono`, `Ajuste` (clave/valor; defaults en `config/zapateria.php`).
- WhatsApp: `app/Support/WhatsApp.php` (enlaces wa.me). Calendario: `app/Support/Calendario.php` (.ics + Google Calendar).
- En Blade no mezclar `@php(...)` en línea con bloques `@php ... @endphp` en el mismo archivo.
- Al cambiar `public/css/app.css` o `public/js/app.js`, subir el `?v=N` en las vistas y en `public/sw.js`.
- Pruebas: `php artisan test`.
