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
| Inicio (`/`) | Presenta la información de la chocolatada, los centros de acopio y las formas de apoyar. Enlaza al formulario de rifas y a la donación directa. |
| Compra de rifas (`/rifas`) | Presenta el formulario y el QR; valida el nombre (letras y espacios), el teléfono (solo dígitos, máximo 9) y el DNI peruano (8 dígitos), calcula el importe y guarda el comprobante y la compra como pendiente. |
| Donación directa (`/donar`) | Permite elegir S/ 5, 10, 15, 20 o 50, registrar los datos del donante y adjuntar el comprobante. Se almacena por separado de las compras de rifas. |
| Confirmación (`/gracias`) | Agradece la participación e informa que los números se enviarán después de validar el pago. |
| Administración (`/admin`) | Verifica nombre y contraseña contra la tabla `administradores`; muestra secciones de ancho completo con métricas separadas para rifas y donaciones, y permite desplegar sus registros en listas con desplazamiento para revisar comprobantes y aprobar o rechazar pagos. Envía mensajes por correo al aprobar o rechazar donaciones y permite reenviar correos de rifas. |
| Numeración | Asigna números consecutivos con formato `0001`, `0002`, etc. La tabla `rifa_secuencias` evita duplicados cuando hay aprobaciones simultáneas. |
| Correo | Envía los números al aprobar una rifa, un aviso al rechazarla, y agradecimientos o notificaciones de rechazo al procesar donaciones directas. Permite reenviar los números de compras validadas. |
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

Antes de ejecutar `key:generate`, crea el archivo `.env` en la raíz con la configuración local. No uses credenciales de producción en el entorno local ni publiques `.env`. Configura la conexión de MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). El nombre y la contraseña de administración se guardan en la tabla `administradores`; la contraseña se almacena con hash y no se configura en `.env`. El precio de simulación es S/ 5 y se modifica mediante `RIFA_PRECIO`. Guarda los logos en `public/images/logo-lumina.png` y `public/images/logo-ujmaya.png`, el QR en `public/images/qr-pago.png` y las fotos de premios en `public/images/premios/`. Las rutas y nombres de premios están declarados en la vista `resources/views/rifas/create.blade.php`. Las imágenes opcionales de productos de donación pueden colocarse en `public/images/donaciones/` con los nombres indicados en `resources/views/home.blade.php`.

Las migraciones crean `rifas` y `rifa_numeros` si no existen, usando el esquema actual (`monto_total`, `comprobante_path` y los estados `pendiente`, `validada`, `rechazada`). Si las tablas ya existen, se conservan y no se alteran. También se crean `rifa_secuencias` para los códigos consecutivos, `administradores` para el acceso al panel y `donaciones` para separar los aportes directos de las compras de rifas.

```powershell
php artisan migrate
php artisan serve
```

Antes de iniciar sesión, crea un registro en `administradores`. En un entorno con terminal Laravel, genera un hash bcrypt de forma interactiva en PowerShell:

```powershell
php -r 'fwrite(STDERR, "Contraseña: "); $password = trim(fgets(STDIN)); echo password_hash($password, PASSWORD_BCRYPT), PHP_EOL;'
```

En phpMyAdmin, inserta el nombre elegido y el hash resultante en las columnas `nombre` y `password` de `administradores`. Nunca guardes la contraseña sin hash. En local, también puedes insertar el registro directamente desde Laravel con `Administrador::create(['nombre' => '...', 'password' => '...'])`; el modelo genera el hash automáticamente. Abre `http://127.0.0.1:8000`. Los correos locales usan el driver `log`; para enviar correo real, configura `MAIL_MAILER=smtp` y las credenciales SMTP del hosting en el `.env` del servidor.

Si no puedes ejecutar migraciones en cPanel, crea la tabla desde la pestaña SQL de phpMyAdmin:

```sql
CREATE TABLE IF NOT EXISTS administradores (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    UNIQUE KEY uq_administradores_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Flujo y despliegue

- El formulario de rifas calcula el importe en servidor y cliente, muestra los premios y crea una compra pendiente con la captura en `storage/app/public/comprobantes`. El formulario de donación acepta únicamente los montos definidos y almacena sus capturas en `storage/app/public/donaciones/comprobantes`. El panel sirve capturas mediante enlaces temporales firmados, por lo que no necesita un enlace simbólico en `public/storage`.
- La pantalla de gracias confirma que la solicitud quedó pendiente; no se envía ningún correo en ese momento. Al aprobar desde `/admin`, se asignan números correlativos únicos (`0001`, `0002`, ...) dentro de una transacción y se envían al correo registrado. Las compras validadas tienen una acción para reenviar esos números. Al rechazar, se notifica el rechazo y no se asignan números. La secuencia permite hasta 9999 rifas.
- La migración crea una tabla interna `rifa_secuencias` para reservar correlativos de forma segura incluso si dos aprobaciones ocurren a la vez. Si la tabla existente ya contiene números mayores a 9999, hay que migrarlos antes de activar esta secuencia de cuatro cifras.
- En cPanel, configura el `.env` privado con `DB_HOST=127.0.0.1` y la base de datos/usuario de hosting y SMTP. Ejecuta la migración que crea `administradores` o crea esa tabla en phpMyAdmin y agrega el administrador con una contraseña bcrypt. Document root debe apuntar a `public/`.
- `/admin` y todas sus acciones verifican la sesión contra `administradores`. El formulario solo pide nombre y contraseña; la tabla contiene un identificador técnico, el nombre único y el hash de la contraseña. El acceso tiene límite de intentos y la sesión puede cerrarse desde el panel.

## Pruebas

```powershell
php artisan test
```
