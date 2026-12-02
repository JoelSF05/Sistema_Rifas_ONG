<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;color:#243746;line-height:1.6">
    <h1 style="color:#102a43">¡Gracias por tu generosidad!</h1>
    <p>Hola {{ $donacion->nombre }},</p>
    <p>Confirmamos que tu donación de <strong>S/ {{ number_format((float) $donacion->monto, 2) }}</strong> fue validada.</p>
    <p>Tu aporte ayudará a llevar esperanza y sonrisas a los niños y niñas de Jicamarca.</p>
    <p>Gracias por apoyar a Uj Maya ONGD.</p>
</body>
</html>
