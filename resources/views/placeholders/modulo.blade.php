@extends('layouts.app')

@section('title', $titulo . ' — InfoMeta')
@section('breadcrumb-current', $titulo)

@section('content')
    <div class="page-header">
        <div class="page-title-group">
            <span class="page-eyebrow">{{ $eyebrow }}</span>
            <h1 class="page-title">{{ $titulo }}</h1>
            <p class="page-subtitle">{{ $descripcion }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
            <span class="badge badge-info" style="align-self: flex-start;">● Planificado para próximas fases</span>
            <p style="font-size: 13.5px; color: var(--text-secondary); line-height: 1.6;">
                La navegación, el control de acceso por rol único (RBAC) y el esquema físico de base de datos para <strong>{{ $titulo }}</strong> ya se encuentran preparados. Sus pantallas transaccionales se implementarán en las siguientes fases siguiendo estrictamente las reglas de InfoMeta.
            </p>
        </div>
    </div>
@endsection
