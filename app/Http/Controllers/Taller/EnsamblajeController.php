<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\EvidenciaFotografica;
use App\Models\OrdenMaestra;
use App\Models\UnidadSerializada;
use App\Services\EnsamblajeService;
use App\Services\QrSvgService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnsamblajeController extends Controller
{
    public function __construct(
        private readonly EnsamblajeService $ensamblajeService,
        private readonly QrSvgService $qrSvgService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $mes = trim((string) $request->input('mes', ''));
        $ordenParam = trim((string) $request->input('orden', ''));

        $baseRelations = [
            'cliente',
            'detalles.producto.categoria',
            'unidadesSerializadas.producto',
            'intervencionesTecnicas' => fn ($iq) => $iq->with('tecnico')->orderByDesc('id_intervencion'),
            'entregasActas' => fn ($eq) => $eq->orderByDesc('id_entrega'),
        ];

        $query = OrdenMaestra::with($baseRelations)
            ->where('tipo_orden', 'Ensamblaje')
            ->where(function ($w): void {
                $w->where('estado_tecnico', 'Lista para Entrega')
                    ->orWhere('estado_entrega', 'Entregada');
            });

        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('codigo_ord', 'like', $like)
                    ->orWhereHas('cliente', function ($cq) use ($like): void {
                        $cq->where('nombre_razon_social', 'like', $like)
                            ->orWhere('ci_nit', 'like', $like);
                    })
                    ->orWhereHas('unidadesSerializadas', function ($uq) use ($like): void {
                        $uq->where('numero_serie', 'like', $like);
                    });
            });
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $mes, $m)) {
            $query->whereYear('fecha_hora', (int) $m[1])
                ->whereMonth('fecha_hora', (int) $m[2]);
        } else {
            $mes = '';
        }

        $ordenes = $query->orderByDesc('fecha_hora')
            ->paginate(5)
            ->withQueryString();

        $ordenActiva = null;
        if ($ordenParam !== '') {
            $ordenActiva = $ordenes->getCollection()->firstWhere('codigo_ord', $ordenParam);
            if ($ordenActiva === null) {
                $ordenActiva = OrdenMaestra::with($baseRelations)
                    ->where('codigo_ord', $ordenParam)
                    ->where('tipo_orden', 'Ensamblaje')
                    ->where(function ($w): void {
                        $w->where('estado_tecnico', 'Lista para Entrega')
                            ->orWhere('estado_entrega', 'Entregada');
                    })
                    ->first();
            }
        }
        if ($ordenActiva === null) {
            $ordenActiva = $ordenes->first();
        }

        $detalleActivo = null;
        if ($ordenActiva !== null) {
            $intervencion = $ordenActiva->intervencionesTecnicas->first();
            $entregaActa = $ordenActiva->entregasActas->first();

            $evidenciasRaw = EvidenciaFotografica::where('tipo_origen', 'ORD')
                ->where('codigo_origen', $ordenActiva->codigo_ord)
                ->orderBy('id_evidencia')
                ->get();

            $evidenciasFiltradas = $evidenciasRaw
                ->filter(fn (EvidenciaFotografica $e) => ! str_contains(strtolower((string) $e->tipo_foto), 'etiqueta'))
                ->values();

            if ($evidenciasFiltradas->isEmpty()) {
                $evidenciasFiltradas = $evidenciasRaw;
            }

            $evidenciasGenerales = $evidenciasFiltradas->map(fn (EvidenciaFotografica $e): array => [
                'url' => asset('storage/' . $e->ruta_archivo_webp),
                'hora' => $e->fecha_hora?->format('H:i') ?? '—',
                'tipo_foto' => $e->tipo_foto,
                'peso_kb' => (int) $e->peso_kb,
            ])->values();

            $primeraFotoMontaje = $evidenciasGenerales->first()['url'] ?? null;
            $seriesPorSku = $ordenActiva->unidadesSerializadas->groupBy('sku');

            $componentes = $ordenActiva->detalles->map(function ($det) use ($seriesPorSku, $ordenActiva, $primeraFotoMontaje): array {
                $prod = $det->producto;
                $catNombre = $prod?->categoria?->nombre ?? 'Componente';
                $nombreProd = $prod?->nombre ?? $det->sku;
                $espec = trim((string) ($prod?->especificaciones ?? ''));
                $marca = trim((string) ($prod?->marca ?? ''));
                $modeloEsp = $nombreProd;
                if ($espec !== '') {
                    $modeloEsp .= ' · ' . \Illuminate\Support\Str::limit($espec, 52);
                } elseif ($marca !== '') {
                    $modeloEsp .= ' (' . $marca . ')';
                }

                $unidades = $seriesPorSku->get($det->sku, collect())->values();
                $seriesItems = $unidades->map(function (UnidadSerializada $u) use ($ordenActiva, $catNombre, $det, $nombreProd, $primeraFotoMontaje): array {
                    $urlSn = ! empty($u->url_foto_etiqueta) ? asset('storage/' . $u->url_foto_etiqueta) : null;
                    return [
                        'numero_serie' => $u->numero_serie,
                        'url_foto_sn' => $urlSn,
                        'payload' => [
                            'codigo_ord' => $ordenActiva->codigo_ord,
                            'categoria' => $catNombre,
                            'sku' => $det->sku,
                            'modelo' => $nombreProd,
                            'numero_serie' => $u->numero_serie,
                            'foto_montaje' => $primeraFotoMontaje,
                            'foto_sn' => $urlSn,
                        ],
                    ];
                })->values()->all();

                return [
                    'categoria' => $catNombre,
                    'sku' => $det->sku,
                    'modelo' => $modeloEsp,
                    'cantidad' => (int) $det->cantidad,
                    'requiere_serie' => (bool) ($prod?->requiere_serie ?? false),
                    'series' => $seriesItems,
                ];
            })->values();

            $fechaCierreObj = $entregaActa?->fecha_hora ?? $intervencion?->fecha_fin ?? $ordenActiva->updated_at ?? $ordenActiva->fecha_hora;

            $detalleActivo = [
                'codigo_ord' => $ordenActiva->codigo_ord,
                'estado_etiqueta' => $ordenActiva->estado_entrega === 'Entregada' ? 'Entregada' : 'Lista para Entrega',
                'cliente' => $ordenActiva->cliente?->nombre_razon_social ?? '—',
                'cliente_doc' => ($ordenActiva->cliente?->tipo_documento ?: 'CI') . ': ' . ($ordenActiva->cliente?->ci_nit ?? '—'),
                'servicio' => 'Ensamblaje de PC a medida',
                'fecha_cierre' => $fechaCierreObj?->format('d/m/Y · H:i') ?? '—',
                'tecnico' => $intervencion?->tecnico?->nombre_completo ?? 'Técnico de Taller',
                'total_piezas' => (int) $ordenActiva->detalles->sum('cantidad'),
                'componentes' => $componentes,
                'evidencias' => $evidenciasGenerales,
                'url_show' => route('taller.ensamblajes.show', $ordenActiva->codigo_ord),
            ];
        }

        return view('taller.ensamblajes.index', compact(
            'ordenes',
            'ordenActiva',
            'detalleActivo',
            'q',
            'mes'
        ));
    }

    public function show(OrdenMaestra $orden): View
    {
        $this->verificarAccesoOrdenTaller($orden);

        $orden->load(['cliente', 'asesor', 'detalles.producto.categoria', 'salidasComerciales']);
        $intervencion = $this->ensamblajeService->obtenerIntervencionActiva($orden);
        $progresoSeries = $this->ensamblajeService->calcularProgresoSerializados($orden);

        $evidencias = EvidenciaFotografica::where('tipo_origen', 'ORD')
            ->where('codigo_origen', $orden->codigo_ord)
            ->orderByDesc('id_evidencia')
            ->get();

        // Mapear foto WebP -> unidad serializada (SKU y S/N) para la galería dividida
        $unidadesPorRuta = UnidadSerializada::with('producto')
            ->where('codigo_ord', $orden->codigo_ord)
            ->whereNotNull('url_foto_etiqueta')
            ->get()
            ->keyBy('url_foto_etiqueta');

        $evidenciasEtiquetas = $evidencias
            ->filter(fn (EvidenciaFotografica $e) => str_contains(mb_strtolower((string) $e->tipo_foto), 'etiqueta'))
            ->map(function (EvidenciaFotografica $e) use ($unidadesPorRuta): array {
                $u = $unidadesPorRuta->get($e->ruta_archivo_webp);

                return [
                    'url' => asset('storage/' . $e->ruta_archivo_webp),
                    'tipo_foto' => $e->tipo_foto,
                    'peso_kb' => (int) $e->peso_kb,
                    'fecha_hora' => $e->fecha_hora?->format('d/m/Y H:i') ?? '',
                    'sku' => $u?->sku,
                    'numero_serie' => $u?->numero_serie,
                    'producto' => $u?->producto?->nombre,
                ];
            })
            ->values();

        $evidenciasGenerales = $evidencias
            ->filter(fn (EvidenciaFotografica $e) => ! str_contains(mb_strtolower((string) $e->tipo_foto), 'etiqueta'))
            ->map(fn (EvidenciaFotografica $e): array => [
                'url' => asset('storage/' . $e->ruta_archivo_webp),
                'tipo_foto' => $e->tipo_foto,
                'peso_kb' => (int) $e->peso_kb,
                'fecha_hora' => $e->fecha_hora?->format('d/m/Y H:i') ?? '',
            ])
            ->values();

        // Series disponibles en almacén por SKU (o reservadas sin foto para esta orden)
        $seriesDisponiblesPorSku = $this->obtenerSeriesDisponiblesPorSku($orden);

        $urlHandoff = null;
        $qrSvg = null;
        $esTecnicoAsignado = $intervencion && (int) $intervencion->id_tecnico === (int) Auth::id();
        $enCurso = in_array($orden->estado_tecnico, ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'], true);

        if ($esTecnicoAsignado && $enCurso) {
            $urlHandoff = URL::temporarySignedRoute(
                'taller.movil.handoff',
                now()->addMinutes(30),
                [
                    'user' => Auth::id(),
                    'orden' => $orden->codigo_ord,
                ]
            );
            $qrSvg = $this->qrSvgService->generarSvg($urlHandoff, 210);
        }

        $checklistDefinicion = EnsamblajeService::CHECKLIST_ITEMS;

        return view('taller.ensamblajes.show', compact(
            'orden',
            'intervencion',
            'progresoSeries',
            'evidencias',
            'evidenciasEtiquetas',
            'evidenciasGenerales',
            'seriesDisponiblesPorSku',
            'urlHandoff',
            'qrSvg',
            'esTecnicoAsignado',
            'enCurso',
            'checklistDefinicion'
        ));
    }

    public function iniciar(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $this->verificarAccesoOrdenTaller($orden);

        try {
            $this->ensamblajeService->iniciarEnsamblaje(
                Auth::user(),
                $orden,
                $request->boolean('recepcion_verificada')
            );
        } catch (DomainException $e) {
            $ordenActual = $orden->fresh(['cliente', 'detalles.producto']);
            $esColision = str_contains($e->getMessage(), 'tomada por otro técnico')
                || ($ordenActual !== null && $ordenActual->estado_tecnico !== 'Pendiente');

            if ($esColision && $ordenActual !== null) {
                $intervencionActiva = $this->ensamblajeService->obtenerIntervencionActiva($ordenActual);
                $primerProd = $ordenActual->detalles->first()?->producto?->nombre;
                $equipoTitulo = $primerProd
                    ? ('PC Ensamblada · ' . \Illuminate\Support\Str::limit($primerProd, 28))
                    : 'Ensamblaje de PC Personalizada';

                return redirect()
                    ->route('taller.dashboard')
                    ->with('orden_no_disponible', [
                        'codigo_ord' => $ordenActual->codigo_ord,
                        'cliente' => $ordenActual->cliente?->nombre_razon_social ?? '—',
                        'equipo' => $equipoTitulo,
                        'tecnico_asignado' => $intervencionActiva?->tecnico?->nombre_completo ?? 'Otro técnico',
                        'hora_inicio' => $intervencionActiva?->fecha_inicio?->format('H:i') ?? now()->format('H:i'),
                        'estado_actual' => $ordenActual->estado_tecnico,
                    ]);
            }

            return redirect()
                ->route('taller.ensamblajes.show', $orden->codigo_ord)
                ->with('error', $e->getMessage());
        }

        if ($request->input('origen') === 'movil') {
            return redirect()
                ->route('taller.ensamblajes.movil', $orden->codigo_ord)
                ->with('success', "Ensamblaje de {$orden->codigo_ord} iniciado y asignado a tu cuenta.");
        }

        return redirect()
            ->route('taller.ensamblajes.show', $orden->codigo_ord)
            ->with('success', "Ensamblaje de {$orden->codigo_ord} iniciado y asignado a tu cuenta.");
    }

    /**
     * Vista móvil de escaneo y evidencias de la orden (accesible vía handoff QR o sesión móvil del técnico asignado).
     */
    public function movil(Request $request, OrdenMaestra $orden): View
    {
        $this->verificarAccesoOrdenTaller($orden);

        $intervencion = $this->ensamblajeService->obtenerIntervencionActiva($orden);
        $usuarioActualId = (int) Auth::id();
        $esTecnicoAsignado = $intervencion !== null && (int) $intervencion->id_tecnico === $usuarioActualId;
        $firmaValida = $request->hasValidSignature() && (int) $request->query('tecnico', 0) === $usuarioActualId;

        $accesoPermitido = $esTecnicoAsignado && ($firmaValida || ! $request->has('signature'));

        if (! $accesoPermitido) {
            $motivoBloqueo = $request->has('signature') && ! $firmaValida
                ? 'El enlace QR temporal ha expirado o su firma no es válida. Renueva el código QR desde la estación de trabajo.'
                : 'Acceso denegado: este enlace móvil pertenece únicamente al técnico asignado a la orden.';

            return view('taller.ensamblajes.movil-bloqueado', compact('orden', 'motivoBloqueo'));
        }

        $orden->load(['cliente', 'detalles.producto.categoria']);
        $progresoSeries = $this->ensamblajeService->calcularProgresoSerializados($orden);
        $evidencias = EvidenciaFotografica::where('tipo_origen', 'ORD')
            ->where('codigo_origen', $orden->codigo_ord)
            ->orderByDesc('id_evidencia')
            ->get();

        $evidenciasPorRuta = $evidencias->keyBy('ruta_archivo_webp');
        $categoriasPorSku = $orden->detalles->mapWithKeys(fn ($d) => [
            $d->sku => $d->producto?->categoria?->nombre ?? 'Componente',
        ]);

        $pasoParam = (string) $request->query('paso', '');
        if (in_array($pasoParam, ['componentes', 'calidad'], true)) {
            $paso = $pasoParam;
        } else {
            $paso = ($progresoSeries['completo'] && in_array($orden->estado_tecnico, ['Instalación de Programas', 'Control de Calidad'], true))
                ? 'calidad'
                : 'componentes';
        }

        $checklistDefinicion = EnsamblajeService::CHECKLIST_ITEMS;
        $seriesDisponiblesPorSku = $this->obtenerSeriesDisponiblesPorSku($orden);
        $urlActualFirmada = $request->fullUrl();

        return view('taller.ensamblajes.movil', compact(
            'orden',
            'intervencion',
            'progresoSeries',
            'evidencias',
            'evidenciasPorRuta',
            'categoriasPorSku',
            'seriesDisponiblesPorSku',
            'checklistDefinicion',
            'paso',
            'urlActualFirmada'
        ));
    }

    public function registrarSerie(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $this->verificarAccesoOrdenTaller($orden);

        $datos = $request->validate([
            'sku' => ['required', 'string', 'max:50'],
            'numero_serie' => ['required', 'string', 'max:100'],
            'foto_etiqueta' => ['required', 'file', 'image', 'max:15360'],
            'return_url' => ['nullable', 'string'],
        ], [
            'numero_serie.required' => 'Escanea o ingresa el número de serie (S/N).',
            'foto_etiqueta.required' => 'La fotografía legible de la etiqueta S/N es obligatoria.',
            'foto_etiqueta.image' => 'El archivo subido debe ser una fotografía válida (JPG, PNG o WebP).',
        ]);

        try {
            $unidad = $this->ensamblajeService->registrarSerieYFotoEtiqueta(
                Auth::user(),
                $orden,
                $datos['sku'],
                $datos['numero_serie'],
                $request->file('foto_etiqueta')
            );
        } catch (DomainException $e) {
            return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
                ->withInput($request->except('foto_etiqueta'))
                ->with('error', $e->getMessage());
        }

        return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
            ->with('success', "S/N {$unidad->numero_serie} ({$unidad->sku}) y etiqueta WebP registrados correctamente.");
    }

    public function subirFotoTrabajo(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $this->verificarAccesoOrdenTaller($orden);

        if ($request->hasFile('fotos_generales')) {
            $datos = $request->validate([
                'fotos_generales' => ['required', 'array', 'min:1', 'max:10'],
                'fotos_generales.*' => ['required', 'file', 'image', 'max:15360'],
                'return_url' => ['nullable', 'string'],
            ]);

            $subidas = 0;
            try {
                foreach ($request->file('fotos_generales') as $archivo) {
                    $this->ensamblajeService->subirFotoTrabajoOpcional(Auth::user(), $orden, $archivo);
                    $subidas++;
                }
            } catch (DomainException $e) {
                return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
                    ->with('error', $e->getMessage());
            }

            return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
                ->with('success', $subidas === 1
                    ? '1 fotografía general de instalación comprimida en WebP guardada.'
                    : "{$subidas} fotografías generales de instalación comprimidas en WebP guardadas.");
        }

        $datos = $request->validate([
            'foto_trabajo' => ['required', 'file', 'image', 'max:15360'],
            'return_url' => ['nullable', 'string'],
        ], [
            'foto_trabajo.required' => 'Selecciona o captura una fotografía del armado.',
            'foto_trabajo.image' => 'El archivo debe ser una imagen válida.',
        ]);

        try {
            $ev = $this->ensamblajeService->subirFotoTrabajoOpcional(
                Auth::user(),
                $orden,
                $request->file('foto_trabajo')
            );
        } catch (DomainException $e) {
            return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
                ->with('error', $e->getMessage());
        }

        return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
            ->with('success', "Fotografía de trabajo comprimida en WebP ({$ev->peso_kb} KB) guardada.");
    }

    public function actualizarFase(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $this->verificarAccesoOrdenTaller($orden);

        $datos = $request->validate([
            'estado_tecnico' => ['required', Rule::in(['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'])],
            'actividades_realizadas' => ['nullable', 'string', 'max:3000'],
            'programas_instalados' => ['nullable', 'string', 'max:2000'],
            'incidencias' => ['nullable', 'string', 'max:2000'],
            'observaciones_cierre' => ['nullable', 'string', 'max:2000'],
            'actualizar_checklist' => ['nullable', 'boolean'],
            'checklist' => ['nullable', 'array'],
            'resultado_calidad' => ['nullable', Rule::in(['Control Aprobado', 'Requiere Correcciones'])],
            'return_url' => ['nullable', 'string'],
        ]);

        try {
            $this->ensamblajeService->actualizarFaseYCalidad(Auth::user(), $orden, $datos);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return $this->redirigirRetorno($datos['return_url'] ?? null, $orden)
            ->with('success', "Avance técnico actualizado ({$datos['estado_tecnico']}).");
    }

    public function finalizar(Request $request, OrdenMaestra $orden): RedirectResponse
    {
        $this->verificarAccesoOrdenTaller($orden);

        $datos = $request->validate([
            'observaciones_cierre' => ['nullable', 'string', 'max:2000'],
            'programas_instalados' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'],
            'resultado_calidad' => ['nullable', Rule::in(['Control Aprobado', 'Requiere Correcciones'])],
            'origen' => ['nullable', 'string'],
        ]);

        try {
            if (($datos['resultado_calidad'] ?? null) === 'Control Aprobado' && ! empty($datos['checklist'])) {
                $this->ensamblajeService->actualizarFaseYCalidad(Auth::user(), $orden, [
                    'estado_tecnico' => 'Control de Calidad',
                    'programas_instalados' => $datos['programas_instalados'] ?? null,
                    'observaciones_cierre' => $datos['observaciones_cierre'] ?? null,
                    'actualizar_checklist' => true,
                    'checklist' => $datos['checklist'],
                    'resultado_calidad' => 'Control Aprobado',
                ]);
            }

            $this->ensamblajeService->finalizarEnsamblaje(
                Auth::user(),
                $orden,
                $datos['observaciones_cierre'] ?? null
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($datos['origen'] ?? null) === 'movil') {
            return redirect()
                ->route('taller.movil.index')
                ->with('success', "Ensamblaje de {$orden->codigo_ord} finalizado como «Lista para Entrega».");
        }

        return redirect()
            ->route('taller.ensamblajes.show', $orden->codigo_ord)
            ->with('success', "Ensamblaje de {$orden->codigo_ord} finalizado como «Lista para Entrega».");
    }

    private function verificarAccesoOrdenTaller(OrdenMaestra $orden): void
    {
        if (
            $orden->tipo_orden !== 'Ensamblaje'
            || ! in_array($orden->estado_financiero, ['Anticipo Recibido', 'Pagada'], true)
        ) {
            abort(403, 'Esta orden no cumple las condiciones de ingreso a Taller de Ensamblaje.');
        }
    }

    private function obtenerSeriesDisponiblesPorSku(OrdenMaestra $orden): Collection
    {
        $skusSerializados = $orden->detalles
            ->filter(fn ($d) => $d->producto?->requiere_serie)
            ->pluck('sku')
            ->unique()
            ->values()
            ->all();

        if (empty($skusSerializados)) {
            return collect();
        }

        return UnidadSerializada::whereIn('sku', $skusSerializados)
            ->where(function ($query) use ($orden): void {
                $query->where(function ($disponible): void {
                    $disponible->where('estado', 'Disponible')
                        ->whereNull('codigo_ord')
                        ->whereNull('codigo_rep')
                        ->whereNull('codigo_rma');
                })->orWhere(function ($reservada) use ($orden): void {
                    $reservada->where('estado', 'Reservada')
                        ->where('codigo_ord', $orden->codigo_ord)
                        ->whereNull('url_foto_etiqueta');
                });
            })
            ->orderBy('numero_serie')
            ->get()
            ->groupBy('sku');
    }

    private function redirigirRetorno(?string $returnUrl, OrdenMaestra $orden): RedirectResponse
    {
        if ($returnUrl && str_starts_with($returnUrl, url('/taller/ensamblajes/' . $orden->codigo_ord))) {
            return redirect()->to($returnUrl);
        }

        return redirect()->route('taller.ensamblajes.show', $orden->codigo_ord);
    }
}
