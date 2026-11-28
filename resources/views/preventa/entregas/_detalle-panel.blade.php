@php
    $dTipo = $detalle['tipo'];
    $dCodigo = $detalle['codigo'];
    $dDiag = $detalle['diagnostico'];
    $dOrden = $detalle['orden'];
    $dRep = $detalle['reparacion'];
    $dRma = $detalle['rma'];
    $dProgreso = $detalle['progresoSeries'];
    $dSeriesDisp = $detalle['seriesDisponiblesPorSku'];
    $dUrlMovil = $detalle['urlMovil'];
    $dQrSvg = $detalle['qrSvg'];
    $dClienteNombre = $detalle['clienteNombre'];
    $dClienteCi = $detalle['clienteCi'];
    $dTipoLabel = $detalle['tipoOperacionLabel'];
    $dEstFin = $detalle['estadoFinanciero'];
    $dEstTec = $detalle['estadoTecnico'];
    $dFilas = $detalle['filasProductos'];

    $seriesListas = $dProgreso ? $dProgreso['completo'] : true;
    $puedeConfirmar = $dDiag['habilitado'] && $seriesListas;
    $requiereCapturaSn = $dOrden && $dOrden->tipo_orden === 'Venta Directa' && $dProgreso && ! $dProgreso['completo'] && $dDiag['habilitado'];
    $returnUrlSeries = $returnUrlSeries ?? route('preventa.entregas', ['seleccion' => $dTipo . ':' . $dCodigo]) . '#panel-detalle-entrega';
@endphp

