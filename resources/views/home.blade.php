@extends('layouts.app')

@section('title', 'Chocolatada Navideña | ONGD UJ MAYA')
@section('body-class', 'home-page')

@section('content')
    <section class="home-hero">
        <span class="eyebrow">ONGD UJ MAYA · Mujeres Transformando Vidas</span>
        <h1>Chocolatada Navideña</h1>
        <p class="home-tagline">“¡Tu apoyo hará posible esta gran chocolatada!”</p>
        <div class="event-details">
            <article class="event-date"><span>Fecha</span><strong>19-12</strong></article>
            <article class="event-date"><span>Fecha</span><strong>22-12</strong></article>
            <article class="event-location"><span>Lugar</span><strong>Rinconada Villasol, Jicamarca - Anexo 22</strong></article>
            <article class="event-location"><span>Lugar</span><strong>Dirección exacta por confirmar - Arequipa</strong></article>
            <article class="event-time"><span>Hora</span><strong>9:00 am</strong></article>
            <article class="event-time"><span>Hora</span><strong>9:00 am</strong></article>
        </div>
    </section>

    <section class="home-card collection-card">
        <div>
            <span class="eyebrow">También puedes acercar tu donación</span>
            <h2>Centros de acopio</h2>
        </div>
        <div class="collection-grid">
            <article><span class="collection-city">Tacna</span><p>Urb. La Virreyna Mza. A Lte. 6 (Av. Cusco)</p></article>
            <article><span class="collection-city">Lima</span><p>Mz L Lt 8, Cooperativa el valle 2da etapa Campoy - SJL</p></article>
        </div>
    </section>

    <section class="home-card support-card">
        <span class="eyebrow">Cada aporte suma</span>
        <h2>Formas de apoyar</h2>
        <div class="donation-products">
            @foreach ([
                ['name' => 'Panetones', 'image' => 'images/donaciones/paneton.jpg'],
                ['name' => 'Leche', 'image' => 'images/donaciones/leche.jpg'],
                ['name' => 'Chocolate', 'image' => 'images/donaciones/chocolate.jpg'],
                ['name' => 'Juguetes', 'image' => 'images/donaciones/juguetes.jpg'],
                ['name' => 'Ropa usable', 'image' => 'images/donaciones/ropa-usable.jpg'],
                ['name' => 'Artículos usables', 'image' => 'images/donaciones/articulos-usables.jpg'],
            ] as $product)
                <article class="donation-product">
                    <div class="donation-product-image">
                        <img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }}" onerror="this.hidden=true; this.nextElementSibling.hidden=false">
                        <span hidden>Imagen de {{ $product['name'] }}</span>
                    </div>
                    <h3>{{ $product['name'] }}</h3>
                </article>
            @endforeach
        </div>
        <div class="support-actions {{ config('app.rifas_activas') ? 'support-actions-active' : 'support-actions-inactive' }}">
            @if (config('app.rifas_activas'))
                <a class="button" href="{{ route('rifas.create') }}">Participar en las rifas</a>
            @endif
            <a class="button button-donate" href="{{ route('donaciones.create') }}">Hacer una donación directa</a>
            <a class="button" href="{{ route('donativos.create') }}">Hacer tu donativo</a>
        </div>
    </section>

    <section class="home-closing">
        <p>¡Llevemos esperanza y sonrisas a los niños y niñas de Jicamarca!</p>
        <strong>¡Tu generosidad hace la diferencia!</strong>
        <span aria-hidden="true">✦</span>
    </section>

@endsection
