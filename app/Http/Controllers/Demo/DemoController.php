<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Services\Demo\CuentaDemo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Probar aplicación" button of the landing page: one-click sign in to the demo account.
 */
class DemoController extends Controller
{
    public function __construct(private readonly CuentaDemo $cuentaDemo) {}

    public function ingresar(Request $request): RedirectResponse
    {
        abort_unless($this->cuentaDemo->habilitada(), 404);

        $usuario = $this->cuentaDemo->usuario();

        Auth::login($usuario);
        $request->session()->regenerate();
        $this->cuentaDemo->iniciarVisita($request);

        auditar('acceso.demo', 'Ingresó a la demo desde la página principal', $usuario);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Bienvenido a la demo de '.config('app.name').'. Explora el sistema con datos de ejemplo.');
    }
}
