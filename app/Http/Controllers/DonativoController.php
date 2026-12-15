<?php

namespace App\Http\Controllers;

use App\Models\Donativo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonativoController extends Controller
{
    public function create(): View
    {
        return view('donativos.create', [
            'tiposProducto' => [
                'Panetones',
                'Leche',
                'Chocolate',
                'Juguetes',
                'Ropa usable',
                'Artículos usables',
                'Otro',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'regex:/\A[\pL\pM ]+\z/u'],
            'correo' => ['required', 'email', 'max:150'],
            'telefono' => ['required', 'string', 'regex:/\A[0-9]{1,9}\z/'],
            'dni' => ['required', 'string', 'regex:/\A[0-9]{8}\z/'],
            'tipo_producto' => ['required', 'string', 'in:Panetones,Leche,Chocolate,Juguetes,Ropa usable,Artículos usables,Otro'],
            'cantidad' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'telefono.regex' => 'El teléfono debe contener solo números y como máximo 9 dígitos.',
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
        ]);

        $fotoPath = $request->file('foto')->store('donativos/fotos', 'public');

        $donativo = Donativo::query()->create([
            'nombre' => $datos['nombre'],
            'correo' => $datos['correo'],
            'telefono' => $datos['telefono'],
            'dni' => $datos['dni'],
            'tipo_producto' => $datos['tipo_producto'],
            'cantidad' => $datos['cantidad'],
            'descripcion' => $datos['descripcion'] ?? null,
            'foto_path' => $fotoPath,
            'estado' => Donativo::ESTADO_PENDIENTE,
        ]);

        return redirect()->route('donativos.gracias')->with('donativo_id', $donativo->id);
    }

    public function gracias(): View
    {
        return view('donativos.gracias');
    }
}
