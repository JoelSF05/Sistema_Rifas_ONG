<?php

namespace App\Http\Controllers;

use App\Mail\DonacionAprobadaMail;
use App\Mail\DonacionRechazadaMail;
use App\Mail\DonativoAprobadoMail;
use App\Mail\RifaAprobadaMail;
use App\Mail\RifaIntegridadAprobadaMail;
use App\Mail\RifaRechazadaMail;
use App\Mail\AnuncioSorteoMail;
use App\Models\Donacion;
use App\Models\Donativo;
use App\Models\Rifa;
use App\Services\GeneradorNumerosRifaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $rifas = Rifa::query()->with('numeros')->latest()->paginate(20);
        $donaciones = Donacion::query()->latest()->paginate(20, ['*'], 'donaciones_page');
        $donativos = Donativo::query()->latest()->paginate(20, ['*'], 'donativos_page');

        $rifasIntegridad = collect();
        $rifasIntegridadCount = 0;
        $numerosIntegridadCount = 0;
        $voluntariosIntegridadCount = 0;
        $montoIntegridad = 0.0;
        $montoIntegridadValidado = 0.0;

        if (Schema::hasTable('rifas_integridad')
            && Schema::hasTable('rifas_numeros_integridad')
            && Schema::hasTable('voluntario_integridad')) {
            $consultaIntegridad = DB::table('rifas_integridad');

            if (Schema::hasColumn('rifas_integridad', 'voluntario_integridad_id')) {
                $consultaIntegridad
                    ->leftJoin('voluntario_integridad', 'voluntario_integridad.id', '=', 'rifas_integridad.voluntario_integridad_id')
                    ->addSelect([
                        'rifas_integridad.*',
                        'voluntario_integridad.nombre as voluntario_nombre',
                    ]);
            } else {
                $consultaIntegridad
                    ->select('rifas_integridad.*')
                    ->selectRaw("NULL AS voluntario_nombre");
            }

            $rifasIntegridad = $consultaIntegridad
                ->orderByDesc('rifas_integridad.created_at')
                ->paginate(20, ['*'], 'integridad_page');

            $numerosPorRifa = DB::table('rifas_numeros_integridad')
                ->whereIn('rifa_integridad_id', $rifasIntegridad->getCollection()->pluck('id'))
                ->orderByRaw('CAST(numero AS UNSIGNED)')
                ->get()
                ->groupBy('rifa_integridad_id');

            $rifasIntegridad->getCollection()->transform(function ($rifa) use ($numerosPorRifa) {
                $rifa->numeros = $numerosPorRifa->get($rifa->id, collect());

                return $rifa;
            });

            $rifasIntegridadCount = (int) DB::table('rifas_integridad')->count();
            $numerosIntegridadCount = (int) DB::table('rifas_numeros_integridad')->count();
            $voluntariosIntegridadCount = (int) DB::table('voluntario_integridad')->count();
            $montoIntegridad = (float) DB::table('rifas_integridad')
                ->where('estado', '!=', 'rechazada')
                ->sum('monto_total');
            $montoIntegridadValidado = (float) DB::table('rifas_integridad')
                ->where('estado', 'validada')
                ->sum('monto_total');
        }

        return view('admin.dashboard', [
            'rifas' => $rifas,
            'donaciones' => $donaciones,
            'rifasIntegridad' => $rifasIntegridad,
            'donativos' => $donativos,
            'donativosRegistrados' => (int) Donativo::query()->count(),
            'donativosEnRevision' => (int) Donativo::query()->where('estado', Donativo::ESTADO_PENDIENTE)->count(),
            'donativosValidados' => (int) Donativo::query()->where('estado', Donativo::ESTADO_APROBADA)->count(),
            'rifasIntegridadCount' => $rifasIntegridadCount,
            'numerosIntegridadCount' => $numerosIntegridadCount,
            'voluntariosIntegridadCount' => $voluntariosIntegridadCount,
            'montoIntegridad' => $montoIntegridad,
            'montoIntegridadValidado' => $montoIntegridadValidado,
            'compradas' => (int) Rifa::query()->sum('cantidad'),
            'enRevision' => (int) Rifa::query()->where('estado', Rifa::ESTADO_PENDIENTE)->sum('cantidad'),
            'validadas' => (int) Rifa::query()->where('estado', Rifa::ESTADO_APROBADA)->sum('cantidad'),
            'montoEstimado' => (float) Rifa::query()->where('estado', '!=', Rifa::ESTADO_RECHAZADA)->sum('monto_total'),
            'montoValidado' => (float) Rifa::query()->where('estado', Rifa::ESTADO_APROBADA)->sum('monto_total'),
            'donacionesRegistradas' => (int) Donacion::query()->count(),
            'donacionesEnRevision' => (int) Donacion::query()->where('estado', Donacion::ESTADO_PENDIENTE)->count(),
            'donacionesValidadas' => (int) Donacion::query()->where('estado', Donacion::ESTADO_APROBADA)->count(),
            'montoDonacionesEstimado' => (float) Donacion::query()
                ->where('estado', '!=', Donacion::ESTADO_RECHAZADA)
                ->sum('monto'),
            'montoDonacionesValidado' => (float) Donacion::query()
                ->where('estado', Donacion::ESTADO_APROBADA)
                ->sum('monto'),
        ]);
    }

    public function comprobante(Rifa $rifa): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($rifa->comprobante_path), 404);

        return Storage::disk('public')->response($rifa->comprobante_path);
    }

    public function comprobanteDonacion(Donacion $donacion): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($donacion->comprobante_path), 404);

        return Storage::disk('public')->response($donacion->comprobante_path);
    }

    public function fotoDonativo(Donativo $donativo): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($donativo->foto_path), 404);

        return Storage::disk('public')->response($donativo->foto_path);
    }

    public function aprobarDonativo(Donativo $donativo): RedirectResponse
    {
        $aprobado = DB::transaction(function () use ($donativo): Donativo {
            $donativo = Donativo::query()->lockForUpdate()->findOrFail($donativo->id);

            if ($donativo->estado !== Donativo::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Este donativo ya fue procesado.',
                ]);
            }

            $donativo->update(['estado' => Donativo::ESTADO_APROBADA]);

            return $donativo;
        });

        try {
            Mail::mailer('donations')->to($aprobado->correo)->send(new DonativoAprobadoMail($aprobado));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('estado', 'Donativo validado.')
                ->with('alerta', 'El correo de agradecimiento no se envió. Revisa la configuración SMTP; el cambio de estado ya quedó guardado.');
        }

        return redirect()->route('admin.dashboard')
            ->with('estado', 'Donativo validado y correo de agradecimiento enviado.');
    }

    public function rechazarDonativo(Donativo $donativo): RedirectResponse
    {
        DB::transaction(function () use ($donativo): void {
            $donativo = Donativo::query()->lockForUpdate()->findOrFail($donativo->id);

            if ($donativo->estado !== Donativo::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Este donativo ya fue procesado.',
                ]);
            }

            $donativo->update(['estado' => Donativo::ESTADO_RECHAZADA]);
        });

        return redirect()->route('admin.dashboard')->with('estado', 'Donativo rechazado.');
    }

    public function aprobarDonacion(Donacion $donacion): RedirectResponse
    {
        $aprobada = DB::transaction(function () use ($donacion): Donacion {
            $donacion = Donacion::query()->lockForUpdate()->findOrFail($donacion->id);

            if ($donacion->estado !== Donacion::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Esta donación ya fue procesada.',
                ]);
            }

            $donacion->update(['estado' => Donacion::ESTADO_APROBADA]);

            return $donacion;
        });

        try {
            Mail::mailer('donations')->to($aprobada->correo)->send(new DonacionAprobadaMail($aprobada));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('estado', 'Donación validada.')
                ->with('alerta', 'El correo de agradecimiento no se envió. Revisa la configuración SMTP; el cambio de estado ya quedó guardado.');
        }

        return redirect()->route('admin.dashboard')->with('estado', 'Donación validada y correo de agradecimiento enviado.');
    }

    public function rechazarDonacion(Donacion $donacion): RedirectResponse
    {
        $rechazada = DB::transaction(function () use ($donacion): Donacion {
            $donacion = Donacion::query()->lockForUpdate()->findOrFail($donacion->id);

            if ($donacion->estado !== Donacion::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Esta donación ya fue procesada.',
                ]);
            }

            $donacion->update(['estado' => Donacion::ESTADO_RECHAZADA]);

            return $donacion;
        });

        try {
            Mail::mailer('donations')->to($rechazada->correo)->send(new DonacionRechazadaMail($rechazada));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('estado', 'Donación rechazada.')
                ->with('alerta', 'El correo de rechazo no se envió. Revisa la configuración SMTP; el cambio de estado ya quedó guardado.');
        }

        return redirect()->route('admin.dashboard')->with('estado', 'Donación rechazada y correo de notificación enviado.');
    }

    public function aprobar(Rifa $rifa, GeneradorNumerosRifaService $generador): RedirectResponse
    {
        $aprobada = DB::transaction(function () use ($rifa, $generador): Rifa {
            $rifa = Rifa::query()->lockForUpdate()->findOrFail($rifa->id);

            if ($rifa->estado !== Rifa::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Esta compra ya fue procesada.',
                ]);
            }

            $generador->asignar($rifa);
            $rifa->update(['estado' => Rifa::ESTADO_APROBADA]);

            return $rifa->load('numeros');
        });

        try {
            Mail::to($aprobada->correo)->send(new RifaAprobadaMail($aprobada));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('estado', 'Compra aprobada y números asignados.')
                ->with('alerta', 'El correo no se envió. Revisa la configuración SMTP; el cambio de estado y los números ya quedaron guardados.');
        }

        return redirect()->route('admin.dashboard')->with('estado', 'Compra aprobada y correo enviado.');
    }

    public function rechazar(Rifa $rifa): RedirectResponse
    {
        $rechazada = DB::transaction(function () use ($rifa): Rifa {
            $rifa = Rifa::query()->lockForUpdate()->findOrFail($rifa->id);

            if ($rifa->estado !== Rifa::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Esta compra ya fue procesada.',
                ]);
            }

            $rifa->update(['estado' => Rifa::ESTADO_RECHAZADA]);

            return $rifa;
        });

        try {
            Mail::to($rechazada->correo)->send(new RifaRechazadaMail($rechazada));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('estado', 'Compra rechazada.')
                ->with('alerta', 'El correo de rechazo no se envió. Revisa la configuración SMTP; el rechazo ya quedó guardado.');
        }

        return redirect()->route('admin.dashboard')->with('estado', 'Compra rechazada y correo enviado.');
    }

    public function reenviarCorreo(Rifa $rifa): RedirectResponse
    {
        if ($rifa->estado !== Rifa::ESTADO_APROBADA) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden reenviar los números de una compra validada.',
            ]);
        }

        $rifa->load('numeros');

        try {
            Mail::to($rifa->correo)->send(new RifaAprobadaMail($rifa));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('alerta', 'No se pudo reenviar el correo. Verifica la configuración SMTP.');
        }

        return redirect()->route('admin.dashboard')->with('estado', 'Correo con los números de rifa reenviado.');
    }

    public function reenviarCorreoIntegridad(int $rifa): RedirectResponse
    {
        abort_unless(Schema::hasTable('rifas_integridad')
            && Schema::hasTable('rifas_numeros_integridad'), 404);

        $dato = DB::table('rifas_integridad')->where('id', $rifa)->first();
        abort_if($dato === null, 404);

        if ($dato->estado !== Rifa::ESTADO_APROBADA) {
            throw ValidationException::withMessages([
                'estado' => 'Solo se pueden reenviar los números de una rifa integrada validada.',
            ]);
        }

        $numeros = DB::table('rifas_numeros_integridad')
            ->where('rifa_integridad_id', $dato->id)
            ->orderByRaw('CAST(numero AS UNSIGNED)')
            ->get()
            ->map(fn ($numero) => (object) ['numero' => $numero->numero]);

        $dato->numeros = $numeros;

        try {
            Mail::to($dato->correo)->send(new RifaIntegridadAprobadaMail($dato));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return redirect()->route('admin.dashboard')
                ->with('alerta', 'No se pudo reenviar el correo de integridad democrática. Verifica la configuración SMTP.');
        }

        return redirect()->route('admin.dashboard')
            ->with('estado', 'Correo con los números de integridad democrática reenviado.');
    }

    public function anunciarSorteo(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'fecha_sorteo' => ['required', 'date'],
            'hora_sorteo' => ['required', 'regex:/^(0?[1-9]|1[0-2]):[0-5][0-9]$/'],
            'meridiano_sorteo' => ['required', 'in:AM,PM'],
            'enlace_facebook' => ['nullable', 'url', 'max:500'],
            'correo_prueba' => ['nullable', 'email', 'max:150'],
        ], [
            'fecha_sorteo.required' => 'Indica la fecha del sorteo.',
            'fecha_sorteo.date' => 'La fecha del sorteo no es válida.',
            'hora_sorteo.required' => 'Indica la hora del sorteo.',
            'hora_sorteo.regex' => 'La hora del sorteo no es válida.',
            'meridiano_sorteo.required' => 'Selecciona AM o PM.',
            'meridiano_sorteo.in' => 'Selecciona AM o PM.',
            'enlace_facebook.url' => 'El enlace de Facebook no es válido.',
            'correo_prueba.email' => 'El correo de prueba no es válido.',
        ]);

        if (!empty($datos['correo_prueba'])) {
            $destinatarios = collect([strtolower(trim($datos['correo_prueba']))]);
        } else {
            $correos = Rifa::query()
                ->where('estado', Rifa::ESTADO_APROBADA)
                ->pluck('correo');

            if (Schema::hasTable('rifas_integridad')) {
                $correos = $correos->merge(
                    DB::table('rifas_integridad')
                        ->where('estado', Rifa::ESTADO_APROBADA)
                        ->pluck('correo')
                );
            }

            $destinatarios = $correos
                ->map(fn ($correo) => strtolower(trim((string) $correo)))
                ->filter(fn ($correo) => filter_var($correo, FILTER_VALIDATE_EMAIL))
                ->unique()
                ->values();
        }

        if ($destinatarios->isEmpty()) {
            return redirect()->route('admin.dashboard')
                ->with('alerta', 'No hay participantes con compras validadas para recibir el anuncio.');
        }

        $enviados = 0;
        $fallidos = 0;

        foreach ($destinatarios as $correo) {
            try {
                Mail::mailer('raffle_announcement')
                    ->to($correo)
                    ->send(new AnuncioSorteoMail(
                        $datos['fecha_sorteo'],
                        $datos['hora_sorteo'],
                        $datos['meridiano_sorteo'],
                        $datos['enlace_facebook'] ?: null
                    ));
                $enviados++;
            } catch (TransportExceptionInterface $exception) {
                $fallidos++;
                report($exception);
            }
        }

        $estadoPrueba = !empty($datos['correo_prueba'])
            ? "Correo de prueba enviado a {$datos['correo_prueba']}."
            : "Anuncio de sorteo enviado a {$enviados} participante(s).";

        if ($fallidos > 0) {
            return redirect()->route('admin.dashboard')
                ->with('estado', $estadoPrueba)
                ->with('alerta', !empty($datos['correo_prueba'])
                    ? 'No se pudo enviar el correo de prueba. Revisa la configuración SMTP.'
                    : "No se pudo enviar a {$fallidos} participante(s). Revisa la configuración SMTP.");
        }

        return redirect()->route('admin.dashboard')
            ->with('estado', $estadoPrueba);
    }
}
