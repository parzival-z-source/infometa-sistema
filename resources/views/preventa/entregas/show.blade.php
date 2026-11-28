@extends('layouts.app')

@section('title', 'Registrar Entrega ' . $codigo . ' — InfoMeta')
@section('breadcrumb-parent', 'Entregas')
@section('breadcrumb-current', $codigo)

@section('content')
    <style>
        .ent-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 11px;
            overflow: hidden;
            box-shadow: var(--shadow-card);
        }
        .ent-card-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E5E9EF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ent-card-body {
            padding: 20px 22px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .ent-detail-section { display: flex; flex-direction: column; gap: 16px; }
        .ent-detail-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .ent-selected-pill { padding: 6px 14px; border-radius: 9999px; background-color: #EFF6FF; border: 1px solid #D8E7FD; color: #2264E5; font-size: 12.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .ent-detail-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(360px, 1fr); gap: 24px; align-items: start; }
        .ent-meta-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; padding: 14px 16px; background-color: #F8FAFC; border: 1px solid #E5E9EF; border-radius: 8px; }
        .ent-meta-kicker { font-size: 10.5px; font-weight: 700; color: #697586; letter-spacing: 0.5px; text-transform: uppercase; }
        .ent-meta-val { font-size: 13.5px; font-weight: 600; color: #172333; margin-top: 3px; }
        .ent-meta-sub { font-size: 11.5px; color: #697586; margin-top: 2px; }
        .ent-subtable { width: 100%; border-collapse: collapse; }
        .ent-subtable thead tr { background-color: #F7F9FB; border-bottom: 1px solid #E5E9EF; }
        .ent-subtable th { padding: 11px 14px; text-align: left; font-size: 11.5px; font-weight: 600; color: #697586; white-space: nowrap; }
        .ent-subtable td { padding: 12px 14px; border-bottom: 1px solid #EEF2F6; font-size: 12.5px; vertical-align: middle; }
        .ent-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; }
        .ent-dot { width: 6px; height: 6px; border-radius: 9999px; flex-shrink: 0; }
        .ent-pill-ok { background-color: #E9F7EF; color: #16805E; }
        .ent-pill-warn { background-color: #FFF5E4; color: #A46B11; }
        .ent-pill-neutral { background-color: #F1F5F9; color: #475569; }
        .ent-info-blue { background-color: #F4F8FF; border: 1px solid #DAE8FF; border-radius: 8px; padding: 12px 14px; color: #275A9A; font-size: 12.5px; display: flex; align-items: flex-start; gap: 8px; }
        .ent-ok-banner { background-color: #EDFAF3; border: 1px solid #CDEBDC; border-radius: 8px; padding: 12px 14px; color: #247457; font-size: 12.5px; font-weight: 600; }
        .ent-readonly { height: 38px; padding: 0 10px; border: 1px solid #E5E9EF; border-radius: 8px; background-color: #F8FAFC; color: #475569; font-family: var(--font-mono); font-size: 12.5px; display: flex; align-items: center; }
        .ent-confirm-btn { width: 100%; height: 43px; border-radius: 8px; border: none; background-color: #2264E5; color: #FFFFFF; font-family: var(--font-sans); font-size: 14px; font-weight: 600; cursor: pointer; }
        @media (max-width: 1024px) { .ent-detail-grid, .ent-meta-3 { grid-template-columns: 1fr; } }
    </style>

    <div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
        <a href="{{ route('preventa.entregas') }}" class="btn btn-secondary btn-sm">← Volver a Entregas</a>
    </div>

    @include('preventa.entregas._detalle-panel', [
        'detalle' => $detalle,
        'returnUrlSeries' => route('preventa.entregas.show', [$tipo, $codigo]),
    ])
@endsection
