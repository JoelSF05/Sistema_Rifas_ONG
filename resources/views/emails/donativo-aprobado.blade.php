<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;color:#243746;line-height:1.6">
    <h1 style="color:#102a43">¡Tu donativo fue validado!</h1>
    <p>Hola {{ $donativo->nombre }},</p>
    <p>Confirmamos que tu donativo de <strong>{{ $donativo->tipo_producto }}</strong> fue validado.</p>
    <p>Cantidad o unidades: <strong>{{ $donativo->cantidad }}</strong></p>
    @if ($donativo->descripcion)
        <p>Descripción: {{ $donativo->descripcion }}</p>
    @endif
    <p>Gracias por tu generosidad y por ayudar a llevar esperanza y sonrisas a los niños y niñas de Jicamarca.</p>
    <p>Gracias por apoyar a Lumina y Uj Maya ONGD.</p>
</body>
</html>
