@extends('layouts.app')

@section('title', 'Donación directa | Uj Maya')
@section('body-class', 'donation-page')

@section('header-action')
    <a class="button button-light" href="{{ route('inicio') }}">Volver al inicio</a>
@endsection

@section('content')
    <section class="intro">
        <span class="eyebrow">Chocolatada Navideña · Jicamarca</span>
        <h1>Haz una donación directa</h1>
        <p class="muted">Elige un monto, realiza el pago por Yape o Plin y envíanos el comprobante.</p>
    </section>

    @if ($errors->any())
        <div class="alert" role="alert">Revisa los datos del formulario. La captura debe ser una imagen JPG, PNG o WEBP de hasta 5 MB.</div>
    @endif

    <div class="purchase-grid">
        <form class="card" method="POST" action="{{ route('donaciones.store') }}" enctype="multipart/form-data">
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
                    <input id="correo" name="correo" type="email" value="{{ old('correo') }}" autocomplete="email" required maxlength="150">
                    @error('correo') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="telefono">Teléfono</label>
                    <input id="telefono" name="telefono" type="text" inputmode="numeric" pattern="[0-9]{1,9}" value="{{ old('telefono') }}" autocomplete="tel" required maxlength="9" data-digits-only>
                    <p class="help">Ingresa hasta 9 dígitos, solo números.</p>
                    @error('telefono') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="field">
                <label for="dni">DNI</label>
                <input id="dni" name="dni" type="text" inputmode="numeric" pattern="[0-9]{8}" value="{{ old('dni') }}" required maxlength="8" minlength="8" data-digits-only>
                <p class="help">Ingresa los 8 dígitos de tu DNI.</p>
                @error('dni') <p class="error">{{ $message }}</p> @enderror
            </div>
            <fieldset class="amount-options">
                <legend>Monto de donación</legend>
                <div class="amount-options-grid">
                    @foreach ($montos as $monto)
                        <label class="amount-option">
                            <input type="radio" name="monto" value="{{ $monto }}" @checked(old('monto', 5) == $monto) required>
                            <span>S/ {{ $monto }}</span>
                        </label>
                    @endforeach
                </div>
                @error('monto') <p class="error">{{ $message }}</p> @enderror
            </fieldset>
            <div class="field">
                <label for="captura">Captura del pago</label>
                <input id="captura" name="captura" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="help">Adjunta una imagen legible del comprobante (máximo 5 MB).</p>
                @error('captura') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button type="submit">Enviar donación para validación</button>
            <p class="secure-note">Tu donación quedará pendiente hasta que el equipo revise el comprobante.</p>
        </form>

        <aside class="card payment-panel">
            <span class="eyebrow">Pago por Yape / Plin</span>
            <h2>Realiza tu aporte</h2>
            <div class="qr-placeholder">
                @if (file_exists(public_path(config('rifas.qr_pago'))))
                    <img src="{{ asset(config('rifas.qr_pago')) }}" alt="Código QR de pago">
                @else
                    <span>Espacio reservado para el QR de pago</span>
                @endif
            </div>
            <p>Margarita Herrera</p>
            <div class="amount-box">
                <span>Monto a donar</span>
                <strong id="monto-donacion">S/ {{ number_format((float) old('monto', 5), 2) }}</strong>
            </div>
            <p class="secure-note">Selecciona el mismo monto al realizar tu pago.</p>
        </aside>
    </div>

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

            const total = document.getElementById('monto-donacion');
            document.querySelectorAll('input[name="monto"]').forEach(function (opcion) {
                opcion.addEventListener('change', function () {
                    total.textContent = 'S/ ' + Number(opcion.value).toFixed(2);
                });
            });
        }());
    </script>
@endsection
