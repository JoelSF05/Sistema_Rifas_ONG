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

    @php
        $recuerdos = [
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 1'],
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic-2.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 2'],
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic-3.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 3'],
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic-4.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 4'],
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic-5.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 5'],
            ['type' => 'image', 'src' => asset('images/chocolatada_19_dic-6.jpg'), 'alt' => 'Chocolatada realizada el 19 de diciembre en Jicamarca - Foto 6'],
            ['type' => 'video', 'src' => asset('images/chocolatada_19_dic-video.mp4'), 'alt' => 'Video de la chocolatada realizada el 19 de diciembre en Jicamarca'],
        ];
    @endphp

    <section class="home-card completed-events-card">
        <span class="eyebrow">Recuerdos de nuestra labor</span>
        <h2>Chocolatadas realizadas</h2>
        <div class="completed-event">
            <div class="completed-event-carousel" data-chocolatada-carousel>
                <button type="button" class="completed-event-photo" onclick="window.abrirChocolatadaModal()" aria-label="Ampliar recuerdo de la chocolatada del 19 de diciembre">
                    @foreach ($recuerdos as $index => $item)
                        @if ($item['type'] === 'video')
                            <video class="carousel-slide {{ $index === 0 ? 'is-active' : '' }}" data-media-type="video" data-media-src="{{ $item['src'] }}" data-media-alt="{{ $item['alt'] }}" muted loop playsinline preload="metadata">
                                <source src="{{ $item['src'] }}" type="video/mp4">
                            </video>
                        @else
                            <img class="carousel-slide {{ $index === 0 ? 'is-active' : '' }}" data-media-type="image" data-media-src="{{ $item['src'] }}" data-media-alt="{{ $item['alt'] }}" src="{{ $item['src'] }}" alt="{{ $item['alt'] }}" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                        @endif
                    @endforeach
                    <span class="photo-zoom-badge">Clic para ampliar</span>
                </button>
                <div class="carousel-dots" aria-label="Cambiar recuerdo">
                    @foreach ($recuerdos as $index => $item)
                        <button type="button" class="carousel-dot {{ $index === 0 ? 'is-active' : '' }}" data-slide-index="{{ $index }}" aria-label="Ver recuerdo {{ $index + 1 }}"></button>
                    @endforeach
                </div>
            </div>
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
        <button type="button" class="photo-lightbox-close" onclick="this.closest('dialog').close()" aria-label="Cerrar visor">×</button>
        <button type="button" class="photo-lightbox-nav photo-lightbox-prev" onclick="window.cambiarChocolatadaModal(-1)" aria-label="Recuerdo anterior">‹</button>
        <img id="chocolatada-modal-img" src="{{ asset('images/chocolatada_19_dic.jpg') }}" alt="Chocolatada realizada el 19 de diciembre en Jicamarca">
        <video id="chocolatada-modal-video" controls playsinline hidden></video>
        <button type="button" class="photo-lightbox-nav photo-lightbox-next" onclick="window.cambiarChocolatadaModal(1)" aria-label="Recuerdo siguiente">›</button>
    </dialog>

    <script>
        (() => {
            const carousel = document.querySelector('[data-chocolatada-carousel]');
            if (!carousel) return;
            const slides = Array.from(carousel.querySelectorAll('.carousel-slide'));
            const dots = Array.from(carousel.querySelectorAll('.carousel-dot'));
            const modal = document.getElementById('chocolatada-modal');
            const modalImg = document.getElementById('chocolatada-modal-img');
            const modalVideo = document.getElementById('chocolatada-modal-video');
            let current = 0;

            const syncModalMedia = () => {
                const active = slides[current];
                if (!active || !modalImg || !modalVideo) return;

                if (active.dataset.mediaType === 'video') {
                    modalImg.hidden = true;
                    modalVideo.hidden = false;
                    if (modalVideo.src !== active.dataset.mediaSrc) {
                        modalVideo.src = active.dataset.mediaSrc;
                    }
                    modalVideo.play().catch(() => {});
                } else {
                    modalVideo.pause();
                    modalVideo.hidden = true;
                    modalImg.hidden = false;
                    modalImg.src = active.dataset.mediaSrc;
                    modalImg.alt = active.dataset.mediaAlt;
                }
            };

            const showSlide = (index) => {
                current = (index + slides.length) % slides.length;
                slides.forEach((slide, i) => {
                    const isActive = i === current;
                    slide.classList.toggle('is-active', isActive);
                    if (slide.tagName === 'VIDEO') {
                        if (isActive && !modal?.open) {
                            slide.play().catch(() => {});
                        } else {
                            slide.pause();
                        }
                    }
                });
                dots.forEach((dot, i) => dot.classList.toggle('is-active', i === current));
                if (modal?.open) {
                    syncModalMedia();
                }
            };

            dots.forEach((dot) => {
                dot.addEventListener('click', () => showSlide(Number(dot.dataset.slideIndex)));
            });

            modal?.addEventListener('close', () => {
                modalVideo?.pause();
            });

            setInterval(() => {
                if (!modal?.open) {
                    showSlide(current + 1);
                }
            }, 4000);

            window.abrirChocolatadaModal = () => {
                slides.forEach((slide) => {
                    if (slide.tagName === 'VIDEO') slide.pause();
                });
                syncModalMedia();
                modal?.showModal();
            };

            window.cambiarChocolatadaModal = (delta) => {
                showSlide(current + delta);
            };

            document.addEventListener('keydown', (event) => {
                if (!modal?.open) return;
                if (event.key === 'ArrowLeft') showSlide(current - 1);
                if (event.key === 'ArrowRight') showSlide(current + 1);
            });
        })();
    </script>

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

    <section class="home-card support-card support-card-cta">
        <div class="support-cta-copy">
            <span class="eyebrow">Apoyo solidario</span>
            <h2>Donaciones directas</h2>
            <p>Si deseas colaborar directamente con nuestra labor social, puedes realizar tu aporte económico de forma rápida y segura.</p>
        </div>
        <div class="support-cta-action">
            <a class="button button-donate" href="https://donaciones.ujmaya.org.pe/donar" target="_blank" rel="noopener noreferrer">Hacer una donación directa</a>
        </div>
    </section>

    <section class="home-closing">
        <p>¡Llevemos esperanza y sonrisas a los niños y niñas de poblaciones vulnerables!</p>
        <strong>¡Tu generosidad hace la diferencia!</strong>
        <span aria-hidden="true">✦</span>
    </section>

@endsection