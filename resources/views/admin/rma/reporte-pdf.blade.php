<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reporte de Reclamo {{ $rma->codigo_rma }} — InfoMeta</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #172333;
            background: #FFFFFF;
            padding: 28px;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .actions { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 16px; }
        .btn-blue { padding: 8px 14px; border-radius: 6px; border: none; background: #2563EB; color: #FFFFFF; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-white { padding: 8px 14px; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 12px; font-weight: 600; cursor: pointer; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #172333; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: 700; }
        .sub { font-size: 11.5px; color: #697586; margin-top: 2px; }
        .mono { font-family: 'JetBrains Mono', Consolas, monospace; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 20px; background: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px; }
        .k { font-size: 10px; font-weight: 700; color: #697586; text-transform: uppercase; letter-spacing: 0.05em; }
        .v { font-size: 13px; font-weight: 600; color: #172333; margin-top: 2px; }
        .box { border: 1px solid #E5E9EF; border-radius: 8px; padding: 14px 16px; margin-bottom: 14px; }
        .box h3 { font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .evids { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
        .evids img { width: 140px; height: 110px; object-fit: cover; border-radius: 6px; border: 1px solid #CBD5E1; }
        .foot { margin-top: 24px; padding-top: 12px; border-top: 1px solid #E2E8F0; font-size: 11px; color: #697586; display: flex; justify-content: space-between; }
        @media print {
            body { padding: 12px; }
            .actions { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" class="btn-white" onclick="window.close()">Cerrar</button>
        <button type="button" class="btn-blue" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <div class="head">
        <div>
            <div class="brand">InfoMeta — Reporte de Reclamo de Garantía (RMA)</div>
            <div class="sub">Alto San Pedro · Santa Cruz, Bolivia · Servicio Posventa</div>
        </div>
        <div style="text-align: right;">
            <div class="mono" style="font-size: 16px; font-weight: 700;">{{ $rma->codigo_rma }}</div>
            <div class="sub">Emitido: {{ now()->format('d/m/Y H:i') }} BOT</div>
        </div>
    </div>

    <div class="grid">
        <div><div class="k">Proveedor</div><div class="v">{{ $rma->proveedor?->razon_social ?? '—' }}</div></div>
        <div><div class="k">Referencia de Reclamación</div><div class="v mono">{{ $rma->referencia_reclamo ?: 'Pendiente' }}</div></div>
        <div><div class="k">Producto</div><div class="v">{{ $rma->producto?->nombre ?? $rma->sku }}</div></div>
        <div><div class="k">Código SKU / S/N Defectuoso</div><div class="v mono">{{ $rma->sku }} · {{ $rma->numero_serie_defectuoso ?: 'Sin S/N' }}</div></div>
        <div><div class="k">Cliente / Origen</div><div class="v">{{ $rma->cliente?->nombre_razon_social ?? 'Stock Propio InfoMeta' }} ({{ $rma->origen }})</div></div>
        <div><div class="k">Documento Original</div><div class="v mono">{{ $rma->codigo_ord_origen ?? $rma->codigo_rep_origen ?? 'Almacén InfoMeta' }}</div></div>
        <div><div class="k">Fecha de Recepción</div><div class="v">{{ $rma->created_at?->format('d/m/Y H:i') ?? '—' }}</div></div>
        <div><div class="k">Estado Actual</div><div class="v">{{ $rma->estado }}</div></div>
    </div>

    <div class="box">
        <h3>Falla Reportada y Condición Física</h3>
        <p>{{ $rma->descripcion_falla }}</p>
    </div>

    @if ($rma->evaluacion_tecnica)
        <div class="box">
            <h3>Evaluación Técnica y Notas de Seguimiento</h3>
            <p style="white-space: pre-line;">{{ $rma->evaluacion_tecnica }}</p>
        </div>
    @endif

    @if ($evidencias->isNotEmpty())
        <div class="box">
            <h3>Evidencias Fotográficas Adjuntas ({{ $evidencias->count() }})</h3>
            <div class="evids">
                @foreach ($evidencias as $ev)
                    <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="Evidencia RMA" />
                @endforeach
            </div>
        </div>
    @endif

    <div class="foot">
        <span>Responsable administrativo: {{ $rma->administrador?->nombre_completo ?? 'Administrador' }}</span>
        <span>InfoMeta · Control de Garantías y Cuarentena</span>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
