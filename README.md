# Zapatería Castro · Control de trabajos

Sistema web (Laravel 12 + SQLite/MySQL, PHP 8.2 o superior) pensado para usarse desde un **celular Android**
(se instala como app desde Chrome). Reemplaza la libreta de remisiones:

- **Login sencillo** por usuario y contraseña (usuarios `carlos` y `maria`).
- **Ingreso de trabajos** (remisión con consecutivo que sigue la libreta física, desde la N° 5244):
  cliente, cantidad, descripción, valor, abono (AB), saldo, fecha/hora de entrega y observaciones.
- **Clientes**: se reconocen por teléfono (autocompleta), con historial y saldo pendiente.
- **Abonos** con medio de pago (efectivo, Nequi, Daviplata, transferencia, tarjeta).
- **Estados**: Recibido → En proceso → Listo → Entregado (cobra el saldo al entregar) / Cancelado.
- **Dashboard**: entregas de hoy, atrasados, en taller, listos, cobrado hoy/mes, saldo por cobrar,
  ingresos de los últimos 14 días y cobro por medio de pago.
- **WhatsApp** (enlaces `wa.me`, sin API de pago): remisión + invitación de entrega, recordatorio,
  trabajo listo, comprobante de pago y agradecimiento.
- **Remisión pública** (enlace secreto por trabajo) con diseño tipo factura, botón de imprimir/PDF,
  y la **invitación de entrega**: botón *Agregar a Google Calendar* y archivo `.ics`.
- **Calendario de entregas** mensual + **feed .ics** para suscribir el Google Calendar del negocio.
- **Ajustes**: nombre del negocio, propietarios y cédulas, dirección, horario, días cerrado,
  condiciones de la remisión, hora de entrega por defecto, consecutivo, usuarios y contraseñas.

## Instalación local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Ingrese con usuario `carlos` o `maria` y la contraseña de `ADMIN_PASSWORD` en `.env`
(por defecto `zapateria2026`). **Cámbiela en Ajustes al primer ingreso.**

Datos ficticios para probar: `php artisan db:seed --class=DemoSeeder` (no usar en producción).

## Producción (hosting compartido / VPS)

1. Subir el proyecto y apuntar el dominio a la carpeta `public/`.
2. En `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://su-dominio` (debe ser
   **https** para que los enlaces de WhatsApp/calendario funcionen y la app sea instalable),
   y los datos de la base de datos (SQLite o MySQL).
3. `composer install --no-dev --optimize-autoloader && php artisan migrate --seed --force && php artisan optimize`.

### Instalar en el celular Android
Abrir el sitio en Chrome → menú ⋮ → **Agregar a pantalla principal / Instalar app**.

### Calendario del negocio en Google Calendar
En la pantalla **Entregas** está el enlace de suscripción (feed `.ics`). En Google Calendar desde un
computador: *Otros calendarios → + → Desde URL*. Cada trabajo también tiene el botón
*Agendar en mi Google Calendar*.

## Pruebas

```bash
php artisan test
```
