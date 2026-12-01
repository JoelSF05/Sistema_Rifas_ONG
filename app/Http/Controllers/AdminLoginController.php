<?php

namespace App\Http\Controllers;

use App\Models\Administrador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $adminId = session()->get('admin.id');

        if ($adminId && Administrador::query()->whereKey($adminId)->exists()) {
            return redirect()->route('admin.dashboard');
        }

        session()->forget('admin.id');

        return view('admin.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $admin = Administrador::query()
            ->where('nombre', $credentials['nombre'])
            ->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            return back()
                ->withErrors(['credentials' => 'El nombre o la contraseña no son correctos.'])
                ->onlyInput('nombre');
        }

        $request->session()->regenerate();
        $request->session()->put('admin.id', $admin->id);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
