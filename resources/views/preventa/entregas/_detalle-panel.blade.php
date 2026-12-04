@php
    $dTipo = $detalle['tipo'];
    $dCodigo = $detalle['codigo'];
    $dDiag = $detalle['diagnostico'];
    $dOrden = $detalle['orden'];
    $dRep = $detalle['reparacion'];
    $dRma = $detalle['rma'];
    $dActa = $detalle['actaRegistrada'] ?? null;
    $dProgreso = $detalle['progresoSeries'];
    $dSeriesDisp = $detalle['seriesDisponiblesPorSku'];
    $dEvidencias = $detalle['evidenciasEtiquetas'] ?? collect();
    $dUrlMovil = $detalle['urlMovil'];
    $dQrSvg = $detalle['qrSvg'];
    $dClienteNombre = $detalle['clienteNombre'];
    $dClienteCi = $detalle['clienteCi'];
    $dTipoLabel = $detalle['tipoOperacionLabel'];
    $dEstFin = $detalle['estadoFinanciero'];
    $dEstTec = $detalle['estadoTecnico'];
    $dFilas = $detalle['filasProductos'];

    $seriesListas = $dProgreso ? $dProgreso['completo'] : true;
    $totalReqSn = $dProgreso ? (int) $dProgreso['total_requeridos'] : 0;
    $totalRegSn = $dProgreso ? (int) $dProgreso['total_registrados'] : 0;
    $faltantesSn = max(0, $totalReqSn - $totalRegSn);
    $puedeConfirmar = $dDiag['habilitado'] && $seriesListas;
    $requiereCapturaSn = $dOrden && $dOrden->tipo_orden === 'Venta Directa' && $dProgreso && ! $dProgreso['completo'] && $dDiag['habilitado'];
    $returnUrlSeries = $returnUrlSeries ?? route('preventa.entregas.show', [$dTipo, $dCodigo]);
@endphp

