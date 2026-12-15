@extends('layouts.app')

@section('title', 'Hacer un donativo | Uj Maya')
@section('body-class', 'donation-page')

@section('header-action')
    <a class="button button-light" href="{{ route('inicio') }}">Volver al inicio</a>
@endsection

@section('content')
    <section class="intro">
        <span class="eyebrow">Chocolatada Navideña</span>
        <h1>Haz tu donativo</h1>
        <p class="muted">Registra los productos que deseas donar y adjunta una fotografía.</p>
    </section>

    @if ($errors->any())
        <div class="alert" role="alert">Revisa los datos del formulario. La fotografía debe ser JPG, PNG o WEBP de hasta 5 MB.</div>
    @endif

    <div class="purchase-grid" style="grid-template-columns: minmax(0, 1fr);">
        <form class="card" method="POST" action="{{ route('donativos.store') }}" enctype="multipart/form-data">
            @csrf
            <h2>Tus datos y donativo</h2>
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
            <div class="two-col">
                <div class="field">
                    <label for="tipo_producto">Tipo de producto</label>
                    <select id="tipo_producto" name="tipo_producto" required>
                        <option value="">Selecciona una opción</option>
                        @foreach ($tiposProducto as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo_producto') === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                    @error('tipo_producto') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label for="cantidad">Cantidad o unidades</label>
                    <input id="cantidad" name="cantidad" value="{{ old('cantidad') }}" required maxlength="50" placeholder="Ej. 10 panetones">
                    @error('cantidad') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="field">
                <label for="descripcion">Descripción <span class="muted">(opcional)</span></label>
                <p class="help">Si deseas, describe brevemente los productos que estás donando.</p>
                <textarea id="descripcion" name="descripcion" maxlength="500" rows="5" placeholder="Ej. 5 abrigos, 3 mochilas y 2 pares de zapatillas">{{ old('descripcion') }}</textarea>
                @error('descripcion') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="foto">Foto del producto</label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                <p class="help">Primero toma una fotografía clara de los productos que vas a donar y luego súbela aquí.</p>
                <p class="help">Formato JPG, PNG o WEBP. Tamaño máximo: 5 MB.</p>
                @error('foto') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button type="submit">Enviar donativo para validación</button>
            <p class="secure-note">Tu donativo quedará pendiente hasta que el equipo revise la fotografía.</p>
        </form>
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
        }());
    </script>
@endsection
