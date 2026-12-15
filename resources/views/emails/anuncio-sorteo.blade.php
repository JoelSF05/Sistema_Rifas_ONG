<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;color:#243746;line-height:1.6">
    <h1 style="color:#102a43">¡Próximo sorteo solidario!</h1>
    <p>Te informamos que el sorteo será el <strong>{{ \Illuminate\Support\Carbon::parse($fechaSorteo)->locale('es')->translatedFormat('d \\d\\e F \\d\\e Y') }}</strong> a las <strong>{{ $horaSorteo }} {{ $meridianoSorteo }}</strong>.</p>

    @if ($enlaceFacebook)
        <p>Puedes seguir el sorteo en nuestro enlace de Facebook:</p>
        <p><a href="{{ $enlaceFacebook }}">{{ $enlaceFacebook }}</a></p>
    @else
        <p>Muy pronto compartiremos el enlace de Facebook para seguir el sorteo en vivo.</p>
    @endif

    <p>Gracias por participar en las rifas de Lumina y Uj Maya ONGD.</p>
</body>
</html>
