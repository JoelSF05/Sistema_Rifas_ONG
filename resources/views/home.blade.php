@extends('layouts.app')

@section('title', 'Chocolatada Navideña | ONGD UJ MAYA')
@section('body-class', 'home-page')

@section('content')
    <section class="home-hero">
        <span class="eyebrow">ONGD UJ MAYA</span>
        <h1>Chocolatada Navideña</h1>
        <p class="home-tagline">“¡Tu apoyo hará posible esta gran chocolatada!”</p>
        <div class="event-column-label event-column-label-center">Nivel Nacional - Arequipa</div>
        <div class="event-details">
            <article class="event-date"><span>Fecha y Hora</span><strong>26-12-26 · 10:00 am</strong></article>
            <article class="event-location"><span>Lugar</span><strong>Al costado de la comisaría de Simón Bolívar (Distrito de Bustamante y Rivero)</strong></article>
        </div>
    </section>

    <section class="home-card completed-events-card">
        <span class="eyebrow">Recuerdos de nuestra labor</span>
        <h2>Chocolatadas realizadas</h2>
        <div class="completed-event">
            <button type="button" class="completed-event-photo" onclick="document.getElementById('chocolatada-modal').showModal()" aria-label="Ampliar fotografía de la chocolatada del 19 de diciembre">
                <img src="{{ asset('images/chocolatada_19_dic.jpg') }}" alt="Chocolatada realizada el 19 de diciembre en Jicamarca">
                <span class="photo-zoom-badge">Clic para ampliar</span>
            </button>
            <div class="completed-event-info">
                <div class="event-column-label">Lima - Lima Provincias</div>
                <p>¡Gracias de corazón por su apoyo! El evento se realizó con mucho éxito y pudimos compartir momentos llenos de alegría, unión y sonrisas con los niños y niñas de la comunidad.</p>
                <div class="event-details completed-event-details">
                    <article class="event-date event-date-green"><span>Fecha y Hora</span><strong>19-12-26 · 9:00 am</strong></article>
                    <article class="event-location"><span>Lugar</span><strong>Rinconada Villasol, Jicamarca - Anexo 22</strong></article>
                </div>
            </div>
        </div>
    </section>

    <dialog id="chocolatada-modal" class="photo-lightbox" onclick="if (event.target === this) this.close()">
        <button type="button" class="photo-lightbox-close" onclick="this.closest('dialog').close()" aria-label="Cerrar imagen">×</button>
        <img src="{{ asset('images/chocolatada_19_dic.jpg') }}" alt="Chocolatada realizada el 19 de diciembre en Jicamarca">
    </dialog>

    <section class="home-card support-card support-card-cta">
        <div class="support-cta-copy">
            <span class="eyebrow">Cada aporte suma</span>
            <h2>Participa en nuestras rifas</h2>
            <p>Adquiere tus boletos de rifa solidaria, participa por grandes premios y ayúdanos a llevar alegría a más niños y niñas.</p>
        </div>
        <div class="support-cta-action">
            <a class="button" href="{{ route('rifas.create') }}">Participar en las rifas</a>
        </div>
    </section>

    <section class="home-closing">
        <p>¡Llevemos esperanza y sonrisas a los niños y niñas de poblaciones vulnerables!</p>
        <strong>¡Tu generosidad hace la diferencia!</strong>
        <span aria-hidden="true">✦</span>
    </section>

@endsection