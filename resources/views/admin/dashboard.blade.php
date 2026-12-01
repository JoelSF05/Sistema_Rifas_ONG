@extends('layouts.app')

@section('title', 'Administración de rifas | Uj Maya')

@section('header-action')
    <div class="header-actions">
        <a class="button button-light" href="{{ route('rifas.create') }}">← Volver al formulario</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="button-light" type="submit">Cerrar sesión</button>
        </form>
    </div>
@endsection

@section('content')
    <section class="intro">
        <span class="eyebrow">Administración</span>
        <h1>Validación de compras</h1>
        <p class="muted">Revisa cada captura y aprueba o rechaza el pago.</p>
    </section>

    <section class="kpi-grid" aria-label="Resumen de rifas">
        <div class="kpi"><span>Rifas compradas</span><strong>{{ $compradas }}</strong></div>
        <div class="kpi"><span>En espera de validación</span><strong>{{ $enRevision }}</strong></div>
        <div class="kpi"><span>Rifas validadas</span><strong>{{ $validadas }}</strong></div>
        <div class="kpi"><span>Monto estimado</span><strong>S/ {{ number_format($montoEstimado, 2) }}</strong></div>
        <div class="kpi"><span>Monto validado</span><strong>S/ {{ number_format($montoValidado, 2) }}</strong></div>
    </section>

    <section class="card">
        <h2>Compras registradas</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Comprador</th>
                    <th>Contacto</th>
                    <th>DNI</th>
                    <th>Rifas / monto</th>
                    <th>Comprobante</th>
                    <th>Estado y números</th>
                    <th>Acciones</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rifas as $rifa)
                    <tr>
                        <td>{{ $rifa->nombre }}<br><span class="muted">#{{ $rifa->id }}</span></td>
                        <td>{{ $rifa->correo }}<br>{{ $rifa->telefono }}</td>
                        <td>{{ $rifa->dni }}</td>
                        <td>{{ $rifa->cantidad }}<br>S/ {{ number_format((float) $rifa->monto_total, 2) }}</td>
                        <td>
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.rifas.comprobante', now()->addMinutes(10), ['rifa' => $rifa]) }}" target="_blank" rel="noopener">Ver captura</a>
                        </td>
                        <td>
                            <span class="status status-{{ $rifa->estado }}">{{ ucfirst($rifa->estado) }}</span>
                            @if ($rifa->numeros->isNotEmpty())
                                <div class="number-list">{{ $rifa->numeros->pluck('numero')->join(', ') }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($rifa->estado === \App\Models\Rifa::ESTADO_PENDIENTE)
                                <div class="actions">
                                    <form method="POST" action="{{ route('admin.rifas.aprobar', $rifa) }}">
                                        @csrf
                                        <button class="button-green button-small" type="submit">Aceptar</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.rifas.rechazar', $rifa) }}">
                                        @csrf
                                        <button class="button-red button-small" type="submit">Rechazar</button>
                                    </form>
                                </div>
                            @elseif ($rifa->estado === \App\Models\Rifa::ESTADO_APROBADA)
                                <form method="POST" action="{{ route('admin.rifas.reenviar-correo', $rifa) }}">
                                    @csrf
                                    <button class="button-small" type="submit">Reenviar números</button>
                                </form>
                            @else
                                <span class="muted">Procesada</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Aún no hay compras registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $rifas->links() }}</div>
    </section>
@endsection
