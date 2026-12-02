<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;color:#243746;line-height:1.6">
    <h1 style="color:#102a43">No pudimos validar tu donación</h1>
    <p>Hola {{ $donacion->nombre }},</p>
    <p>La captura enviada para tu donación de <strong>S/ {{ number_format((float) $donacion->monto, 2) }}</strong> no pudo ser validada, por lo que la solicitud fue rechazada.</p>
    <p>Si consideras que se trata de un error, comunícate con el equipo de Uj Maya para revisar tu caso.</p>
    <p>Gracias por tu comprensión y por tu voluntad de apoyar.</p>
</body>
</html>
