<?php

namespace App\Http\Controllers;

use App\Mail\RifaAprobadaMail;
use App\Mail\RifaIntegridadAprobadaMail;
use App\Mail\RifaRechazadaMail;
use App\Mail\AnuncioSorteoMail;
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

        $rifasHistorico19Dic = collect();
        $rifasHistorico19DicCount = 0;
        $numerosHistorico19DicCount = 0;
        $montoHistorico19Dic = 0.0;
        $montoHistorico19DicValidado = 0.0;

        if (Schema::hasTable('rifas_hasta_19_dic_2026')
            && Schema::hasTable('rifa_numeros_hasta_19_dic_2026')) {
            $rifasHistorico19Dic = DB::table('rifas_hasta_19_dic_2026')
                ->orderByDesc('created_at')
                ->paginate(20, ['*'], 'historico_19_dic_page');

            $numerosHistoricoPorRifa = DB::table('rifa_numeros_hasta_19_dic_2026')
                ->whereIn('rifa_id', $rifasHistorico19Dic->getCollection()->pluck('id'))
                ->orderByRaw('CAST(numero AS UNSIGNED)')
                ->get()
                ->groupBy('rifa_id');

            $rifasHistorico19Dic->getCollection()->transform(function ($rifa) use ($numerosHistoricoPorRifa) {
                $rifa->numeros = $numerosHistoricoPorRifa->get($rifa->id, collect());

                return $rifa;
            });

            $rifasHistorico19DicCount = (int) DB::table('rifas_hasta_19_dic_2026')->sum('cantidad');
            $numerosHistorico19DicCount = (int) DB::table('rifa_numeros_hasta_19_dic_2026')->count();
            $montoHistorico19Dic = (float) DB::table('rifas_hasta_19_dic_2026')
                ->where('estado', '!=', 'rechazada')
                ->sum('monto_total');
            $montoHistorico19DicValidado = (float) DB::table('rifas_hasta_19_dic_2026')
                ->where('estado', 'validada')
                ->sum('monto_total');
        }

        return view('admin.dashboard', [
            'rifas' => $rifas,
            'rifasIntegridad' => $rifasIntegridad,
            'rifasIntegridadCount' => $rifasIntegridadCount,
            'numerosIntegridadCount' => $numerosIntegridadCount,
            'voluntariosIntegridadCount' => $voluntariosIntegridadCount,
            'montoIntegridad' => $montoIntegridad,
            'montoIntegridadValidado' => $montoIntegridadValidado,
            'rifasHistorico19Dic' => $rifasHistorico19Dic,
            'rifasHistorico19DicCount' => $rifasHistorico19DicCount,
            'numerosHistorico19DicCount' => $numerosHistorico19DicCount,
            'montoHistorico19Dic' => $montoHistorico19Dic,
            'montoHistorico19DicValidado' => $montoHistorico19DicValidado,
            'compradas' => (int) Rifa::query()->sum('cantidad'),
            'enRevision' => (int) Rifa::query()->where('estado', Rifa::ESTADO_PENDIENTE)->sum('cantidad'),
            'validadas' => (int) Rifa::query()->where('estado', Rifa::ESTADO_APROBADA)->sum('cantidad'),
            'montoEstimado' => (float) Rifa::query()->where('estado', '!=', Rifa::ESTADO_RECHAZADA)->sum('monto_total'),
            'montoValidado' => (float) Rifa::query()->where('estado', Rifa::ESTADO_APROBADA)->sum('monto_total'),
        ]);
    }

    public function comprobante(Rifa $rifa): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($rifa->comprobante_path), 404);

        return Storage::disk('public')->response($rifa->comprobante_path);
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
