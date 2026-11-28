@extends('layouts.app')

@section('title', 'Punto de Venta ' . $reparacion->codigo_rep . ' — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Punto de Venta')

@section('content')
    @php
        $presAprobados = $reparacion->presupuestos->where('estado', 'Aprobado');
        $itemsPos = [];
        $totalUnidades = 0;

        foreach ($presAprobados as $p) {
            foreach ($p->detallesRepuestos as $det) {
                $cant = (int) $det->cantidad;
                $totalUnidades += $cant;
                $pUnit = (float) $det->precio_unitario_bs;
                $itemsPos[] = [
                    'prefijo' => $det->producto?->categoria?->prefijo_sku ?? 'REP',
                    'nombre' => $det->producto?->nombre ?? $det->sku,
                    'especificaciones' => (string) ($det->producto?->especificaciones ?? "Presupuesto {$p->version}"),
                    'sku' => $det->sku,
                    'cantidad' => $cant,
                    'precio_unit_bs' => $pUnit,
                    'subtotal_bs' => round($pUnit * $cant, 2),
                ];
            }

            if ((float) $p->costo_mano_obra_bs > 0) {
                $totalUnidades += 1;
                $mo = (float) $p->costo_mano_obra_bs;
                $itemsPos[] = [
                    'prefijo' => 'SRV',
                    'nombre' => "Mano de obra técnica ({$p->version})",
                    'especificaciones' => $reparacion->equipo_descripcion,
                    'sku' => $reparacion->codigo_rep,
                    'cantidad' => 1,
                    'precio_unit_bs' => $mo,
                    'subtotal_bs' => $mo,
                ];
            }
        }

        if (empty($itemsPos)) {
            $totalUnidades = 1;
            $itemsPos[] = [
                'prefijo' => 'SRV',
                'nombre' => 'Servicio Técnico / Diagnóstico',
                'especificaciones' => $reparacion->equipo_descripcion,
                'sku' => $reparacion->codigo_rep,
                'cantidad' => 1,
                'precio_unit_bs' => (float) $resumenFin['total_bs'],
                'subtotal_bs' => (float) $resumenFin['total_bs'],
            ];
        }

        $pos = [
            'codigo' => $reparacion->codigo_rep,
            'estado_financiero' => $reparacion->estado_financiero,
            'tasa_usd' => $tasaUsd,
            'tasa_hoy' => (bool) $tasaHoy,
            'requiere_tasa_hoy' => false,
            'cliente' => [
                'nombre' => $reparacion->cliente?->nombre_razon_social ?? '—',
                'tipo_doc' => $reparacion->cliente?->tipo_documento ?: 'CI / NIT',
                'ci_nit' => $reparacion->cliente?->ci_nit ?? '—',
                'telefono' => $reparacion->cliente?->telefono ?: 'No registrado',
                'correo' => $reparacion->cliente?->correo ?: 'No registrado',
                'direccion' => $reparacion->cliente?->direccion ?: 'Santa Cruz de la Sierra',
            ],
            'items' => $itemsPos,
            'total_unidades' => $totalUnidades,
            'subtotal_bs' => (float) $resumenFin['total_bs'],
            'descuento_bs' => 0.0,
            'abonado_bs' => (float) $resumenFin['abonado_bs'],
            'total_orden_bs' => (float) $resumenFin['total_bs'],
            'saldo_exigible_bs' => (float) $resumenFin['saldo_bs'],
            'puede_anular' => false,
            'action_anular' => '',
            'action_cobro' => route('caja.cobros.cobrar-rep', $reparacion->codigo_rep),
            'solicitud_reembolso' => $solicitudReembolsoActiva,
            'nota_siguiente_paso' => 'Al confirmar, quedará habilitada para entrega directa.',
        ];
    @endphp

    @include('caja.cobros._pos-layout', ['pos' => $pos])
@endsection
