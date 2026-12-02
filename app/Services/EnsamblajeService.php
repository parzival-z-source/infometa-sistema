<?php

namespace App\Services;

use App\Models\EvidenciaFotografica;
use App\Models\IntervencionTecnica;
use App\Models\OrdenMaestra;
use App\Models\UnidadSerializada;
use App\Models\Usuario;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class EnsamblajeService
{
    public const CHECKLIST_ITEMS = [
        'post_encendido' => 'POST / Encendido de video inicial sin errores',
        'bios_drivers' => 'Actualización BIOS, perfil XMP/EXPO y Drivers oficiales',
        'temperaturas' => 'Control de temperaturas CPU/GPU bajo estrés',
        'cableado' => 'Gestión limpia de cableado y flujo de aire',
        'estabilidad' => 'Verificación de puertos USB, audio, red y estabilidad general',
    ];

    public function __construct(
        private readonly ImagenWebpService $imagenWebpService
    ) {}

    public function obtenerIntervencionActiva(OrdenMaestra $orden): ?IntervencionTecnica
    {
        return IntervencionTecnica::with('tecnico')
            ->where('codigo_ord', $orden->codigo_ord)
            ->orderByDesc('id_intervencion')
            ->first();
    }

    /**
     * CU-04: Tomar e iniciar ensamblaje con bloqueo pesimista para evitar colisiones entre técnicos (RNF-04).
     */
    public function iniciarEnsamblaje(
        Usuario $tecnico,
        OrdenMaestra $orden,
        bool $recepcionFisicaVerificada
    ): IntervencionTecnica {
        if (! $recepcionFisicaVerificada) {
            throw new DomainException('Debes confirmar la verificación de recepción física de los componentes en taller antes de iniciar el ensamblaje.');
        }

        return DB::transaction(function () use ($tecnico, $orden): IntervencionTecnica {
            $ordBloqueada = OrdenMaestra::where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ordBloqueada->tipo_orden !== 'Ensamblaje') {
                throw new DomainException('Esta orden no corresponde a un ensamblaje técnico.');
            }

            if (! in_array($ordBloqueada->estado_financiero, ['Anticipo Recibido', 'Pagada'], true)) {
                throw new DomainException('Esta orden aún no cuenta con confirmación de pago o anticipo en Caja.');
            }

            // RNF-04 / CU-04 flujo 5a: mensaje exacto si otro técnico ya tomó la orden
            if ($ordBloqueada->estado_tecnico !== 'Pendiente') {
                throw new DomainException('Error: Esta orden acaba de ser tomada por otro técnico');
            }

            $ordBloqueada->update([
                'estado_tecnico' => 'En Ensamblaje',
            ]);

            return IntervencionTecnica::create([
                'codigo_ord' => $ordBloqueada->codigo_ord,
                'id_tecnico' => $tecnico->id_usuario,
                'fecha_inicio' => now(),
                'actividades_realizadas' => 'Recepción física de componentes verificada en taller. Inicio de armado.',
            ]);
        });
    }

    /**
     * RF-13.1: Genera URL firmada temporal de 30 minutos para Handoff Móvil por QR.
     */
    public function generarUrlHandoffMovil(OrdenMaestra $orden, Usuario $tecnico): string
    {
        return URL::temporarySignedRoute(
            'taller.ensamblajes.movil',
            now()->addMinutes(30),
            [
                'orden' => $orden->codigo_ord,
                'tecnico' => $tecnico->id_usuario,
            ]
        );
    }

    /**
     * Calcula el avance exacto de unidades serializadas requeridas vs registradas con foto de etiqueta.
     *
     * @return array{
     *     total_requeridos: int,
     *     total_registrados: int,
     *     completo: bool,
     *     items: array<int, array{
     *         sku: string,
     *         nombre: string,
     *         marca: string,
     *         requiere_serie: bool,
     *         cantidad_requerida: int,
     *         unidades_registradas: array<int, UnidadSerializada>,
     *         pendientes: int
     *     }>
     * }
     */
    public function calcularProgresoSerializados(OrdenMaestra $orden): array
    {
        $orden->loadMissing('detalles.producto');

        $unidadesAsignadas = UnidadSerializada::where('codigo_ord', $orden->codigo_ord)
            ->orderBy('id_unidad')
            ->get()
            ->groupBy('sku');

        $totalRequeridos = 0;
        $totalRegistrados = 0;
        $items = [];

        foreach ($orden->detalles as $det) {
            $reqSerie = (bool) $det->producto?->requiere_serie;
            $cant = (int) $det->cantidad;
            $registradas = collect();

            if ($reqSerie) {
                $totalRequeridos += $cant;
                $registradas = ($unidadesAsignadas->get($det->sku) ?? collect())
                    ->filter(fn (UnidadSerializada $u) => ! empty($u->url_foto_etiqueta))
                    ->values();
                $totalRegistrados += min($cant, $registradas->count());
            }

            $items[] = [
                'sku' => $det->sku,
                'nombre' => $det->producto?->nombre ?? $det->sku,
                'marca' => $det->producto?->marca ?? '',
                'requiere_serie' => $reqSerie,
                'cantidad_requerida' => $cant,
                'unidades_registradas' => $registradas->all(),
                'pendientes' => $reqSerie ? max(0, $cant - $registradas->count()) : 0,
            ];
        }

        return [
            'total_requeridos' => $totalRequeridos,
            'total_registrados' => $totalRegistrados,
            'completo' => $totalRegistrados >= $totalRequeridos,
            'items' => $items,
        ];
    }

    /**
     * CU-05: Registra número de serie (S/N) y fotografía obligatoria comprimida en WebP (< 500 KB).
     */
    public function registrarSerieYFotoEtiqueta(
        Usuario $tecnico,
        OrdenMaestra $orden,
        string $sku,
        string $numeroSerie,
        UploadedFile $fotoEtiqueta
    ): UnidadSerializada {
        $snLimpio = strtoupper(trim($numeroSerie));
        if ($snLimpio === '') {
            throw new DomainException('Debes escanear o escribir un número de serie (S/N) válido.');
        }

        return DB::transaction(function () use ($tecnico, $orden, $sku, $snLimpio, $fotoEtiqueta): UnidadSerializada {
            $ordBloqueada = OrdenMaestra::with('detalles.producto')
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validarTecnicoAsignadoYOrdenEnCurso($tecnico, $ordBloqueada);

            $detalle = $ordBloqueada->detalles->firstWhere('sku', $sku);
            if ($detalle === null || ! $detalle->producto?->requiere_serie) {
                throw new DomainException("El SKU {$sku} no corresponde a un componente serializado de esta orden.");
            }

            // Buscar S/N en inventario serializado (CU-05 flujo 7b)
            $unidad = UnidadSerializada::where('numero_serie', $snLimpio)
                ->lockForUpdate()
                ->first();

            if ($unidad === null) {
                throw new DomainException("El número de serie {$snLimpio} no existe en el inventario de almacén.");
            }

            if ($unidad->sku !== $sku) {
                throw new DomainException("El número de serie {$snLimpio} pertenece al SKU {$unidad->sku}, no a {$sku}.");
            }

            if (
                ($unidad->codigo_ord !== null && $unidad->codigo_ord !== $ordBloqueada->codigo_ord)
                || $unidad->codigo_rep !== null
                || $unidad->codigo_rma !== null
                || in_array($unidad->estado, ['En Cuarentena', 'En Gestión con Proveedor', 'Reemplazada'], true)
                || ($unidad->estado === 'Vendida/Instalada' && $unidad->codigo_ord !== $ordBloqueada->codigo_ord)
            ) {
                throw new DomainException("El número de serie {$snLimpio} no está disponible (estado actual: {$unidad->estado}).");
            }

            // Si es una unidad nueva para esta orden, verificar no exceder la cantidad requerida del SKU
            if ($unidad->codigo_ord !== $ordBloqueada->codigo_ord) {
                $asignadasActuales = UnidadSerializada::where('codigo_ord', $ordBloqueada->codigo_ord)
                    ->where('sku', $sku)
                    ->whereNotNull('url_foto_etiqueta')
                    ->count();

                if ($asignadasActuales >= (int) $detalle->cantidad) {
                    throw new DomainException("Ya se completaron las {$detalle->cantidad} unidades requeridas para {$sku}.");
                }
            }

            // Comprimir y guardar fotografía WebP < 500 KB (RNF-11)
            $webp = $this->imagenWebpService->procesarYGuardar($fotoEtiqueta, strtolower($ordBloqueada->codigo_ord));

            EvidenciaFotografica::create([
                'tipo_origen' => 'ORD',
                'codigo_origen' => $ordBloqueada->codigo_ord,
                'tipo_foto' => 'Etiqueta S/N',
                'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                'peso_kb' => $webp['peso_kb'],
                'fecha_hora' => now(),
            ]);

            $nuevoEstadoUnidad = $ordBloqueada->estado_financiero === 'Pagada'
                ? 'Vendida/Instalada'
                : 'Reservada';

            $unidad->update([
                'codigo_ord' => $ordBloqueada->codigo_ord,
                'url_foto_etiqueta' => $webp['ruta_archivo_webp'],
                'estado' => $nuevoEstadoUnidad,
            ]);

            return $unidad->fresh('producto');
        });
    }

    /**
     * Sube una fotografía general opcional de trabajo/instalación (no sustituye las fotos obligatorias de etiquetas S/N).
     */
    public function subirFotoTrabajoOpcional(
        Usuario $tecnico,
        OrdenMaestra $orden,
        UploadedFile $fotoTrabajo
    ): EvidenciaFotografica {
        return DB::transaction(function () use ($tecnico, $orden, $fotoTrabajo): EvidenciaFotografica {
            $ordBloqueada = OrdenMaestra::where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validarTecnicoAsignadoYOrdenEnCurso($tecnico, $ordBloqueada);

            $webp = $this->imagenWebpService->procesarYGuardar($fotoTrabajo, strtolower($ordBloqueada->codigo_ord));

            return EvidenciaFotografica::create([
                'tipo_origen' => 'ORD',
                'codigo_origen' => $ordBloqueada->codigo_ord,
                'tipo_foto' => 'Instalación/Trabajo',
                'ruta_archivo_webp' => $webp['ruta_archivo_webp'],
                'peso_kb' => $webp['peso_kb'],
                'fecha_hora' => now(),
            ]);
        });
    }

    /**
     * Avanza o actualiza fases técnicas ('En Ensamblaje', 'Instalación de Programas', 'Control de Calidad') y checklist QA.
     */
    public function actualizarFaseYCalidad(Usuario $tecnico, OrdenMaestra $orden, array $datos): void
    {
        DB::transaction(function () use ($tecnico, $orden, $datos): void {
            $ordBloqueada = OrdenMaestra::where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            $intervencion = $this->validarTecnicoAsignadoYOrdenEnCurso($tecnico, $ordBloqueada);

            $nuevaFase = $datos['estado_tecnico'] ?? $ordBloqueada->estado_tecnico;
            if (! in_array($nuevaFase, ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'], true)) {
                throw new DomainException('Fase técnica seleccionada no válida.');
            }

            // Impedir avanzar desde Etapa 1 si faltan S/N o fotografías obligatorias
            if ($nuevaFase !== 'En Ensamblaje') {
                $progreso = $this->calcularProgresoSerializados($ordBloqueada);
                if (! $progreso['completo']) {
                    $faltan = $progreso['total_requeridos'] - $progreso['total_registrados'];
                    throw new DomainException(
                        "Faltan {$faltan} de {$progreso['total_requeridos']} componentes por registrar S/N y fotografía obligatoria antes de avanzar de etapa."
                    );
                }
            }

            $actualizaChecklist = ! empty($datos['actualizar_checklist']) || array_key_exists('checklist', $datos);
            $checklistNormalizado = is_array($intervencion->checklist_calidad_json)
                ? $intervencion->checklist_calidad_json
                : [];

            if ($actualizaChecklist) {
                $checklistNormalizado = [];
                $enviados = (array) ($datos['checklist'] ?? []);
                foreach (array_keys(self::CHECKLIST_ITEMS) as $clave) {
                    $checklistNormalizado[$clave] = ! empty($enviados[$clave]);
                }
            }

            $resultadoCalidad = array_key_exists('resultado_calidad', $datos)
                ? ($datos['resultado_calidad'] ?: null)
                : $intervencion->resultado_calidad;

            if ($actualizaChecklist && $resultadoCalidad === 'Control Aprobado') {
                $todosMarcados = count($checklistNormalizado) === count(self::CHECKLIST_ITEMS)
                    && collect($checklistNormalizado)->every(fn (bool $ok) => $ok === true);
                if (! $todosMarcados) {
                    throw new DomainException('Para marcar «Control Aprobado» debes verificar y marcar los 5 puntos del checklist de calidad.');
                }
            }

            $ordBloqueada->update([
                'estado_tecnico' => $nuevaFase,
            ]);

            $obsCierre = array_key_exists('observaciones_cierre', $datos)
                ? (trim((string) ($datos['observaciones_cierre'] ?? '')) ?: null)
                : $intervencion->observaciones_cierre;

            $intervencion->update([
                'actividades_realizadas' => $datos['actividades_realizadas'] ?? $intervencion->actividades_realizadas,
                'programas_instalados' => $datos['programas_instalados'] ?? $intervencion->programas_instalados,
                'incidencias' => $datos['incidencias'] ?? $intervencion->incidencias,
                'observaciones_cierre' => $obsCierre,
                'checklist_calidad_json' => $checklistNormalizado,
                'resultado_calidad' => $resultadoCalidad,
            ]);
        });
    }

    /**
     * CU-05: Finaliza el ensamblaje marcando únicamente estado_tecnico = 'Lista para Entrega' (RN-01, RN-12).
     */
    public function finalizarEnsamblaje(
        Usuario $tecnico,
        OrdenMaestra $orden,
        ?string $observacionesCierre = null
    ): void {
        DB::transaction(function () use ($tecnico, $orden, $observacionesCierre): void {
            $ordBloqueada = OrdenMaestra::with('detalles.producto')
                ->where('codigo_ord', $orden->codigo_ord)
                ->lockForUpdate()
                ->firstOrFail();

            $intervencion = $this->validarTecnicoAsignadoYOrdenEnCurso($tecnico, $ordBloqueada);

            // Verificación estricta de S/N + foto WebP por cada unidad serializada requerida (CU-05 flujo 7a / 8a)
            $progreso = $this->calcularProgresoSerializados($ordBloqueada);
            if (! $progreso['completo']) {
                throw new DomainException('Faltan números de serie por registrar');
            }

            if ($intervencion->resultado_calidad !== 'Control Aprobado') {
                throw new DomainException('El ensamblaje requiere tener el Control de Calidad en estado «Control Aprobado» antes de finalizar.');
            }

            // RN-12: solo cambia estado_tecnico, jamás estado_financiero ni estado_entrega
            $ordBloqueada->update([
                'estado_tecnico' => 'Lista para Entrega',
            ]);

            $intervencion->update([
                'fecha_fin' => now(),
                'observaciones_cierre' => $observacionesCierre ? trim($observacionesCierre) : $intervencion->observaciones_cierre,
            ]);
        });
    }

    private function validarTecnicoAsignadoYOrdenEnCurso(Usuario $tecnico, OrdenMaestra $orden): IntervencionTecnica
    {
        if (! in_array($orden->estado_tecnico, ['En Ensamblaje', 'Instalación de Programas', 'Control de Calidad'], true)) {
            throw new DomainException("La orden {$orden->codigo_ord} no está en proceso activo de ensamblaje (estado: {$orden->estado_tecnico}).");
        }

        $intervencion = $this->obtenerIntervencionActiva($orden);
        if ($intervencion === null) {
            throw new DomainException('No existe un registro de intervención técnica activa para esta orden.');
        }

        if ((int) $intervencion->id_tecnico !== (int) $tecnico->id_usuario) {
            throw new DomainException('Solo el técnico asignado a este ensamblaje puede modificar o registrar avances.');
        }

        return $intervencion;
    }
}
