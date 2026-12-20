@extends('layouts.app')

@section('title', 'Participa en la rifa | Uj Maya')
@section('body-class', 'purchase-page')

@section('content')
    <section class="intro">
        <span class="eyebrow">Una iniciativa solidaria</span>
        <h1>Participa en nuestra rifa</h1>
        <p class="muted">Completa tus datos, realiza tu pago por QR y adjunta la captura para validar tu participación.</p>
    </section>

    @if ($errors->any())
        <div class="alert" role="alert">Revisa los datos del formulario. La captura debe ser una imagen JPG, PNG o WEBP de hasta 5 MB.</div>
    @endif

    <div class="purchase-grid">
        <form class="card" method="POST" action="{{ route('rifas.store') }}" enctype="multipart/form-data">
            @csrf
            <h2>Tus datos</h2>
            <div class="field">
                <label for="nombre">Nombre completo</label>
                <input id="nombre" name="nombre" value="{{ old('nombre') }}" autocomplete="name" required maxlength="120" data-letters-only>
                @error('nombre') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="two-col">
                <div class="field">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="correo" type="email" value="{{ old('correo') }}" autocomplete="email" required maxlength="190">
                    @error('correo') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="telefono">Teléfono</label>
                    <input id="telefono" name="telefono" type="text" inputmode="numeric" pattern="[0-9]{1,9}" value="{{ old('telefono') }}" autocomplete="tel" required maxlength="9" data-digits-only>
                    <p class="help">Ingresa hasta 9 dígitos, solo números.</p>
                    @error('telefono') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="two-col">
                <div class="field">
                    <label for="dni">DNI</label>
                    <input id="dni" name="dni" type="text" inputmode="numeric" pattern="[0-9]{8}" value="{{ old('dni') }}" required maxlength="8" minlength="8" data-digits-only>
                    <p class="help">Ingresa los 8 dígitos de tu DNI.</p>
                    @error('dni') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="cantidad">Cantidad de rifas</label>
                    <select id="cantidad" name="cantidad" required>
                        @for ($i = 1; $i <= 15; $i++)
                            <option value="{{ $i }}" @selected(old('cantidad', 1) == $i)>{{ $i }} {{ $i === 1 ? 'rifa' : 'rifas' }}</option>
                        @endfor
                    </select>
                    <p class="help">Puedes elegir de 1 a 15 rifas.</p>
                    @error('cantidad') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="field">
                <label for="captura">Captura del pago por QR</label>
                <input id="captura" name="captura" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="help">Adjunta una imagen legible del comprobante (máximo 5 MB).</p>
                @error('captura') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button type="submit">Enviar compra para validación</button>
            <p class="secure-note">Tu compra quedará pendiente hasta que el equipo revise el comprobante.</p>
        </form>

        <aside class="card payment-panel">
            <span class="eyebrow">Pago por QR</span>
            <h2>Escanea el QR</h2>
            <div class="qr-placeholder">
                @if (file_exists(public_path(config('rifas.qr_pago'))))
                    <img src="{{ asset(config('rifas.qr_pago')) }}" alt="Código QR de pago">
                @else
                    <span>Espacio reservado para el QR de pago</span>
                @endif
            </div>
            <p style="margin: 10px 0 0; text-align: center; font-weight: 600;">A nombre de <strong>Alexandra Ovalle</strong></p>
            <p class="help">Realiza el pago antes de enviar el formulario. La compra se confirma después de revisar tu captura.</p>
            <div class="amount-box">
                <span>Total a pagar</span>
                <strong id="monto-total">S/ {{ number_format($precio, 2) }}</strong>
            </div>
            <p class="secure-note">Precio por rifa: S/ {{ number_format($precio, 2) }}. El monto se actualiza al cambiar la cantidad.</p>
        </aside>
    </div>

    @php
        $premios = [
            ['imagen' => 'images/premios/canasta-1.jpg', 'categoria' => 'Premio 1', 'nombre' => 'Canasta navideña'],
            ['imagen' => 'images/premios/canasta-2.jpg', 'categoria' => 'Premio 2', 'nombre' => 'Canasta navideña'],
            ['imagen' => 'images/premios/vino-1.jpg', 'categoria' => 'Premio 3', 'nombre' => 'Vino'],
            ['imagen' => 'images/premios/vino-2.jpg', 'categoria' => 'Premio 4', 'nombre' => 'Vino'],
        ];
    @endphp

    <section class="prizes-section" aria-labelledby="prizes-title">
        <div class="prizes-heading">
            <div>
                <span class="eyebrow">Un detalle para celebrar</span>
                <h2 id="prizes-title">¡Conoce nuestros premios!</h2>
            </div>
            <span class="prizes-season">Sorteo navideño</span>
        </div>

        <div class="prizes-grid">
            @foreach ($premios as $premio)
                <article class="prize-card">
                    <div class="prize-image">
                        @if (file_exists(public_path($premio['imagen'])))
                            <img src="{{ asset($premio['imagen']) }}" alt="{{ $premio['nombre'] }}" loading="lazy">
                        @else
                            <span class="prize-image-placeholder">Foto del premio</span>
                        @endif
                    </div>
                    <div class="prize-copy">
                        <span class="prize-category">{{ $premio['categoria'] }}</span>
                        <h3>{{ $premio['nombre'] }}</h3>
                    </div>
                </article>
            @endforeach
        </div>

        <p class="more-prizes">Y muchos premios más <span aria-hidden="true">✦</span></p>
        <p class="muted" style="margin: 6px 0 0; text-align: center; font-size: .82rem;">* Imágenes referenciales.</p>
    </section>

    <script>
        (function () {
            document.querySelectorAll('[data-digits-only]').forEach(function (field) {
                field.addEventListener('input', function () {
                    field.value = field.value.replace(/[^0-9]/g, '').slice(0, field.maxLength);
                });
            });

            const nombre = document.getElementById('nombre');
            nombre.addEventListener('input', function () {
                nombre.value = nombre.value.replace(/[^\p{L}\p{M} ]/gu, '');
            });

            const cantidad = document.getElementById('cantidad');
            const total = document.getElementById('monto-total');
            const precio = {{ json_encode((float) $precio) }};

            function actualizarTotal() {
                total.textContent = 'S/ ' + (Number(cantidad.value) * precio).toFixed(2);
            }

            cantidad.addEventListener('change', actualizarTotal);
            actualizarTotal();
        }());
    </script>
@endsection
