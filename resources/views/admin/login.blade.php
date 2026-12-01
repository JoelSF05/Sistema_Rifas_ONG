@extends('layouts.app')

@section('title', 'Acceso de administración | Uj Maya')

@section('header-action')
    <a class="button button-light" href="{{ route('rifas.create') }}">← Volver al formulario</a>
@endsection

@section('content')
    <section class="card admin-login-card">
        <span class="eyebrow">Administración</span>
        <h1>Iniciar sesión</h1>
        <p class="muted">Ingresa tu nombre y contraseña para revisar las compras.</p>

        @error('credentials')
            <div class="alert" role="alert">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('admin.login.authenticate') }}">
            @csrf
            <div class="field">
                <label for="nombre">Nombre</label>
                <input id="nombre" name="nombre" value="{{ old('nombre') }}" autocomplete="username" required maxlength="100" autofocus>
                @error('nombre') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="255">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button type="submit">Entrar al panel</button>
        </form>
    </section>
@endsection