<div class="ent-detail-grid">
    {{-- ===================================================================== --}}
    {{-- COLUMNA IZQUIERDA (7 cols): Información de la operación y Productos   --}}
    {{-- ===================================================================== --}}
    <div class="ent-col-left">
        <section class="ent-card">
            <div class="ent-card-header">
                <h2 style="font-size: 15px; font-weight: 600; color: #172333; margin: 0;">Información de la operación</h2>
                @if ($dDiag['habilitado'])
                    <span class="ent-pill ent-pill-ok">
                        <span class="ent-dot" style="background: #16805E;"></span>
                        <span>Habilitada para entrega</span>
                    </span>
                @else
                    <span class="ent-pill ent-pill-warn">
                        <span class="ent-dot" style="background: #A46B11;"></span>
                        <span>Bloqueada</span>
                    </span>
                @endif
            </div>

            <div class="ent-card-body">
                {{-- Datos resumidos en 3 bloques --}}
                <div class="ent-meta-3">
                    <div>
                        <div class="ent-meta-kicker">Cliente</div>
                        <div class="ent-meta-val">{{ $dClienteNombre }}</div>
                        <div class="ent-meta-sub code-mono">CI/NIT: {{ $dClienteCi }}</div>
                    </div>
                    <div>
                        <div class="ent-meta-kicker">Código original</div>
                        <div class="ent-meta-val code-mono" style="color: #2264E5;">{{ $dCodigo }}</div>
                        <div class="ent-meta-sub">{{ $dTipoLabel }}</div>
                    </div>
                    <div>
                        <div class="ent-meta-kicker">Estados verificados</div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 4px;">
                            <span class="ent-pill {{ in_array($dEstFin, ['Pagada', 'Sin Cargo', 'Garantía'], true) ? 'ent-pill-ok' : 'ent-pill-warn' }}">
                                {{ $dEstFin }}
                            </span>
                            <span class="ent-pill ent-pill-neutral">{{ $dEstTec }}</span>
                        </div>
                    </div>
                </div>

                {{-- Tabla compacta de 4 columnas: Producto | Cant. | Trazabilidad S/N | Acción --}}
                <div>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; flex-wrap: wrap;">
                        <div class="ent-meta-kicker">Productos o equipo a entregar</div>
                        @if ($dOrden && $totalReqSn > 0)
                            <span class="ent-pill {{ $seriesListas ? 'ent-pill-ok' : 'ent-pill-warn' }}">
                                {{ $totalRegSn }} / {{ $totalReqSn }} S/N registrados
                            </span>
                        @endif
                    </div>

                    <div class="ent-table-wrap">
                        <table class="ent-subtable">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th style="text-align: center; width: 58px;">Cant.</th>
                                    <th>Trazabilidad S/N</th>
                                    <th style="text-align: right; width: 155px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dFilas as $fila)
                                    @php
                                        $payloadComp = json_encode([
                                            'sku' => $fila['sku'],
                                            'nombre' => $fila['nombre'],
                                            'marca' => $fila['marca'] ?? '',
                                            'pendientes' => (int) ($fila['pendientes_sku'] ?? $fila['cantidad']),
                                            'requerida' => (int) ($fila['cantidad_requerida'] ?? $fila['cantidad']),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="ent-prod-cell">
                                                <span class="ent-prod-name">{{ $fila['nombre'] }}</span>
                                                <span class="ent-prod-sku">{{ $fila['sku'] }}</span>
                                            </div>
                                        </td>
                                        <td style="text-align: center; font-weight: 600; color: #172333;">
                                            {{ $fila['cantidad'] }}
                                        </td>
                                        <td>
                                            @if (! ($fila['requiere_serie'] ?? false))
                                                <span class="ent-pill ent-pill-neutral">
                                                    {{ $fila['sn'] && $fila['sn'] !== 'No aplica' ? $fila['sn'] : 'No requiere S/N' }}
                                                </span>
                                            @elseif ($fila['pendiente'] ?? false)
                                                <span class="ent-pill ent-pill-warn">
                                                    <span class="ent-dot" style="background: #A46B11;"></span>
                                                    <span>Pendiente ({{ $fila['cantidad_registrada'] }}/{{ $fila['cantidad_requerida'] }})</span>
                                                </span>
                                            @else
                                                <div class="ent-sn-ready">
                                                    <span
                                                        class="code-mono"
                                                        style="display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 6px; background: #F1F5F9; border: 1px solid #CBD5E1; font-size: 11.5px; font-weight: 700; color: #0F172A;"
                                                    >
                                                        {{ $fila['sn'] }}
                                                    </span>
                                                    @if (! empty($fila['foto_url']))
                                                        <button
                                                            type="button"
                                                            class="ent-thumb-btn"
                                                            title="Ver foto de etiqueta WebP"
                                                            data-url="{{ $fila['foto_url'] }}"
                                                            data-titulo="{{ $fila['nombre'] }}"
                                                            data-sn="{{ $fila['sn'] }}"
                                                            data-peso="{{ $fila['foto_peso_kb'] ?? '' }}"
                                                            onclick="abrirModalFotoEntrega(this)"
                                                        >
                                                            <img src="{{ $fila['foto_url'] }}" alt="Etiqueta {{ $fila['sn'] }}" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            data-url="{{ $fila['foto_url'] }}"
                                                            data-titulo="{{ $fila['nombre'] }}"
                                                            data-sn="{{ $fila['sn'] }}"
                                                            data-peso="{{ $fila['foto_peso_kb'] ?? '' }}"
                                                            onclick="abrirModalFotoEntrega(this)"
                                                            style="padding: 3px 8px; border-radius: 6px; border: 1px solid #BFDBFE; background: #EFF6FF; color: #1D4ED8; font-family: inherit; font-size: 11px; font-weight: 600; cursor: pointer; white-space: nowrap;"
                                                        >
                                                            Ver foto
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td style="text-align: right;">
                                            @if ($requiereCapturaSn && ($fila['pendiente'] ?? false))
                                                <button
                                                    type="button"
                                                    class="ent-btn-sn-row"
                                                    data-comp="{{ $payloadComp }}"
                                                    onclick="abrirModalRegistrarSnEntrega(JSON.parse(this.dataset.comp))"
                                                >
                                                    + Registrar S/N y Foto
                                                </button>
                                            @elseif ($fila['pendiente'] ?? false)
                                                <span class="ent-pill ent-pill-warn">Pendiente</span>
                                            @else
                                                <span class="ent-pill ent-pill-ok">✓ Listo</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tira compacta de evidencias fotográficas registradas (solo si existen) --}}
                @if ($dEvidencias->isNotEmpty())
                    <div class="ent-evidencias-strip">
                        <div class="ent-meta-kicker">Evidencias fotográficas registradas ({{ $dEvidencias->count() }})</div>
                        <div class="ent-evidencias-grid">
                            @foreach ($dEvidencias as $ev)
                                <button
                                    type="button"
                                    class="ent-ev-item"
                                    data-url="{{ $ev['url'] }}"
                                    data-titulo="{{ $ev['nombre'] }}"
                                    data-sn="{{ $ev['numero_serie'] }}"
                                    data-peso="{{ $ev['peso_kb'] ?? '' }}"
                                    onclick="abrirModalFotoEntrega(this)"
                                >
                                    <img src="{{ $ev['url'] }}" alt="Etiqueta {{ $ev['numero_serie'] }}" class="ent-ev-thumb" />
                                    <div style="min-width: 0; flex: 1;">
                                        <div class="code-mono" style="font-size: 11.5px; font-weight: 700; color: #172333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            {{ $ev['numero_serie'] }}
                                        </div>
                                        <div style="font-size: 11px; color: #697586; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                                            {{ $ev['sku'] }}{{ ! empty($ev['peso_kb']) ? ' · ' . $ev['peso_kb'] . ' KB WebP' : '' }}
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Banner informativo azul --}}
                <div class="ent-info-blue">
                    <span style="font-weight: 700;">ⓘ</span>
                    <span>
                        @if ($dTipo === 'ord')
                            Orden pagada en Caja. Verifica las unidades y evidencias S/N antes de confirmar el retiro.
                        @elseif ($dTipo === 'rep')
                            Orden de servicio técnico validada. Comprueba accesorios y conformidad del equipo antes de emitir el acta.
                        @else
                            Expediente de garantía RMA resuelto. Verifica el número de serie entregado al cliente antes de cerrar.
                        @endif
                    </span>
                </div>
            </div>
        </section>
    </div>

    {{-- ===================================================================== --}}
    {{-- COLUMNA DERECHA (5 cols): Confirmación de recepción / Acta emitida    --}}
    {{-- ===================================================================== --}}
    <div class="ent-col-right">
        <section class="ent-card">
            <div class="ent-card-header">
                <h2 style="font-size: 15px; font-weight: 600; color: #172333; margin: 0;">
                    {{ $dActa ? 'Comprobante de entrega confirmada' : 'Confirmación de recepción' }}
                </h2>
                @if ($dActa)
                    <span class="ent-pill ent-pill-ok">✓ Entregada</span>
                @endif
            </div>

            @if ($dActa)
                <div class="ent-card-body">
                    <div class="ent-ok-banner">
                        <span style="flex-shrink: 0;">✓</span>
                        <span>
                            Entrega física registrada el {{ $dActa->fecha_hora?->format('d/m/Y H:i') ?? '—' }} (Acta #{{ str_pad((string) $dActa->id_entrega, 6, '0', STR_PAD_LEFT) }}).
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 10px; background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 14px 16px;">
                        <div>
                            <div class="ent-meta-kicker">Recibido por</div>
                            <div class="ent-meta-val">{{ $dActa->receptor_nombre }}</div>
                            <div class="ent-meta-sub code-mono">CI: {{ $dActa->receptor_ci }} · {{ $dActa->tipo_receptor }}</div>
                        </div>
                        <div>
                            <div class="ent-meta-kicker">Entregado por</div>
                            <div class="ent-meta-val">{{ $dActa->asesor?->nombre_completo ?? 'Asesor de Ventas' }}</div>
                        </div>
                        @if (filled($dActa->observaciones))
                            <div>
                                <div class="ent-meta-kicker">Observaciones</div>
                                <div style="font-size: 12.5px; color: #334155; margin-top: 3px; line-height: 1.45;">
                                    <x-texto-estructurado :texto="$dActa->observaciones" />
                                </div>
                            </div>
                        @endif
                    </div>

                    <a
                        href="{{ route('preventa.entregas.acta', $dActa->id_entrega) }}"
                        class="ent-confirm-btn"
                        style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;"
                    >
                        Ver Acta de Entrega Completa →
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('preventa.entregas.confirmar', [$dTipo, $dCodigo]) }}" class="ent-card-body" id="formConfirmarEntrega">
                    @csrf

                    @error('foto_etiqueta')
                        <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 9px; padding: 11px 14px; color: #B91C1C; font-size: 12.5px; font-weight: 600; line-height: 1.45;">
                            {{ $message }}
                        </div>
                    @enderror

                    <div id="entConfirmacionFotoError" style="display: none; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 9px; padding: 11px 14px; color: #B91C1C; font-size: 12.5px; font-weight: 600; line-height: 1.45;">
                        Debes subir una fotografía legible de la etiqueta del número de serie (S/N) para poder confirmar.
                    </div>

                    @if (! $dDiag['habilitado'])
                        <div class="banner-danger" style="font-size: 12.5px;">
                            {{ $dDiag['motivo'] }}
                        </div>
                    @elseif (! $seriesListas)
                        <div class="ent-warn-banner">
                            <span style="flex-shrink: 0;">⚠</span>
                            <span>
                                Faltan {{ $faltantesSn }} de {{ $totalReqSn }} números de serie y fotografías obligatorias para habilitar la entrega.
                            </span>
                        </div>
                    @else
                        <div class="ent-ok-banner">
                            <span style="flex-shrink: 0;">✓</span>
                            <span>Todos los requisitos verificados. Listo para confirmar entrega.</span>
                        </div>
                    @endif

                    <div class="form-group">
                        <label class="form-label" for="receptor_nombre">Nombre de la persona que recibe *</label>
                        <input
                            id="receptor_nombre"
                            type="text"
                            name="receptor_nombre"
                            value="{{ old('receptor_nombre', $dClienteNombre) }}"
                            class="input-control"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="receptor_ci">CI / Documento de identificación *</label>
                        <input
                            id="receptor_ci"
                            type="text"
                            name="receptor_ci"
                            value="{{ old('receptor_ci', $dClienteCi) }}"
                            class="input-control code-mono"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="tipo_receptor">Tipo de receptor *</label>
                        <select id="tipo_receptor" name="tipo_receptor" class="input-control" required>
                            <option value="Titular" @selected(old('tipo_receptor', 'Titular') === 'Titular')>Titular</option>
                            <option value="Tercero autorizado" @selected(old('tipo_receptor') === 'Tercero autorizado')>Tercero autorizado</option>
                        </select>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label class="form-label">Fecha y hora</label>
                            <div class="ent-readonly">{{ now()->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Asesor responsable</label>
                            <div class="ent-readonly" style="font-family: var(--font-sans);">{{ auth()->user()?->nombre_completo }}</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="observaciones_entrega">Observaciones de entrega</label>
                        <textarea
                            id="observaciones_entrega"
                            name="observaciones"
                            rows="2"
                            class="input-control"
                            style="height: auto; padding: 10px 12px;"
                            placeholder="Notas de conformidad, empaque o comentarios opcionales..."
                        >{{ old('observaciones') }}</textarea>
                    </div>

                    <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 12px; color: #334155; line-height: 1.45; cursor: pointer;">
                        <input
                            id="chkConfirmacionEntrega"
                            type="checkbox"
                            name="confirmacion_verificada"
                            value="1"
                            style="margin-top: 2px; width: 16px; height: 16px; accent-color: #2264E5; flex-shrink: 0;"
                            @checked(old('confirmacion_verificada'))
                            required
                        />
                        <span>He verificado la identidad y autorización del receptor, así como la coincidencia de los productos y números de serie correspondientes.</span>
                    </label>

                    <button
                        id="btnConfirmarEntrega"
                        type="submit"
                        class="ent-confirm-btn"
                        data-requisitos-ok="{{ $puedeConfirmar ? '1' : '0' }}"
                        @disabled(! $puedeConfirmar || ! old('confirmacion_verificada'))
                    >
                        ✓ Confirmar Entrega
                    </button>
                </form>
            @endif
        </section>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL 1: CAPTURAR S/N EN MÓVIL (QR)                                       --}}
{{-- ========================================================================= --}}
@if ($requiereCapturaSn && $dQrSvg && $dUrlMovil)
    <div id="modalQrEntrega" class="modal-backdrop" onclick="if (event.target === this) cerrarModalQrEntrega()">
        <div class="modal-card" style="max-width: 460px; display: flex; flex-direction: column; gap: 16px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Capturar S/N en Móvil (QR)</h2>
                    <p class="cell-sub">Escanea con tu teléfono para fotografiar etiquetas S/N directo desde la cámara.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalQrEntrega()" aria-label="Cerrar">×</button>
            </div>

            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 12px; padding: 18px; display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center;">
                <div style="background: #FFFFFF; padding: 12px; border-radius: 12px; border: 1px solid #E2E8F0; display: inline-flex;">
                    {!! $dQrSvg !!}
                </div>

                <div style="display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap;">
                    <span class="ent-selected-pill" style="white-space: nowrap; flex-shrink: 0;">
                        <span class="code-mono" style="font-weight: 700;">{{ $dCodigo }}</span>
                    </span>
                    <span class="ent-pill ent-pill-neutral" id="entQrTimerBadge">
                        Vigencia: 30:00
                    </span>
                </div>

                <p style="font-size: 12px; color: #637085; margin: 0; line-height: 1.45;">
                    Enlace temporal exclusivo para <strong>{{ auth()->user()?->nombre_completo }}</strong>. Al terminar en el teléfono, recarga esta pantalla para confirmar el acta.
                </p>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                <a href="{{ route('preventa.entregas.show', ['tipo' => $dTipo, 'codigo' => $dCodigo, 'abrir_qr' => 1]) }}" class="ent-modal-btn-sec">
                    Renovar QR
                </a>
                <a href="{{ $dUrlMovil }}" class="ent-modal-btn-pri">
                    Abrir en este equipo →
                </a>
            </div>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL 2: REGISTRAR S/N Y FOTO DE ETIQUETA (PRESELECCIONADO)               --}}
{{-- ========================================================================= --}}
@if ($requiereCapturaSn)
    @php
        $seriesModalJs = $dSeriesDisp->map(fn ($col) => $col->pluck('numero_serie')->values());
    @endphp
    <div id="modalRegistrarSnEntrega" class="modal-backdrop" onclick="if (event.target === this) cerrarModalRegistrarSnEntrega()">
        <div class="modal-card" style="max-width: 500px; display: flex; flex-direction: column; gap: 16px;">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Registrar S/N y Foto de Etiqueta</h2>
                    <p class="cell-sub">Selecciona un S/N disponible o escanea con lector HID y adjunta la fotografía.</p>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalRegistrarSnEntrega()" aria-label="Cerrar">×</button>
            </div>

            <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 12px 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                <div style="min-width: 0; flex: 1;">
                    <div id="entModalProdNombre" style="font-size: 13.5px; font-weight: 700; color: #172333;">—</div>
                    <div id="entModalProdSku" class="code-mono" style="font-size: 11.5px; color: #637085; margin-top: 2px;">—</div>
                </div>
                <span id="entModalProdPend" class="ent-pill ent-pill-warn">Pendiente</span>
            </div>

            <form
                id="formModalSnEntrega"
                method="POST"
                action="{{ route('preventa.entregas.ord.series', $dOrden->codigo_ord) }}"
                enctype="multipart/form-data"
                novalidate
                style="display: flex; flex-direction: column; gap: 14px;"
            >
                @csrf
                <input type="hidden" name="return_url" value="{{ $returnUrlSeries }}" />
                <input type="hidden" id="entModalSkuInput" name="sku" value="" />

                <div class="form-group">
                    <label for="entModalSnSelect" class="form-label">S/N disponibles en almacén</label>
                    <select
                        id="entModalSnSelect"
                        class="input-control code-mono"
                        onchange="seleccionarSnDisponibleEntrega(this.value)"
                    >
                        <option value="">Selecciona un S/N disponible...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="entModalSnInput" class="form-label">Número de serie (S/N) *</label>
                    <input
                        id="entModalSnInput"
                        type="text"
                        name="numero_serie"
                        list="dlEntModalSeries"
                        class="input-control code-mono"
                        placeholder="Escanea con lector HID o escribe el S/N..."
                        autocomplete="off"
                        oninput="sincronizarSelectModalEntrega(this.value)"
                        required
                    />
                    <datalist id="dlEntModalSeries"></datalist>
                    <p id="entModalSnError" style="display: none; margin: 4px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626;"></p>
                </div>

                <div class="form-group">
                    <span class="form-label">Foto de etiqueta S/N *</span>
                    <label for="entModalFotoInput" id="entModalDropzone" class="ent-dropzone">
                        <input
                            id="entModalFotoInput"
                            type="file"
                            name="foto_etiqueta"
                            accept="image/*"
                            style="display: none;"
                            onchange="mostrarPreviewFotoEntrega(this)"
                        />
                        <div id="entModalDropPlaceholder" style="display: flex; flex-direction: column; align-items: center; gap: 6px;">
                            <span class="ent-dropzone-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                    <circle cx="12" cy="13" r="4"></circle>
                                </svg>
                            </span>
                            <span style="font-size: 13px; font-weight: 600; color: #172333;">
                                Seleccionar foto de etiqueta S/N · WebP &lt; 500 KB
                            </span>
                            <span style="font-size: 11.5px; color: #697586;">
                                Haz clic aquí para elegir la imagen (se comprimirá automáticamente).
                            </span>
                        </div>

                        <div id="entModalPreviewBox" class="ent-preview-box">
                            <img id="entModalPreviewImg" src="" alt="Vista previa de etiqueta S/N" class="ent-preview-img" />
                            <div style="min-width: 0; flex: 1;">
                                <div id="entModalPreviewName" style="font-size: 12.5px; font-weight: 600; color: #172333; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></div>
                                <div id="entModalPreviewSize" style="font-size: 11.5px; color: #166534; margin-top: 2px;"></div>
                                <span style="display: inline-block; margin-top: 4px; font-size: 11.5px; font-weight: 600; color: #2264E5;">
                                    Cambiar foto
                                </span>
                            </div>
                        </div>
                    </label>
                    <p id="entModalFotoError" style="display: none; margin: 6px 0 0 0; font-size: 12px; font-weight: 600; color: #DC2626; line-height: 1.4;"></p>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                    <button type="button" class="ent-modal-btn-sec" onclick="cerrarModalRegistrarSnEntrega()">Cancelar</button>
                    <button type="submit" id="btnGuardarSnEntrega" class="ent-modal-btn-pri">
                        Guardar S/N y Foto
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- ========================================================================= --}}
{{-- MODAL 3: VISTA AMPLIADA DE FOTO WEBP REGISTRADA                           --}}
{{-- ========================================================================= --}}
<div id="modalFotoEntrega" class="modal-backdrop" onclick="if (event.target === this) cerrarModalFotoEntrega()">
    <div class="modal-card" style="max-width: 560px; display: flex; flex-direction: column; gap: 14px;">
        <div class="modal-header">
            <div style="min-width: 0;">
                <h2 class="modal-title" id="entFotoModalSn">Evidencia fotográfica</h2>
                <p class="cell-sub" id="entFotoModalMeta">—</p>
            </div>
            <button type="button" class="modal-close" onclick="cerrarModalFotoEntrega()" aria-label="Cerrar">×</button>
        </div>
        <div style="background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 10px; padding: 10px; display: flex; justify-content: center; align-items: center;">
            <img id="entFotoModalImg" src="" alt="Evidencia S/N" style="max-width: 100%; max-height: 65vh; border-radius: 8px; object-fit: contain;" />
        </div>
        <div style="display: flex; justify-content: flex-end;">
            <button type="button" class="ent-modal-btn-sec" onclick="cerrarModalFotoEntrega()">Cerrar</button>
        </div>
    </div>
