@extends('layouts.app')

@section('title', 'Gracias por tu donativo | Uj Maya')
@section('body-class', 'donation-page')

@section('content')
    <section class="card thankyou">
        <div class="thankyou-mark" aria-hidden="true">✓</div>
        <span class="eyebrow">Chocolatada Navideña</span>
        <h1>¡Gracias por tu donativo!</h1>
        <p>Tu donativo quedó <strong>pendiente de validación</strong>. Nuestro equipo revisará la fotografía que enviaste.</p>
        <p>¡Llevemos esperanza y sonrisas a los niños y niñas de Jicamarca!</p>
        <a class="button" href="{{ route('inicio') }}">Volver al inicio</a>
    </section>
@endsection
