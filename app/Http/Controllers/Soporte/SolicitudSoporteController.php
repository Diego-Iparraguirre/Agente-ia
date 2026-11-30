<?php

namespace App\Http\Controllers\Soporte;

use App\Http\Controllers\Controller;
use App\Models\SolicitudSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SolicitudSoporteController extends Controller
{
    public function create(): View
    {
        return view('soporte.create', [
            'tipos' => SolicitudSoporte::TIPOS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:'.implode(',', array_keys(SolicitudSoporte::TIPOS))],
            'asunto' => ['required', 'string', 'max:150'],
            'mensaje' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        SolicitudSoporte::create([
            ...$datos,
            'fk_user' => $request->user()->id,
        ]);

        return back()->with('success', 'Tu solicitud fue enviada. Te contactaremos a la brevedad.');
    }
}
