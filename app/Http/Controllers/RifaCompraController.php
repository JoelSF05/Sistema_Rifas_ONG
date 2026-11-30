<?php

namespace App\Http\Controllers;

use App\Models\Rifa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RifaCompraController extends Controller
{
    public function create(): View
    {
        return view('rifas.create', [
            'precio' => config('rifas.precio'),
            'yapeNumero' => config('rifas.yape_numero'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['required', 'string', 'max:20'],
            'dni' => ['required', 'digits:8'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:15'],
            'captura' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $capturaPath = $request->file('captura')->store('comprobantes', 'public');
        $cantidad = (int) $datos['cantidad'];
        $rifa = Rifa::query()->create([
            'nombre' => $datos['nombre'],
            'correo' => $datos['correo'],
            'telefono' => $datos['telefono'],
            'dni' => $datos['dni'],
            'cantidad' => $cantidad,
            'monto_total' => number_format($cantidad * (float) config('rifas.precio'), 2, '.', ''),
            'comprobante_path' => $capturaPath,
            'estado' => Rifa::ESTADO_PENDIENTE,
        ]);

        return redirect()->route('rifas.gracias')->with('rifa_id', $rifa->id);
    }

    public function gracias(): View
    {
        return view('rifas.gracias');
    }
}
