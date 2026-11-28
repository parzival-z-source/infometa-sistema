<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Resumen General — InfoMeta</title>
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #192D3D;
            margin: 0;
            padding: 28px;
            background: #FFFFFF;
        }
        .exp-shell {
            max-width: 820px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .exp-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #1A3459;
            padding-bottom: 14px;
            gap: 16px;
        }
        .exp-kpis {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        .exp-kpi {
            border: 1px solid #E5EBEF;
            border-radius: 8px;
            padding: 14px;
            background: #F8FAFB;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        th, td {
            padding: 9px 10px;
            border-bottom: 1px solid #E5EBEF;
            text-align: left;
        }
        th {
            background: #F8FAFB;
            color: #64748B;
            font-size: 11px;
            text-transform: uppercase;
        }
        .no-print {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="exp-shell">
        <div class="no-print">
            <button type="button" onclick="window.close()" style="padding: 8px 14px; border-radius: 7px; border: 1px solid #D1D5DB; background: #FFFFFF; cursor: pointer;">Cerrar</button>
            <button type="button" onclick="window.print()" style="padding: 8px 16px; border-radius: 7px; border: none; background: #1A3459; color: #FFFFFF; font-weight: 600; cursor: pointer;">Imprimir / Guardar PDF</button>
        </div>

        <header class="exp-head">
            <div>
                <div style="font-size: 20px; font-weight: 800; color: #1A3459;">INFOMETA — Resumen General Administrativo</div>
                <div style="font-size: 12.5px; color: #72808E; margin-top: 3px;">Alto San Pedro · Santa Cruz, Bolivia · Rango: {{ $etiquetaRango }}</div>
            </div>
            <div style="text-align: right; font-size: 12px; color: #72808E;">
                <div>Generado: {{ now()->format('d/m/Y H:i') }} (BOT)</div>
                @if ($tasaVigente)
                    <div>TC Vigente: USD Bs. {{ number_format((float) $tasaVigente->tasa_usd, 2, ',', '.') }} · USDT Bs. {{ number_format((float) $tasaVigente->tasa_usdt, 2, ',', '.') }}</div>
                @endif
            </div>
        </header>

        <section class="exp-kpis">
            <div class="exp-kpi">
                <div style="font-size: 11px; color: #72808E; font-weight: 600;">VENTAS CONSOLIDADAS</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 4px;">Bs. {{ number_format($totalPeriodoBs, 2, ',', '.') }}</div>
            </div>
            <div class="exp-kpi">
                <div style="font-size: 11px; color: #72808E; font-weight: 600;">PRODUCTOS EN REPOSICIÓN</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 4px;">{{ $reposicion->count() }}</div>
            </div>
            <div class="exp-kpi">
                <div style="font-size: 11px; color: #72808E; font-weight: 600;">CASOS RMA ACTIVOS</div>
                <div style="font-size: 22px; font-weight: 700; margin-top: 4px;">{{ $rmasActivos }}</div>
            </div>
        </section>

        <section>
            <h2 style="font-size: 14px; margin: 0 0 8px 0;">Desglose de Ventas por Día</h2>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th style="text-align: right;">Total Consolidado (Bs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ventasPorDia as $v)
                        <tr>
                            <td>{{ $v['fecha'] }}</td>
                            <td style="text-align: right; font-weight: 600;">Bs. {{ number_format($v['monto_bs'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section>
            <h2 style="font-size: 14px; margin: 0 0 8px 0;">Reposición Prioritaria de Inventario</h2>
            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th style="text-align: center;">Stock</th>
                        <th style="text-align: center;">Mínimo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reposicion as $p)
                        <tr>
                            <td>{{ $p->sku }}</td>
                            <td>{{ $p->nombre }}</td>
                            <td style="text-align: center; font-weight: 700;">{{ $p->stock_disponible }}</td>
                            <td style="text-align: center;">{{ $p->stock_minimo }}</td>
                            <td>{{ $p->stock_disponible <= 0 ? 'Agotado' : 'Stock bajo' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: #72808E;">Sin productos por debajo del stock mínimo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
