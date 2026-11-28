@extends('layouts.app')

@section('title', 'Punto de Venta ' . $orden->codigo_ord . ' — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Punto de Venta')

@section('content')
    @php
        $subtotalUsd = $orden->detalles->sum(fn ($d) => (float) $d->subtotal_usd);
        $descuentoUsd = (float) ($orden->cotizacion?->descuento_usd ?? 0);
        $itemsPos = $orden->detalles->map(function ($det) use ($tasaUsd) {
            $pUnitBs = round((float) $det->precio_unitario_usd * $tasaUsd, 2);
            $subBs = round((float) $det->subtotal_usd * $tasaUsd, 2);
            return [
                'prefijo' => $det->producto?->categoria?->prefijo_sku ?? 'PRD',
                'nombre' => $det->producto?->nombre ?? $det->sku,
                'especificaciones' => (string) ($det->producto?->especificaciones ?? ''),
                'sku' => $det->sku,
                'cantidad' => (int) $det->cantidad,
                'precio_unit_bs' => $pUnitBs,
                'subtotal_bs' => $subBs,
            ];
        })->values()->all();

        $pos = [
            'codigo' => $orden->codigo_ord,
            'estado_financiero' => $orden->estado_financiero,
            'tasa_usd' => $tasaUsd,
            'tasa_hoy' => (bool) $tasaHoy,
            'requiere_tasa_hoy' => true,
            'cliente' => [
                'nombre' => $orden->cliente?->nombre_razon_social ?? '—',
                'tipo_doc' => $orden->cliente?->tipo_documento ?: 'CI / NIT',
                'ci_nit' => $orden->cliente?->ci_nit ?? '—',
                'telefono' => $orden->cliente?->telefono ?: 'No registrado',
                'correo' => $orden->cliente?->correo ?: 'No registrado',
                'direccion' => $orden->cliente?->direccion ?: 'Santa Cruz de la Sierra',
            ],
            'items' => $itemsPos,
            'total_unidades' => (int) $orden->detalles->sum('cantidad'),
            'subtotal_bs' => round($subtotalUsd * $tasaUsd, 2),
            'descuento_bs' => round($descuentoUsd * $tasaUsd, 2),
            'abonado_bs' => round($abonadoUsd * $tasaUsd, 2),
            'total_orden_bs' => round($totalUsd * $tasaUsd, 2),
            'saldo_exigible_bs' => $saldoBs,
            'puede_anular' => $orden->estado_financiero === 'Pendiente de Cobro' && $orden->cobrosPagos->isEmpty(),
            'action_anular' => route('caja.cobros.anular-orden', $orden->codigo_ord),
            'action_cobro' => route('caja.cobros.cobrar-orden', $orden->codigo_ord),
            'solicitud_reembolso' => $solicitudReembolsoActiva,
            'nota_siguiente_paso' => $orden->tipo_orden === 'Ensamblaje'
                ? 'Al confirmar, la orden se liberará para su ensamblaje en taller.'
                : 'Al confirmar, quedará habilitada para entrega directa.',
        ];
    @endphp

    @include('caja.cobros._pos-layout', ['pos' => $pos])
@endsection