<div class="ent-detail-section">
    <div class="ent-detail-top">
        <div>
            <h2 style="font-size: 18px; font-weight: 600; color: #172333;">Detalle y confirmación de entrega</h2>
            <p style="font-size: 12.5px; color: #697586; margin-top: 2px;">
                Selecciona una operación de la tabla para comprobar sus requisitos.
            </p>
        </div>
        <span class="ent-selected-pill">
            <span class="code-mono" style="font-weight: 700;">{{ $dCodigo }}</span>
            <span>·</span>
            <span>{{ $dTipoLabel }}</span>
        </span>
    </div>

    <div class="ent-detail-grid">
        <!-- Columna Izquierda: Información de la operación -->
        <section class="ent-card">
            <div class="ent-card-header">
                <h3 style="font-size: 15px; font-weight: 600; color: #172333;">Información de la operación</h3>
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
                <!-- Grid 3 columnas -->
                <div class="ent-meta-3">
                    <div>
                        <div class="ent-meta-kicker">CLIENTE</div>
                        <div class="ent-meta-val">{{ $dClienteNombre }}</div>
                        <div class="ent-meta-sub code-mono">CI/NIT: {{ $dClienteCi }}</div>
                    </div>
                    <div>
                        <div class="ent-meta-kicker">CÓDIGO ORIGINAL</div>
                        <div class="ent-meta-val code-mono" style="color: #2264E5;">{{ $dCodigo }}</div>
                        <div class="ent-meta-sub">{{ $dTipoLabel }}</div>
                    </div>
                    <div>
                        <div class="ent-meta-kicker">ESTADOS VERIFICADOS</div>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 4px;">
                            <span class="ent-pill {{ in_array($dEstFin, ['Pagada', 'Sin Cargo', 'Garantía'], true) ? 'ent-pill-ok' : 'ent-pill-warn' }}">
                                {{ $dEstFin }}
                            </span>
                            <span class="ent-pill ent-pill-neutral">{{ $dEstTec }}</span>
                        </div>
                    </div>
                </div>

                <!-- Tabla PRODUCTOS O EQUIPO A ENTREGAR -->
                <div>
                    <div class="ent-meta-kicker" style="margin-bottom: 10px;">PRODUCTOS O EQUIPO A ENTREGAR</div>
                    <div class="table-responsive" style="border: 1px solid #E5E9EF; border-radius: 8px;">
                        <table class="ent-subtable">
                            <thead>
                                <tr>
                                    <th>Producto / equipo</th>
                                    <th>Código SKU</th>
                                    <th style="text-align: center;">Cant.</th>
                                    <th>Número de serie (S/N)</th>
                                    <th>Verificación</th>
                                    <th style="text-align: center;">Foto S/N</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dFilas as $fila)
                                    <tr>
                                        <td style="font-weight: 600; color: #172333;">{{ $fila['nombre'] }}</td>
                                        <td><span class="code-mono" style="font-size: 11.5px; color: #697586;">{{ $fila['sku'] }}</span></td>
                                        <td style="text-align: center; font-weight: 600;">{{ $fila['cantidad'] }}</td>
                                        <td>
                                            <span class="code-mono" style="font-size: 11.5px; color: {{ $fila['verificacion_ok'] ? '#172333' : '#A46B11' }};">
                                                {{ $fila['sn'] }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($fila['verificacion_ok'])
                                                <span class="ent-pill ent-pill-ok">
                                                    <span class="ent-dot" style="background: #16805E;"></span>
                                                    <span>{{ $fila['verificacion'] }}</span>
                                                </span>
                                            @else
                                                <span class="ent-pill ent-pill-warn">
                                                    <span class="ent-dot" style="background: #A46B11;"></span>
                                                    <span>{{ $fila['verificacion'] }}</span>
                                                </span>
                                            @endif
                                        </td>
                                        <td style="text-align: center;">
                                            @if ($fila['tiene_foto'])
                                                <span title="Foto WebP registrada" style="display: inline-flex; width: 22px; height: 22px; border-radius: 9999px; background: #E9F7EF; color: #16805E; align-items: center; justify-content: center;">
                                                    ✓
                                                </span>
                                            @elseif ($fila['foto_aplica'])
                                                <span title="Foto S/N pendiente" style="color: #A46B11; font-weight: 700;">!</span>
                                            @else
                                                <span style="color: #9CA3AF;">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Bloque integrado de captura S/N + WebP para Ventas Directas con S/N pendiente -->
                @if ($requiereCapturaSn)
                    <div style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; padding: 16px; display: flex; flex-direction: column; gap: 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div>
                                <div style="font-size: 13.5px; font-weight: 700; color: #92400E;">
                                    Captura obligatoria de S/N y Foto Etiqueta WebP (Venta Directa)
                                </div>
                                <div style="font-size: 12px; color: #92400E; margin-top: 2px;">
                                    Registradas {{ $dProgreso['total_registrados'] }} de {{ $dProgreso['total_requeridos'] }} unidades serializadas. Completa los S/N para habilitar «Confirmar Entrega».
                                </div>
                            </div>
                            @if ($dUrlMovil)
                                <a href="{{ $dUrlMovil }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                    Abrir captura móvil QR
                                </a>
                            @endif
                        </div>

                        <div style="display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 16px; align-items: start;">
                            <form method="POST" action="{{ route('preventa.entregas.ord.series', $dOrden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px;">
                                @csrf
                                <input type="hidden" name="return_url" value="{{ $returnUrlSeries }}" />

                                <div class="form-group">
                                    <label class="form-label">Producto serializado pendiente *</label>
                                    <select id="ent_sku_inline" name="sku" class="input-control" onchange="cargarDatalistEntregaInline()" required>
                                        @foreach ($dProgreso['items'] as $it)
                                            @if ($it['requiere_serie'] && $it['pendientes'] > 0)
                                                <option value="{{ $it['sku'] }}">{{ $it['sku'] }} — {{ $it['nombre'] }} (Faltan {{ $it['pendientes'] }})</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label class="form-label">Número de serie (S/N) *</label>
                                        <input type="text" name="numero_serie" list="dlEntSeriesInline" class="input-control code-mono" placeholder="Escanear o elegir S/N..." required />
                                        <datalist id="dlEntSeriesInline"></datalist>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Foto etiqueta (WebP &lt; 500 KB) *</label>
                                        <input type="file" name="foto_etiqueta" accept="image/*" class="input-control" style="padding-top: 7px;" required />
                                    </div>
                                </div>

                                <div>
                                    <button type="submit" class="btn btn-primary btn-sm">Vincular S/N y Foto WebP</button>
                                </div>
                            </form>

                            @if ($dQrSvg)
                                <div style="padding: 8px; background: #FFFFFF; border: 1px solid #E5E9EF; border-radius: 8px; text-align: center;">
                                    {!! $dQrSvg !!}
                                    <div style="font-size: 10.5px; color: #697586; margin-top: 4px;">Handoff QR móvil</div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Banner informativo azul -->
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

        <!-- Columna Derecha: Confirmación de recepción -->
        <section class="ent-card">
            <div class="ent-card-header">
                <h3 style="font-size: 15px; font-weight: 600; color: #172333;">Confirmación de recepción</h3>
            </div>

            <form method="POST" action="{{ route('preventa.entregas.confirmar', [$dTipo, $dCodigo]) }}" class="ent-card-body">
                @csrf

                @if (! $dDiag['habilitado'])
                    <div class="banner-danger" style="font-size: 12.5px;">
                        {{ $dDiag['motivo'] }}
                    </div>
                @elseif (! $seriesListas)
                    <div class="banner-warning" style="font-size: 12.5px;">
                        <strong>S/N pendiente:</strong> Registra los números de serie y fotos WebP a la izquierda para habilitar la confirmación.
                    </div>
                @else
                    <div class="ent-ok-banner">
                        ✓ Todos los requisitos están cumplidos. Se puede registrar la entrega física.
                    </div>
                @endif

                <div class="form-group">
                    <label class="form-label">Nombre de la persona que recibe *</label>
                    <input
                        type="text"
                        name="receptor_nombre"
                        value="{{ old('receptor_nombre', $dClienteNombre) }}"
                        class="input-control"
                        required
                    />
                </div>

                <div class="form-group">
                    <label class="form-label">CI / Documento de identificación *</label>
                    <input
                        type="text"
                        name="receptor_ci"
                        value="{{ old('receptor_ci', $dClienteCi) }}"
                        class="input-control code-mono"
                        required
                    />
                </div>

                <div class="form-group">
                    <label class="form-label">Tipo de receptor *</label>
                    <select name="tipo_receptor" class="input-control" required>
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
                    <label class="form-label">Observaciones de entrega</label>
                    <textarea
                        name="observaciones"
                        rows="2"
                        class="input-control"
                        style="height: auto; padding: 10px 12px;"
                        placeholder="Notas de conformidad, empaque o comentarios opcionales..."
                    >{{ old('observaciones') }}</textarea>
                </div>

                <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 12px; color: #334155; line-height: 1.45; cursor: pointer;">
                    <input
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
                    type="submit"
                    class="ent-confirm-btn"
                    @disabled(! $puedeConfirmar)
                    style="{{ ! $puedeConfirmar ? 'opacity: 0.5; cursor: not-allowed;' : '' }}"
                >
                    ✓ Confirmar Entrega
                </button>
            </form>
        </section>
    </div>
</div>

@if ($requiereCapturaSn)
    @php
        $seriesInlineJs = $dSeriesDisp->map(fn ($col) => $col->pluck('numero_serie')->values());
    @endphp
    <script>
        const seriesDispInline = {!! json_encode($seriesInlineJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        function cargarDatalistEntregaInline() {
            const sku = document.getElementById('ent_sku_inline')?.value;
            const dl = document.getElementById('dlEntSeriesInline');
            if (!dl) return;
            const arr = (sku && seriesDispInline[sku]) ? seriesDispInline[sku] : [];
            dl.innerHTML = arr.map(s => `<option value="${s}"></option>`).join('');
        }
        cargarDatalistEntregaInline();
    </script>
@endif
