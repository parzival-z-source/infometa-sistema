<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\OrdenMaestra;
use App\Models\Reparacion;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TallerMovilController extends Controller
{
    /**
     * Acceso automático desde dispositivo móvil mediante URL QR firmada temporalmente (5 min).
     */
    public function handoff(Request $request): RedirectResponse|Response
    {
        $userId = (int) $request->query('user', 0);
        $tecnico = Usuario::with('rol')->find($userId);

        if (
            $tecnico === null
            || $tecnico->estado !== 'Activo'
            || $tecnico->rol?->nombre !== 'Técnico de Ensamblaje'
        ) {
            return response()->view('taller.movil.qr-expirado', [
                'motivo' => 'El código QR no corresponde a un técnico activo autorizado.',
            ], 403);
        }

        Auth::login($tecnico);
        $request->session()->regenerate();

        $codigoOrd = trim((string) $request->query('orden', ''));
        if ($codigoOrd !== '') {
            $orden = OrdenMaestra::where('codigo_ord', $codigoOrd)
                ->where('tipo_orden', 'Ensamblaje')
                ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
                ->first();

            if ($orden !== null) {
                return redirect()->route('taller.ensamblajes.movil', $orden->codigo_ord);
            }
        }

        $codigoRep = trim((string) $request->query('rep', ''));
        if ($codigoRep !== '') {
            $rep = Reparacion::where('codigo_rep', $codigoRep)->first();
            if ($rep !== null) {
                return redirect()->route('taller.reparaciones.movil', $rep->codigo_rep);
            }
        }

        return redirect()->route('taller.movil.index');
    }

    /**
     * Pantalla 1 móvil: Órdenes de Trabajo (Todas / En Proceso).
     */
    public function index(Request $request): View
    {
        $tab = $request->input('tab') === 'proceso' ? 'proceso' : 'todas';

        $ordenesOrd = OrdenMaestra::with([
            'cliente',
            'detalles.producto',
            'intervencionesTecnicas' => fn ($q) => $q->with('tecnico')->orderByDesc('id_intervencion'),
        ])
            ->where('tipo_orden', 'Ensamblaje')
            ->whereIn('estado_financiero', ['Anticipo Recibido', 'Pagada'])
            ->whereIn('estado_tecnico', [
                'Pendiente',
                'En Ensamblaje',
                'Instalación de Programas',
                'Control de Calidad',
            ])
            ->orderByDesc('fecha_hora')
            ->get();

        $ordenesRep = Reparacion::with(['cliente', 'tecnico'])
            ->whereIn('estado_tecnico', [
                'Pendiente de Diagnóstico',
                'En Diagnóstico',
                'En Reparación',
                'Control de Calidad',
            ])
            ->orderByDesc('fecha_ingreso')
            ->get();

        $formatearFecha = static function ($dt): string {
            if (! $dt) {
                return '—';
            }
            return $dt->isToday()
                ? ('Hoy, ' . $dt->format('h:i A'))
                : $dt->format('d/m/Y, h:i A');
        };

        $todas = collect();

        foreach ($ordenesOrd as $ord) {
            $primerProd = $ord->detalles->first()?->producto?->nombre;
            $titulo = $primerProd
                ? ('PC Ensamblada · ' . Str::limit($primerProd, 34))
                : 'Ensamblaje de PC Personalizada';
            $esProceso = in_array($ord->estado_tecnico, [
                'En Ensamblaje',
                'Instalación de Programas',
                'Control de Calidad',
            ], true);

            $todas->push([
                'tipo' => 'ord',
                'ts' => $ord->fecha_hora?->timestamp ?? 0,
                'codigo' => $ord->codigo_ord,
                'fecha_texto' => $formatearFecha($ord->fecha_hora),
                'titulo' => $titulo,
                'cliente' => $ord->cliente?->nombre_razon_social ?? '—',
                'estado_tecnico' => $ord->estado_tecnico,
                'en_proceso' => $esProceso,
                'url_continuar' => route('taller.ensamblajes.movil', $ord->codigo_ord),
                'url_iniciar' => route('taller.ensamblajes.iniciar', $ord->codigo_ord),
            ]);
        }

        foreach ($ordenesRep as $rep) {
            $esProceso = in_array($rep->estado_tecnico, [
                'En Diagnóstico',
                'En Reparación',
                'Control de Calidad',
            ], true);

            $todas->push([
                'tipo' => 'rep',
                'ts' => $rep->fecha_ingreso?->timestamp ?? 0,
                'codigo' => $rep->codigo_rep,
                'fecha_texto' => $formatearFecha($rep->fecha_ingreso),
                'titulo' => Str::limit($rep->equipo_descripcion, 48),
                'cliente' => $rep->cliente?->nombre_razon_social ?? '—',
                'estado_tecnico' => $rep->estado_tecnico,
                'en_proceso' => $esProceso,
                'url_continuar' => route('taller.reparaciones.movil', $rep->codigo_rep),
                'url_iniciar' => route('taller.reparaciones.aceptar', $rep->codigo_rep),
            ]);
        }

        $todasOrdenadas = $todas->sortByDesc('ts')->values();
        $enProcesoLista = $todasOrdenadas->where('en_proceso', true)->values();

        $countTodas = $todasOrdenadas->count();
        $countEnProceso = $enProcesoLista->count();
        $ordenes = $tab === 'proceso' ? $enProcesoLista : $todasOrdenadas;

        return view('taller.movil.index', compact(
            'tab',
            'ordenes',
            'countTodas',
            'countEnProceso'
        ));
    }

    /**
     * Pantalla móvil de Ajustes del técnico autenticado.
     */
    public function ajustes(): View
    {
        $tecnico = Auth::user()?->load('rol');

        return view('taller.movil.ajustes', compact('tecnico'));
    }
}
