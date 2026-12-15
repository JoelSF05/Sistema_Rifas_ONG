@extends('layouts.app')

@section('title', 'Administración de rifas | Uj Maya')

@section('header-action')
    <div class="header-actions">
        <a class="button button-light" href="{{ route('inicio') }}">← Volver al inicio</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="button-light" type="submit">Cerrar sesión</button>
        </form>
    </div>
@endsection

@section('body-class', 'admin-dashboard')

@section('content')
    <section class="intro">
        <span class="eyebrow">Administración</span>
        @if (config('app.rifas_activas'))
            <h1>Validación de compras</h1>
            <p class="muted">Revisa cada captura y aprueba o rechaza el pago.</p>
        @else
            <h1>Validación de donaciones directas</h1>
            <p class="muted">Revisa cada comprobante y aprueba o rechaza la donación.</p>
        @endif
    </section>

    @if (config('app.rifas_activas'))
    <section class="card raffle-announcement-card">
        <span class="eyebrow">Anuncio del sorteo</span>
        <h2>Informar a los participantes de las rifas</h2>
        <p class="muted">Este correo se enviará solo a las personas con compras validadas en las rifas y sorteos de Integridad Democrática. No incluye donaciones directas.</p>
        <p class="muted"><strong>Para una prueba:</strong> escribe un correo en “Correo de prueba”. Así solo recibirá el anuncio esa dirección.</p>
        <form method="POST" action="{{ route('admin.rifas.anunciar-sorteo') }}" class="raffle-announcement-form">
            @csrf
            <div>
                <label for="fecha_sorteo">Fecha del sorteo</label>
                <input id="fecha_sorteo" name="fecha_sorteo" type="date" value="{{ old('fecha_sorteo') }}" required>
                @error('fecha_sorteo') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="hora_sorteo">Hora del sorteo</label>
                <input id="hora_sorteo" name="hora_sorteo" type="text" inputmode="numeric" pattern="(0?[1-9]|1[0-2]):[0-5][0-9]" value="{{ old('hora_sorteo') }}" placeholder="Ej. 6:30" maxlength="5" required>
                @error('hora_sorteo') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="meridiano_sorteo">AM o PM</label>
                <select id="meridiano_sorteo" name="meridiano_sorteo" required>
                    <option value="" {{ old('meridiano_sorteo') ? '' : 'selected' }}>Elegir</option>
                    <option value="AM" {{ old('meridiano_sorteo') === 'AM' ? 'selected' : '' }}>AM</option>
                    <option value="PM" {{ old('meridiano_sorteo') === 'PM' ? 'selected' : '' }}>PM</option>
                </select>
                @error('meridiano_sorteo') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="enlace_facebook">Enlace de Facebook <span class="muted">(opcional)</span></label>
                <input id="enlace_facebook" name="enlace_facebook" type="url" value="{{ old('enlace_facebook') }}" placeholder="Agregar enlace cuando esté disponible">
                @error('enlace_facebook') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="correo_prueba">Correo de prueba <span class="muted">(opcional)</span></label>
                <input id="correo_prueba" name="correo_prueba" type="email" value="{{ old('correo_prueba') }}" placeholder="ejemplo@correo.com">
                @error('correo_prueba') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button class="button-green" type="submit" onclick="return confirm(document.querySelector('#correo_prueba').value ? '¿Enviar el anuncio solo al correo de prueba indicado?' : '¿Enviar el anuncio del sorteo a todos los participantes de las rifas?');">Enviar anuncio por correo</button>
        </form>
    </section>
    @endif

    <div class="admin-records-grid">
        @if (config('app.rifas_activas'))
        <section class="card admin-record-card raffle-records">
            <span class="eyebrow">Participaciones</span>
            <h2>Compras de rifas</h2>
            <div class="admin-kpi-grid" aria-label="Estadísticas de rifas">
                <div class="kpi"><span>Rifas compradas</span><strong>{{ $compradas }}</strong></div>
                <div class="kpi"><span>En espera de validación</span><strong>{{ $enRevision }}</strong></div>
                <div class="kpi"><span>Rifas validadas</span><strong>{{ $validadas }}</strong></div>
                <div class="kpi"><span>Monto estimado</span><strong>S/ {{ number_format($montoEstimado, 2) }}</strong></div>
                <div class="kpi"><span>Monto validado</span><strong>S/ {{ number_format($montoValidado, 2) }}</strong></div>
            </div>
            <details class="admin-record-details">
                <summary>Ver compras, comprobantes y acciones <span>({{ $rifas->total() }})</span></summary>
                <div class="table-wrap admin-record-table-scroll">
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
            </details>
        </section>
        @endif

        @if (config('app.rifas_activas'))
        <section class="card admin-record-card integridad-admin-section">
            <span class="eyebrow">Datos Integridad democrática</span>
            <h2>Rifas integridad democrática</h2>
            <div class="admin-kpi-grid" aria-label="Estadísticas de integridad democrática">
                <div class="kpi"><span>Rifas importadas</span><strong>{{ $rifasIntegridadCount }}</strong></div>
                <div class="kpi"><span>Números importados</span><strong>{{ $numerosIntegridadCount }}</strong></div>
                <div class="kpi"><span>Voluntarios</span><strong>{{ $voluntariosIntegridadCount }}</strong></div>
                <div class="kpi"><span>Monto estimado</span><strong>S/ {{ number_format($montoIntegridad, 2) }}</strong></div>
                <div class="kpi"><span>Monto validado</span><strong>S/ {{ number_format($montoIntegridadValidado, 2) }}</strong></div>
            </div>
            <details class="admin-record-details">
                <summary>Ver rifas integridad democrática <span>({{ $rifasIntegridadCount }})</span></summary>
                <div class="table-wrap admin-record-table-scroll">
                    <table>
                        <thead>
                        <tr>
                            <th>Comprador</th>
                            <th>Contacto</th>
                            <th>DNI</th>
                            <th>Rifas / monto</th>
                            <th>Voluntario</th>
                            <th>Estado y números</th>
                            <th>Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rifasIntegridad as $rifa)
                            <tr>
                                <td>{{ $rifa->nombre }}<br><span class="muted">Origen #{{ $rifa->id_original }}</span></td>
                                <td>{{ $rifa->correo }}<br>{{ $rifa->telefono }}</td>
                                <td>{{ $rifa->dni }}</td>
                                <td>{{ $rifa->cantidad }}<br>S/ {{ number_format((float) $rifa->monto_total, 2) }}</td>
                                <td>{{ $rifa->voluntario_nombre ?: 'Sin asignar' }}</td>
                                <td>
                                    <span class="status status-{{ $rifa->estado }}">{{ ucfirst($rifa->estado) }}</span>
                                    @if ($rifa->numeros->isNotEmpty())
                                        <div class="number-list">{{ $rifa->numeros->pluck('numero')->join(', ') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($rifa->estado === \App\Models\Rifa::ESTADO_APROBADA)
                                        <form method="POST" action="{{ route('admin.rifas-integridad.reenviar-correo', $rifa->id) }}">
                                            @csrf
                                            <button class="button-small" type="submit">Reenviar números</button>
                                        </form>
                                    @else
                                        <span class="muted">Histórica</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">Aún no hay rifas integridad democrática registradas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rifasIntegridad instanceof \Illuminate\Contracts\Pagination\Paginator)
                    <div class="pagination">{{ $rifasIntegridad->links() }}</div>
                @endif
            </details>
        </section>
        @endif

        <section class="card admin-record-card donations-admin-section">
            <span class="eyebrow">Aportes solidarios</span>
            <h2>Donaciones directas</h2>
            <div class="admin-kpi-grid" aria-label="Estadísticas de donaciones">
                <div class="kpi"><span>Donaciones registradas</span><strong>{{ $donacionesRegistradas }}</strong></div>
                <div class="kpi"><span>En espera de validación</span><strong>{{ $donacionesEnRevision }}</strong></div>
                <div class="kpi"><span>Donaciones validadas</span><strong>{{ $donacionesValidadas }}</strong></div>
                <div class="kpi"><span>Monto estimado</span><strong>S/ {{ number_format($montoDonacionesEstimado, 2) }}</strong></div>
                <div class="kpi"><span>Monto validado</span><strong>S/ {{ number_format($montoDonacionesValidado, 2) }}</strong></div>
            </div>
            <details class="admin-record-details">
                <summary>Ver donaciones, comprobantes y acciones <span>({{ $donaciones->total() }})</span></summary>
                <p class="muted">Revisa cada captura y valida o rechaza el aporte.</p>
                <div class="table-wrap admin-record-table-scroll">
                    <table>
                        <thead>
                        <tr>
                            <th>Donante</th>
                            <th>Contacto</th>
                            <th>DNI</th>
                            <th>Monto</th>
                            <th>Comprobante</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($donaciones as $donacion)
                            <tr>
                                <td>{{ $donacion->nombre }}<br><span class="muted">#{{ $donacion->id }}</span></td>
                                <td>{{ $donacion->correo }}<br>{{ $donacion->telefono }}</td>
                                <td>{{ $donacion->dni }}</td>
                                <td>S/ {{ number_format((float) $donacion->monto, 2) }}</td>
                                <td>
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.donaciones.comprobante', now()->addMinutes(10), ['donacion' => $donacion]) }}" target="_blank" rel="noopener">Ver captura</a>
                                </td>
                                <td><span class="status status-{{ $donacion->estado }}">{{ ucfirst($donacion->estado) }}</span></td>
                                <td>
                                    @if ($donacion->estado === \App\Models\Donacion::ESTADO_PENDIENTE)
                                        <div class="actions">
                                            <form method="POST" action="{{ route('admin.donaciones.aprobar', $donacion) }}">
                                                @csrf
                                                <button class="button-green button-small" type="submit">Aceptar</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.donaciones.rechazar', $donacion) }}">
                                                @csrf
                                                <button class="button-red button-small" type="submit">Rechazar</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="muted">Procesada</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">Aún no hay donaciones registradas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="pagination">{{ $donaciones->links() }}</div>
            </details>
        </section>

        <section class="card admin-record-card donativos-admin-section">
            <span class="eyebrow">Productos físicos</span>
            <h2>Donativos</h2>
            <div class="admin-kpi-grid" aria-label="Estadísticas de donativos">
                <div class="kpi"><span>Donativos registrados</span><strong>{{ $donativosRegistrados }}</strong></div>
                <div class="kpi"><span>En espera de validación</span><strong>{{ $donativosEnRevision }}</strong></div>
                <div class="kpi"><span>Donativos validados</span><strong>{{ $donativosValidados }}</strong></div>
            </div>
            <details class="admin-record-details">
                <summary>Ver donativos y fotografías <span>({{ $donativos->total() }})</span></summary>
                <p class="muted">Revisa cada foto y valida o rechaza el donativo.</p>
                <div class="table-wrap admin-record-table-scroll">
                    <table>
                        <thead>
                        <tr>
                            <th>Donante</th>
                            <th>Contacto</th>
                            <th>DNI</th>
                            <th>Producto</th>
                            <th>Descripción</th>
                            <th>Fotografía</th>
                            <th>Estado y acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($donativos as $donativo)
                            <tr>
                                <td>{{ $donativo->nombre }}<br><span class="muted">#{{ $donativo->id }}</span></td>
                                <td>{{ $donativo->correo }}<br>{{ $donativo->telefono }}</td>
                                <td>{{ $donativo->dni }}</td>
                                <td>{{ $donativo->tipo_producto }}<br><strong>{{ $donativo->cantidad }}</strong></td>
                                <td>{{ $donativo->descripcion ?: 'Sin descripción' }}</td>
                                <td>
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.donativos.foto', now()->addMinutes(10), ['donativo' => $donativo]) }}" target="_blank" rel="noopener">Ver fotografía</a>
                                </td>
                                <td>
                                    <span class="status status-{{ $donativo->estado }}">{{ ucfirst($donativo->estado) }}</span>
                                    @if ($donativo->estado === \App\Models\Donativo::ESTADO_PENDIENTE)
                                        <div class="actions">
                                            <form method="POST" action="{{ route('admin.donativos.aprobar', $donativo) }}">
                                                @csrf
                                                <button class="button-green button-small" type="submit">Aceptar</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.donativos.rechazar', $donativo) }}">
                                                @csrf
                                                <button class="button-red button-small" type="submit">Rechazar</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">Aún no hay donativos registrados.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="pagination">{{ $donativos->links() }}</div>
            </details>
        </section>
    </div>

    <script>
        document.addEventListener('click', async (event) => {
            const link = event.target.closest('.pagination a');

            if (!link) {
                return;
            }

            event.preventDefault();

            const card = link.closest('.admin-record-card');
            const details = card.querySelector('.admin-record-details');
            const wasOpen = details?.open ?? false;
            const selector = card.classList.contains('raffle-records')
                ? '.raffle-records'
                : card.classList.contains('integridad-admin-section')
                    ? '.integridad-admin-section'
                    : card.classList.contains('donativos-admin-section')
                        ? '.donativos-admin-section'
                        : '.donations-admin-section';

            card.setAttribute('aria-busy', 'true');
            link.setAttribute('aria-disabled', 'true');

            try {
                const response = await fetch(link.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Error al cargar la página: ${response.status}`);
                }

                const html = await response.text();
                const documentResponse = new DOMParser().parseFromString(html, 'text/html');
                const newCard = documentResponse.querySelector(selector);

                if (!newCard) {
                    throw new Error('No se encontró el listado actualizado.');
                }

                card.replaceWith(newCard);

                const replacement = document.querySelector(selector);
                const replacementDetails = replacement?.querySelector('.admin-record-details');

                if (replacementDetails) {
                    replacementDetails.open = wasOpen;
                }

                history.replaceState({}, '', link.href);
                replacement?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } catch (error) {
                card.removeAttribute('aria-busy');
                link.removeAttribute('aria-disabled');
                console.error(error);
                window.alert(error.message);
            }
        });
    </script>
@endsection
