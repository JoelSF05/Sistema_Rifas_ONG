@extends('layouts.app')

@section('title', 'Compra recibida | Uj Maya')

@section('content')
    <section class="card thankyou">
        <div class="thankyou-mark" aria-hidden="true">✓</div>
        <span class="eyebrow">Solicitud recibida</span>
        <h1>¡Gracias por comprar tus rifas!</h1>
        <p>Tu compra quedó <strong>pendiente de validación</strong>. Nuestro equipo revisará el comprobante que enviaste.</p>
        <p>Con tu apoyo, ayudaremos a que niños y niñas disfruten de una chocolatada esta Navidad.</p>
        <p>Cuando tu pago sea validado, te enviaremos a tu correo los números de tus rifas.</p>
        <a class="button" href="{{ route('rifas.create') }}">Volver al inicio</a>
    </section>
@endsection
