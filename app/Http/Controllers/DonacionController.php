<?php

namespace App\Http\Controllers;

use App\Models\Donacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonacionController extends Controller
{
    public function create(): View
    {
        return view('donaciones.create', [
            'montos' => [5, 10, 15, 20, 50],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'regex:/\A[\pL\pM ]+\z/u'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['required', 'string', 'regex:/\A[0-9]{1,9}\z/'],
            'dni' => ['required', 'string', 'regex:/\A[0-9]{8}\z/'],
            'monto' => ['required', 'integer', 'in:5,10,15,20,50'],
            'captura' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'telefono.regex' => 'El teléfono debe contener solo números y como máximo 9 dígitos.',
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'monto.in' => 'Selecciona uno de los montos de donación disponibles.',
        ]);

        $capturaPath = $request->file('captura')->store('donaciones/comprobantes', 'public');

        $donacion = Donacion::query()->create([
            'nombre' => $datos['nombre'],
            'correo' => $datos['correo'],
            'telefono' => $datos['telefono'],
            'dni' => $datos['dni'],
            'monto' => $datos['monto'],
            'comprobante_path' => $capturaPath,
            'estado' => Donacion::ESTADO_PENDIENTE,
        ]);

        return redirect()->route('donaciones.gracias')->with('donacion_id', $donacion->id);
    }

    public function gracias(): View
    {
        return view('donaciones.gracias');
    }
}
