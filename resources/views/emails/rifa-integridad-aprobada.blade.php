<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;color:#243746;line-height:1.6">
    <h1 style="color:#102a43">¡Tu pago fue validado!</h1>
    <p>Hola {{ $rifa->nombre }},</p>
    <p>Confirmamos la validación de tu pago. Estos son tus números de rifa:</p>
    <ul>
        @foreach ($rifa->numeros as $numero)
            <li><strong>{{ $numero->numero }}</strong></li>
        @endforeach
    </ul>
    <p>Gracias por apoyar en la rifa de Integridad Democrática</p>
</body>
</html>
