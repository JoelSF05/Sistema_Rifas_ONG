# Sistema de rifas Uj Maya

## Informe breve

Aplicación web para gestionar una rifa solidaria de Lumina, el equipo juvenil de Uj Maya ONGD. Las personas participantes registran sus datos, eligen de 1 a 15 rifas y adjuntan el comprobante del pago por QR. El equipo administrador revisa cada compra y la aprueba o rechaza. Al aprobarla, el sistema asigna códigos correlativos únicos de cuatro dígitos y los envía al correo indicado.

### Tecnologías y herramientas

- **PHP 8.2+ y Laravel 12:** lógica del servidor, rutas, validación, persistencia y correos.
- **Blade:** plantillas de compra, confirmación, administración y correos.
- **CSS y JavaScript:** diseño adaptable y cálculo del importe según la cantidad de rifas.
- **MySQL/MariaDB:** compras, códigos asignados y secuencia.
- **Composer y Artisan:** dependencias y tareas de Laravel.
- **SMTP:** envío de confirmaciones y avisos.
- **phpMyAdmin y cPanel:** administración de base de datos y despliegue en hosting.
- **PHPUnit:** pruebas automatizadas del flujo.

### Módulos principales

| Módulo | Responsabilidad |
| --- | --- |
| Compra pública (`/`) | Presenta el formulario y el QR; valida los datos, calcula el importe y guarda el comprobante y la compra como pendiente. |
| Confirmación (`/gracias`) | Agradece la participación e informa que los números se enviarán después de validar el pago. |
| Administración (`/admin`) | Muestra métricas y compras, permite abrir comprobantes, aprobar o rechazar pagos y reenviar correos. |
| Numeración | Asigna números consecutivos con formato `0001`, `0002`, etc. La tabla `rifa_secuencias` evita duplicados cuando hay aprobaciones simultáneas. |
| Correo | Envía los números al aprobar, un aviso al rechazar y permite reenviar los números de compras validadas. |
| Almacenamiento | Guarda comprobantes en `storage/app/public/comprobantes` y los sirve desde Laravel mediante enlaces temporales firmados. |

## Requisitos

- PHP 8.2 o superior con extensiones PDO MySQL, Fileinfo, Mbstring y OpenSSL.
- Composer 2.
- MySQL/MariaDB.

## Instalación local

```powershell
composer install
php artisan key:generate
```

Antes de ejecutar `key:generate`, crea el archivo `.env` en la raíz con la configuración local. No uses credenciales de producción en el entorno local ni publiques `.env`. Configura la conexión de MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). El precio de simulación es S/ 5 y se modifica mediante `RIFA_PRECIO`. Guarda los logos en `public/images/logo-lumina.png` y `public/images/logo-ujmaya.png`, y el QR de pago en `public/images/qr-pago.png`; puedes cambiar las rutas con `LOGO_LUMINA`, `LOGO_UJMAYA` y `QR_PAGO`.

Las migraciones crean `rifas` y `rifa_numeros` si no existen, usando el esquema actual (`monto_total`, `comprobante_path` y los estados `pendiente`, `validada`, `rechazada`). Si las tablas ya existen, se conservan y no se alteran. También se crea `rifa_secuencias` para los códigos consecutivos.

```powershell
php artisan migrate
php artisan serve
```

Abre `http://127.0.0.1:8000`. Los correos locales usan el driver `log`; para enviar correo real, configura `MAIL_MAILER=smtp` y las credenciales SMTP del hosting en el `.env` del servidor.

