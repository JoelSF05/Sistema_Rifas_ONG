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

## Flujo y despliegue

- El formulario calcula el importe en servidor y cliente y crea una compra pendiente con la captura en `storage/app/public/comprobantes`. El panel sirve capturas mediante enlaces temporales firmados, por lo que no necesita un enlace simbólico en `public/storage`.
- La pantalla de gracias confirma que la solicitud quedó pendiente; no se envía ningún correo en ese momento. Al aprobar desde `/admin`, se asignan números correlativos únicos (`0001`, `0002`, ...) dentro de una transacción y se envían al correo registrado. Las compras validadas tienen una acción para reenviar esos números. Al rechazar, se notifica el rechazo y no se asignan números. La secuencia permite hasta 9999 rifas.
- La migración crea una tabla interna `rifa_secuencias` para reservar correlativos de forma segura incluso si dos aprobaciones ocurren a la vez. Si la tabla existente ya contiene números mayores a 9999, hay que migrarlos antes de activar esta secuencia de cuatro cifras.
- En cPanel, configura el `.env` privado con `DB_HOST=127.0.0.1`, base de datos/usuario de hosting y SMTP. Document root debe apuntar a `public/`.
- `/admin` está intencionalmente sin autenticación para esta simulación. **No exponerlo en producción sin añadir autenticación y autorización.** Las capturas requieren un enlace firmado temporal, pero el panel abierto sigue permitiendo solicitarlos; protege la ruta antes de usar datos reales.

## Pruebas

```powershell
php artisan test
```
