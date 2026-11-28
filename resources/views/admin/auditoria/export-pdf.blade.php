<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reporte de Auditoría de Inventario — InfoMeta</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #172333;
            background: #FFFFFF;
            padding: 28px;
            font-size: 12px;
            line-height: 1.45;
        }
        .rep-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #172333;
            padding-bottom: 14px;
            margin-bottom: 18px;
            gap: 16px;
        }
        .rep-brand { font-size: 20px; font-weight: 700; color: #172333; }
        .rep-sub { font-size: 11.5px; color: #697586; margin-top: 3px; }
        .rep-meta { text-align: right; font-size: 11px; color: #475569; }
        .rep-filters {
            background: #F8FAFC;
            border: 1px solid #E5E9EF;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 11.5px;
        }
        .rep-section-title {
            font-size: 14px;
            font-weight: 700;
            margin: 18px 0 8px;
            color: #172333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th {
            background: #F1F5F9;
            color: #475569;
            font-size: 10.5px;
            font-weight: 700;
            text-align: left;
            padding: 8px 10px;
            border: 1px solid #E2E8F0;
        }
        td {
            padding: 7px 10px;
            border: 1px solid #E2E8F0;
            vertical-align: top;
            font-size: 11px;
        }
        .mono { font-family: 'JetBrains Mono', Consolas, monospace; }
        .rep-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }
        .btn-print {
            padding: 8px 14px;
            border-radius: 6px;
            border: none;
            background: #2563EB;
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-close {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .rep-foot {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid #E2E8F0;
            font-size: 10.5px;
            color: #697586;
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body { padding: 10px; }
            .rep-actions { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="rep-actions">
        <button type="button" class="btn-close" onclick="window.close()">Cerrar</button>
        <button type="button" class="btn-print" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <div class="rep-top">
        <div>
            <div class="rep-brand">InfoMeta — Bitácora de Auditoría de Inventario</div>
            <div class="rep-sub">Reporte oficial inalterable de solo lectura · Alto San Pedro, Santa Cruz</div>
        </div>
        <div class="rep-meta">
            <div><strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }} BOT</div>
            <div><strong>Generado por:</strong> {{ auth()->user()->nombre_completo ?? 'Administrador' }}</div>
        </div>
    </div>

    <div class="rep-filters">
        <div><strong>Desde:</strong> {{ $fechaDesde ?: 'Inicio' }}</div>
        <div><strong>Hasta:</strong> {{ $fechaHasta ?: 'Hoy' }}</div>
        <div><strong>Usuario:</strong> {{ $usuarioNombre }}</div>
        <div><strong>Tipo:</strong> {{ $tipoFiltro ?: 'Todos los movimientos' }}</div>
        <div><strong>Total registros:</strong> {{ $registros->count() }}</div>
    </div>

    <div class="rep-section-title">1. Movimientos de Inventario Registrados</div>
    <table>
        <thead>
            <tr>
                <th>ID / Fecha</th>
                <th>Responsable / Rol</th>
                <th>Acción</th>
                <th>Producto / SKU</th>
                <th style="text-align: center;">Cant.</th>
                <th style="text-align: center;">Físico</th>
                <th>Documento y Justificación</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $m)
                <tr>
                    <td class="mono">
                        <strong>ID {{ str_pad((string) $m->id_movimiento, 5, '0', STR_PAD_LEFT) }}</strong><br />
                        {{ $m->fecha_hora?->format('d/m/Y H:i') }}
                    </td>
                    <td>
                        <strong>{{ $m->usuario?->nombre_completo ?? 'Sistema' }}</strong><br />
                        {{ $m->rol_activo }}
                    </td>
                    <td>{{ $m->tipo_movimiento }}</td>
                    <td>
                        <strong>{{ $m->producto?->nombre ?? $m->sku }}</strong><br />
                        <span class="mono">{{ $m->sku }}</span>
                    </td>
                    <td class="mono" style="text-align: center; font-weight: 700;">
                        {{ $m->cantidad_variacion > 0 ? '+' . $m->cantidad_variacion : $m->cantidad_variacion }}
                    </td>
                    <td class="mono" style="text-align: center;">
                        {{ $m->stock_fisico_anterior }} → {{ $m->stock_fisico_nuevo }}
                    </td>
                    <td>
                        <strong class="mono">{{ $m->documento_origen }}</strong><br />
                        {{ $m->justificacion }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 18px; color: #697586;">
                        No existen movimientos registrados para los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="rep-section-title">2. Historial Reciente de Fluctuación Cambiaria</div>
    <table>
        <thead>
            <tr>
                <th>Fecha y Hora</th>
                <th>Tasa USD (Físico)</th>
                <th>Tasa USDT (Digital)</th>
                <th>Responsable</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tasasCambio as $tc)
                <tr>
                    <td class="mono">{{ $tc->fecha?->format('d/m/Y') }} {{ substr((string) $tc->hora_registro, 0, 5) }}</td>
                    <td class="mono">Bs. {{ number_format((float) $tc->tasa_usd, 2, ',', '.') }}</td>
                    <td class="mono">Bs. {{ number_format((float) $tc->tasa_usdt, 2, ',', '.') }}</td>
                    <td>{{ $tc->administrador?->nombre_completo ?? 'Administrador' }}</td>
                    <td>{{ $tc->fecha?->toDateString() === now()->toDateString() && $tc->estado === 'Vigente · Bloqueada' ? 'Vigente · Bloqueada' : 'Histórico' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 14px; color: #697586;">Sin tasas registradas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="rep-foot">
        <span>Documento de control interno — Solo lectura · Inalterable</span>
        <span>InfoMeta · Hora de Bolivia (BOT)</span>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