</div>

<script>
    (function () {
        /* Checkbox reactivo y guardia de Confirmación de Entrega */
        const chkConf = document.getElementById('chkConfirmacionEntrega');
        const btnConf = document.getElementById('btnConfirmarEntrega');
        const formConf = document.getElementById('formConfirmarEntrega');
        function actualizarBtnConfirmarEntrega() {
            if (!btnConf) return;
            const reqOk = btnConf.dataset.requisitosOk === '1';
            btnConf.disabled = !(reqOk && (!chkConf || chkConf.checked));
        }
        if (chkConf) {
            chkConf.addEventListener('change', actualizarBtnConfirmarEntrega);
        }
        if (formConf) {
            formConf.addEventListener('submit', function (ev) {
                if (btnConf && btnConf.dataset.requisitosOk !== '1') {
                    ev.preventDefault();
                    const errTop = document.getElementById('entConfirmacionFotoError');
                    if (errTop) {
                        errTop.style.display = 'block';
                        errTop.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
        }
        actualizarBtnConfirmarEntrega();

        /* Lightbox de evidencias fotográficas */
        window.abrirModalFotoEntrega = function (btn) {
            const modal = document.getElementById('modalFotoEntrega');
            const img = document.getElementById('entFotoModalImg');
            const snEl = document.getElementById('entFotoModalSn');
            const metaEl = document.getElementById('entFotoModalMeta');
            if (!modal || !img || !btn) return;
            img.src = btn.dataset.url || '';
            snEl.textContent = btn.dataset.sn ? ('S/N: ' + btn.dataset.sn) : 'Evidencia fotográfica';
            const peso = btn.dataset.peso ? (' · ' + btn.dataset.peso + ' KB WebP') : '';
            metaEl.textContent = (btn.dataset.titulo || '') + peso;
            modal.classList.add('open');
        };

        window.cerrarModalFotoEntrega = function () {
            document.getElementById('modalFotoEntrega')?.classList.remove('open');
        };

        /* Modal QR con temporizador de vigencia (30 min) */
        let qrRestanteSeg = 30 * 60;
        let qrInterval = null;
        function renderQrTimer() {
            const badge = document.getElementById('entQrTimerBadge');
            if (!badge) return;
            if (qrRestanteSeg <= 0) {
                badge.textContent = 'QR expirado — renueva el código';
                badge.className = 'ent-pill ent-pill-warn';
                return;
            }
            const m = String(Math.floor(qrRestanteSeg / 60)).padStart(2, '0');
            const s = String(qrRestanteSeg % 60).padStart(2, '0');
            badge.textContent = 'Vigencia: ' + m + ':' + s;
        }

        window.abrirModalQrEntrega = function () {
            const modal = document.getElementById('modalQrEntrega');
            if (!modal) return;
            modal.classList.add('open');
            renderQrTimer();
            if (!qrInterval) {
                qrInterval = setInterval(function () {
                    qrRestanteSeg = Math.max(0, qrRestanteSeg - 1);
                    renderQrTimer();
                }, 1000);
            }
        };

        window.cerrarModalQrEntrega = function () {
            document.getElementById('modalQrEntrega')?.classList.remove('open');
        };

        @if ($requiereCapturaSn)
            const SERIES_POR_SKU_ENT = {!! json_encode($seriesModalJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

            window.abrirModalRegistrarSnEntrega = function (comp) {
                const modal = document.getElementById('modalRegistrarSnEntrega');
                if (!modal || !comp) return;

                document.getElementById('entModalSkuInput').value = comp.sku || '';
                document.getElementById('entModalProdNombre').textContent = comp.nombre || comp.sku;
                document.getElementById('entModalProdSku').textContent = comp.sku + (comp.marca ? (' · ' + comp.marca) : '');
                document.getElementById('entModalProdPend').textContent = 'Faltan ' + comp.pendientes + ' de ' + comp.requerida;

                const lista = Array.isArray(SERIES_POR_SKU_ENT[comp.sku]) ? SERIES_POR_SKU_ENT[comp.sku] : [];
                const sel = document.getElementById('entModalSnSelect');
                if (sel) {
                    sel.innerHTML = '';
                    if (lista.length > 0) {
                        const ph = document.createElement('option');
                        ph.value = '';
                        ph.textContent = 'Seleccionar S/N de almacén (' + lista.length + ' disponibles)...';
                        sel.appendChild(ph);
                        lista.forEach(function (sn) {
                            const opt = document.createElement('option');
                            opt.value = sn;
                            opt.textContent = sn;
                            sel.appendChild(opt);
                        });
                        sel.disabled = false;
                        sel.value = '';
                    } else {
                        const emptyOpt = document.createElement('option');
                        emptyOpt.value = '';
                        emptyOpt.textContent = 'Sin unidades serializadas disponibles en almacén';
                        emptyOpt.disabled = true;
                        emptyOpt.selected = true;
                        sel.appendChild(emptyOpt);
                        sel.disabled = true;
                    }
                }

                const dl = document.getElementById('dlEntModalSeries');
                if (dl) {
                    dl.innerHTML = '';
                    lista.forEach(function (sn) {
                        const opt = document.createElement('option');
                        opt.value = sn;
                        dl.appendChild(opt);
                    });
                }

                const snInp = document.getElementById('entModalSnInput');
                const fotoInp = document.getElementById('entModalFotoInput');
                const dz = document.getElementById('entModalDropzone');
                const phBox = document.getElementById('entModalDropPlaceholder');
                const pvBox = document.getElementById('entModalPreviewBox');

                if (snInp) {
                    snInp.value = '';
                    snInp.style.borderColor = '';
                    snInp.style.boxShadow = '';
                }
                if (fotoInp) fotoInp.value = '';
                if (dz) {
                    dz.classList.remove('has-file');
                    dz.style.borderColor = '';
                    dz.style.background = '';
                }
                if (phBox) phBox.style.display = 'flex';
                if (pvBox) pvBox.classList.remove('visible');
                const snErr = document.getElementById('entModalSnError');
                const fotoErr = document.getElementById('entModalFotoError');
                if (snErr) { snErr.textContent = ''; snErr.style.display = 'none'; }
                if (fotoErr) { fotoErr.textContent = ''; fotoErr.style.display = 'none'; }

                modal.classList.add('open');
                setTimeout(function () { snInp?.focus(); }, 60);
            };

            window.cerrarModalRegistrarSnEntrega = function () {
                document.getElementById('modalRegistrarSnEntrega')?.classList.remove('open');
            };

            window.seleccionarSnDisponibleEntrega = function (val) {
                const snInp = document.getElementById('entModalSnInput');
                if (!snInp || !val) return;
                snInp.value = val;
                snInp.style.borderColor = '';
                snInp.style.boxShadow = '';
                const snErr = document.getElementById('entModalSnError');
                if (snErr) { snErr.textContent = ''; snErr.style.display = 'none'; }
                snInp.focus();
            };

            window.sincronizarSelectModalEntrega = function (val) {
                const snInp = document.getElementById('entModalSnInput');
                const snErr = document.getElementById('entModalSnError');
                if (snInp) {
                    snInp.style.borderColor = '';
                    snInp.style.boxShadow = '';
                }
                if (snErr) { snErr.textContent = ''; snErr.style.display = 'none'; }
                const sel = document.getElementById('entModalSnSelect');
                if (!sel || sel.disabled) return;
                const norm = String(val || '').trim().toUpperCase();
                const match = Array.from(sel.options).find(function (opt) { return opt.value.toUpperCase() === norm; });
                sel.value = match ? match.value : '';
            };

            window.mostrarPreviewFotoEntrega = function (input) {
                const dz = document.getElementById('entModalDropzone');
                const phBox = document.getElementById('entModalDropPlaceholder');
                const pvBox = document.getElementById('entModalPreviewBox');
                const img = document.getElementById('entModalPreviewImg');
                const nameEl = document.getElementById('entModalPreviewName');
                const sizeEl = document.getElementById('entModalPreviewSize');
                const fotoErr = document.getElementById('entModalFotoError');

                if (!input || !input.files || !input.files[0]) {
                    dz?.classList.remove('has-file');
                    if (phBox) phBox.style.display = 'flex';
                    pvBox?.classList.remove('visible');
                    return;
                }

                if (dz) {
                    dz.style.borderColor = '';
                    dz.style.background = '';
                }
                if (fotoErr) {
                    fotoErr.textContent = '';
                    fotoErr.style.display = 'none';
                }

                const file = input.files[0];
                if (nameEl) nameEl.textContent = file.name;
                if (sizeEl) sizeEl.textContent = Math.max(1, Math.round(file.size / 1024)) + ' KB · se comprimirá a WebP < 500 KB';

                const reader = new FileReader();
                reader.onload = function (e) {
                    if (img) img.src = e.target.result;
                    dz?.classList.add('has-file');
                    if (phBox) phBox.style.display = 'none';
                    pvBox?.classList.add('visible');
                };
                reader.readAsDataURL(file);
            };

            const formModalSn = document.getElementById('formModalSnEntrega');
            if (formModalSn) {
                formModalSn.addEventListener('submit', function (ev) {
                    const snInp = document.getElementById('entModalSnInput');
                    const snErr = document.getElementById('entModalSnError');
                    const fotoInp = document.getElementById('entModalFotoInput');
                    const dz = document.getElementById('entModalDropzone');
                    const fotoErr = document.getElementById('entModalFotoError');
                    let valido = true;

                    if (!snInp || !snInp.value.trim()) {
                        valido = false;
                        if (snInp) {
                            snInp.style.borderColor = '#EF4444';
                            snInp.style.boxShadow = '0 0 0 2px rgba(239, 68, 68, 0.22)';
                        }
                        if (snErr) {
                            snErr.textContent = 'Ingresa o selecciona el número de serie (S/N) de la unidad.';
                            snErr.style.display = 'block';
                        }
                    }

                    if (!fotoInp || !fotoInp.files || fotoInp.files.length === 0) {
                        valido = false;
                        if (dz) {
                            dz.style.borderColor = '#EF4444';
                            dz.style.background = '#FEF2F2';
                        }
                        if (fotoErr) {
                            fotoErr.textContent = 'Debes subir una fotografía legible de la etiqueta del número de serie (S/N) para poder confirmar.';
                            fotoErr.style.display = 'block';
                        }
                    }

                    if (!valido) {
                        ev.preventDefault();
                        if (!snInp?.value.trim()) {
                            snInp?.focus();
                        } else {
                            dz?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return;
                    }

                    const btn = document.getElementById('btnGuardarSnEntrega');
                    if (btn) {
                        btn.disabled = true;
                        btn.textContent = 'Comprimiendo y guardando...';
                    }
                });
            }

            if ({{ request()->boolean('abrir_qr') ? 'true' : 'false' }}) {
                abrirModalQrEntrega();
            }
        @endif

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                cerrarModalQrEntrega();
                cerrarModalFotoEntrega();
                if (typeof cerrarModalRegistrarSnEntrega === 'function') {
                    cerrarModalRegistrarSnEntrega();
                }
            }
        });
    })();
</script>
