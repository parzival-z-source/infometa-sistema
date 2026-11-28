<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AutorizacionExcepcional;
use App\Services\AutorizacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutorizacionController extends Controller
{
    public function __construct(
        private readonly AutorizacionService $autorizacionService
    ) {}

    public function index(Request $request): View
    {
        $query = AutorizacionExcepcional::with(['solicitante.rol', 'administradorResolutor', 'producto'])
            ->orderByRaw("CASE WHEN estado = 'Pendiente' THEN 0 WHEN estado = 'Aprobada Pendiente' THEN 1 ELSE 2 END")
            ->orderByDesc('fecha_solicitud');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where(function ($q) use ($termino) {
                $q->where('codigo_aut', 'like', "%{$termino}%")
                    ->orWhere('documento_origen', 'like', "%{$termino}%")
                    ->orWhere('sku', 'like', "%{$termino}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('tipo_operacion')) {
            $query->where('tipo_operacion', $request->input('tipo_operacion'));
        }

        $autorizaciones = $query->get();

        $kpiPendientes = AutorizacionExcepcional::where('estado', 'Pendiente')->count();
        $kpiAprobadasPend = AutorizacionExcepcional::where('estado', 'Aprobada Pendiente')->count();
        $kpiEjecutadas = AutorizacionExcepcional::where('estado', 'Ejecutada')->count();

        return view('admin.autorizaciones.index', compact(
            'autorizaciones',
            'kpiPendientes',
            'kpiAprobadasPend',
            'kpiEjecutadas'
        ));
    }

    public function resolver(Request $request, AutorizacionExcepcional $autorizacion): RedirectResponse
    {
        $datos = $request->validate([
            'accion' => ['required', Rule::in(['aprobar', 'rechazar'])],
            'justificacion_decision' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'justificacion_decision.required' => 'La justificación de decisión administrativa es obligatoria.',
            'justificacion_decision.min' => 'La justificación debe tener al menos 5 caracteres.',
        ]);

        try {
            $resuelta = $this->autorizacionService->resolver(
                Auth::user(),
                $autorizacion,
                $datos['accion'],
                $datos['justificacion_decision']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.autorizaciones')
            ->with(
                'success',
                "Autorización {$resuelta->codigo_aut} resuelta con nuevo estado «{$resuelta->estado}»."
            );
    }
}
