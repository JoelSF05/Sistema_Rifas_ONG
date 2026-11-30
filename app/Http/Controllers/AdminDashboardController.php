<?php

namespace App\Http\Controllers;

use App\Mail\RifaAprobadaMail;
use App\Mail\RifaRechazadaMail;
use App\Models\Rifa;
use App\Services\GeneradorNumerosRifaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $rifas = Rifa::query()->with('numeros')->latest()->paginate(20);

        return view('admin.dashboard', [
            'rifas' => $rifas,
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
}
