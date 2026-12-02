@extends('layouts.app')

@section('title', 'Usuarios y Roles — InfoMeta')
@section('breadcrumb-parent', 'Panel de Administrador')
@section('breadcrumb-current', 'Usuarios y Roles')

@section('content')
    @php
        $mesesCortos = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $ahora = now();
        $ultimaActualizacionTexto = $ahora->format('d') . ' ' . $mesesCortos[(int) $ahora->format('n') - 1] . ' ' . $ahora->format('Y') . ', ' . $ahora->format('H:i');

        $hayFiltrosActivos = ($termino ?? '') !== '' || (($rolFiltro ?? '') !== '' && ($rolFiltro ?? '') !== 'Todos') || ($estadoFiltro ?? '') !== '';

        $estadoModalPrevio = null;
        if ($errors->any() && in_array(old('_modal'), ['crear', 'editar'], true)) {
            $estadoModalPrevio = [
                'modo' => old('_modal'),
                'id_usuario' => old('_edit_id'),
                'nombre_completo' => old('nombre_completo', ''),
                'ci' => old('ci', ''),
                'correo' => old('correo', ''),
                'id_rol' => old('id_rol', ''),
                'ubicacion' => old('ubicacion', 'Alto San Pedro · Santa Cruz'),
            ];
        }

        $configModal = [
            'storeUrl' => route('admin.usuarios.store'),
            'baseUpdateUrl' => url('/admin/usuarios'),
            'ubicacionDefault' => 'Alto San Pedro · Santa Cruz',
            'estadoPrevio' => $estadoModalPrevio,
        ];
    @endphp

    <style>
        .usr-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .usr-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }

        .usr-title {
            font-size: 28px;
            font-weight: 600;
            color: #182230;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .usr-subtitle {
            margin-top: 4px;
            font-size: 13px;
            color: #667085;
            line-height: 1.5;
        }

        .usr-btn-primary {
            height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #2264E5;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.1s ease;
        }

        .usr-btn-primary:hover {
            background-color: #1B54C5;
        }

        .usr-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 16px;
        }

        .usr-kpi-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E9EF;
            border-radius: 12px;
            padding: 18px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
        }

        .usr-kpi-copy {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            flex: 1;
        }

        .usr-kpi-title {
            font-size: 13px;
            font-weight: 600;
            color: #172333;
            line-height: 1.3;
        }

        .usr-kpi-sub {
            font-size: 11.5px;
            font-weight: 400;
            color: #697586;
            line-height: 1.35;
        }

        .usr-kpi-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .usr-kpi-num {
            font-size: 32px;
            font-weight: 700;
            color: #172333;
            line-height: 1;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        .usr-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background-color: #F5F7F9;
            color: #0F766E;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .usr-table-card {
            background-color: #FFFFFF;
            border: 1px solid #E4E7EC;
            border-radius: 12px;
            overflow: hidden;
        }

        .usr-toolbar {
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .usr-toolbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .usr-toolbar-title {
            font-size: 15px;
            font-weight: 600;
            color: #182230;
        }

        .usr-count-pill {
            padding: 4px 10px;
            border-radius: 999px;
            background-color: #F2F4F7;
            color: #667085;
            font-size: 12px;
            font-weight: 500;
        }

        .usr-toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .usr-search-box {
            width: 280px;
            max-width: 100%;
            height: 40px;
            border: 1px solid #E4E7EC;
            border-radius: 8px;
            padding: 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease;
        }

        .usr-search-box:focus-within {
            border-color: #2264E5;
        }

        .usr-search-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #182230;
            font-family: inherit;
            background: transparent;
        }

        .usr-search-box input::placeholder {
            color: #98A2B3;
        }

        .usr-filter-select {
            height: 40px;
            padding: 0 12px;
            border: 1px solid #E4E7EC;
            border-radius: 8px;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
        }

        .usr-filter-select:focus {
            outline: none;
            border-color: #2264E5;
        }

        .usr-filter-clear {
            height: 40px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #E4E7EC;
            background-color: #F9FAFB;
            color: #475467;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .usr-filter-clear:hover {
            background-color: #F2F4F7;
            color: #182230;
        }

        .usr-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .usr-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 920px;
        }

        .usr-table thead th {
            background-color: #F5F7F9;
            color: #667085;
            font-size: 11px;
            font-weight: 600;
            text-align: left;
            padding: 12px 16px;
            border-top: 1px solid #EAECF0;
            border-bottom: 1px solid #EAECF0;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }

        .usr-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #EAECF0;
            vertical-align: middle;
        }

        .usr-table tbody tr:last-child td {
            border-bottom: none;
        }

        .usr-table tbody tr:hover {
            background-color: #FAFBFC;
        }

        .usr-name-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .usr-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .usr-avatar.active {
            background-color: #EAF5F2;
            color: #0F766E;
        }

        .usr-avatar.inactive {
            background-color: #E9EEF5;
            color: #475467;
        }

        .usr-name-text {
            font-size: 12px;
            font-weight: 600;
            color: #182230;
            line-height: 1.35;
        }

        .usr-ci-text {
            font-size: 12px;
            font-weight: 600;
            color: #182230;
            font-family: var(--font-mono);
        }

        .usr-email-text {
            font-size: 12px;
            color: #667085;
        }

        .usr-role-text {
            font-size: 12px;
            color: #182230;
            font-weight: 500;
        }

        .usr-loc-main {
            display: block;
            font-size: 11.5px;
            color: #182230;
            line-height: 1.35;
        }

        .usr-loc-sub {
            display: block;
            font-size: 10px;
            color: #98A2B3;
            margin-top: 1px;
        }

        .usr-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .usr-status-pill.activo {
            background-color: #EDF8F1;
            color: #187351;
        }

        .usr-status-pill.inactivo {
            background-color: #E7E9E8;
            color: #525252;
        }

        .usr-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background-color: currentColor;
            flex-shrink: 0;
        }

        .usr-access-date {
            display: block;
            font-size: 12px;
            color: #182230;
            line-height: 1.35;
        }

        .usr-access-time {
            display: block;
            font-size: 11px;
            color: #667085;
            margin-top: 1px;
        }

        .usr-actions-cell {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
        }

        .usr-switch-btn {
            border: none;
            background: transparent;
            padding: 0;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            font-family: inherit;
        }

        .usr-switch-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .usr-switch-track {
            width: 34px;
            height: 20px;
            border-radius: 999px;
            padding: 2px;
            display: inline-flex;
            align-items: center;
            transition: background-color 0.15s ease;
        }

        .usr-switch-track.on {
            background-color: #0F766E;
            justify-content: flex-end;
        }

        .usr-switch-track.off {
            background-color: #A09E9C;
            justify-content: flex-start;
        }

        .usr-switch-knob {
            width: 16px;
            height: 16px;
            border-radius: 999px;
            background-color: #FFFFFF;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.2);
        }

        .usr-switch-label {
            font-size: 10.5px;
            font-weight: 500;
            min-width: 54px;
            text-align: left;
        }

        .usr-switch-label.on {
            color: #0F766E;
        }

        .usr-switch-label.off {
            color: #A09E9C;
        }

        .usr-edit-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: 1px solid transparent;
            background: transparent;
            color: #72808E;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .usr-edit-btn:hover {
            background-color: #F2F4F7;
            border-color: #E4E7EC;
            color: #182230;
        }

        .usr-table-footer {
            padding: 16px 20px;
            border-top: 1px solid #EAECF0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .usr-footer-summary {
            font-size: 12.5px;
            color: #667085;
        }

        .usr-pagination {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .usr-page-btn {
            height: 34px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid #E4E7EC;
            background-color: #FFFFFF;
            color: #344054;
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .usr-page-btn:hover {
            background-color: #F9FAFB;
        }

        .usr-page-btn.disabled {
            opacity: 0.45;
            pointer-events: none;
        }

        .usr-page-indicator {
            font-size: 12.5px;
            color: #475467;
            font-weight: 500;
            padding: 0 6px;
        }

        .usr-control-banner {
            background-color: #EAF5F2;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .usr-control-icon {
            color: #0F766E;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .usr-control-title {
            font-size: 12px;
            font-weight: 600;
            color: #182230;
            line-height: 1.4;
        }

        .usr-control-text {
            font-size: 12px;
            color: #667085;
            line-height: 1.5;
            margin-top: 2px;
        }

        .usr-page-timestamp {
            text-align: right;
            font-size: 13px;
            color: #72808E;
        }

        /* Modal Empleado (Figma) */
        .emp-modal-backdrop {
            position: fixed;
            inset: 0;
            background-color: rgba(16, 24, 40, 0.48);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            z-index: 90;
        }

        .emp-modal-backdrop.open {
            display: flex;
        }

        .emp-modal-card {
            width: 100%;
            max-width: 680px;
            max-height: 92vh;
            overflow-y: auto;
            background-color: #FFFFFF;
            border: 1px solid #EDF0EE;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(16, 24, 40, 0.16);
            display: flex;
            flex-direction: column;
        }

        .emp-modal-header {
            padding: 24px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .emp-modal-title {
            font-size: 22px;
            font-weight: 600;
            color: #182320;
            line-height: 1.25;
        }

        .emp-modal-close {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #667085;
            font-size: 22px;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .emp-modal-close:hover {
            background-color: #F3F5F4;
            color: #182320;
        }

        .emp-modal-body {
            padding: 0 32px 24px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .emp-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .emp-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .emp-label {
            font-size: 13px;
            font-weight: 500;
            color: #182320;
        }

        .emp-label-req {
            color: #D92D20;
        }

        .emp-input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #D0D5DD;
            border-radius: 8px;
            font-size: 13.5px;
            color: #182230;
            font-family: inherit;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease;
        }

        .emp-input:focus {
            outline: none;
            border-color: #2563EB;
        }

        .emp-pass-box {
            height: 42px;
            border: 1px solid #D0D5DD;
            border-radius: 8px;
            padding: 0 8px 0 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease;
        }

        .emp-pass-box:focus-within {
            border-color: #2563EB;
        }

        .emp-pass-box input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 13.5px;
            color: #182230;
            font-family: inherit;
            background: transparent;
        }

        .emp-pass-toggle {
            width: 30px;
            height: 30px;
            border: none;
            border-radius: 6px;
            background: transparent;
            color: #667085;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .emp-pass-toggle:hover {
            background-color: #F2F4F7;
            color: #182230;
        }

        .emp-roles-box {
            border: 1px solid #14543E;
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background-color: #FFFFFF;
        }

        .emp-role-option {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #182320;
            cursor: pointer;
        }

        .emp-role-option input[type="radio"] {
            width: 16px;
            height: 16px;
            accent-color: #2563EB;
            cursor: pointer;
        }

        .emp-modal-footer {
            border-top: 1px solid #EDF0EE;
            padding: 20px 32px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .emp-modal-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .emp-btn-cancel {
            height: 40px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background-color: #F3F5F4;
            color: #37413D;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .emp-btn-cancel:hover {
            background-color: #E7EBE9;
        }

        .emp-btn-submit {
            height: 40px;
            padding: 0 20px;
            border-radius: 8px;
            border: none;
            background-color: #2563EB;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .emp-btn-submit:hover {
            background-color: #1D4ED8;
        }

        .emp-modal-note {
            text-align: right;
            font-size: 11px;
            color: #79827D;
        }

        @media (max-width: 720px) {
            .emp-grid-2 {
                grid-template-columns: 1fr;
            }
            .emp-modal-header,
            .emp-modal-body,
            .emp-modal-footer {
                padding-left: 20px;
                padding-right: 20px;
            }
            .usr-search-box {
                width: 100%;
            }
        }
    </style>

    <div class="usr-page">
        <!-- Encabezado -->
        <header class="usr-header">
            <div>
                <h1 class="usr-title">Gestión de Personal y Accesos</h1>
                <p class="usr-subtitle">Administra tu equipo, sus roles y el acceso a InfoMeta.</p>
            </div>
            <button type="button" class="usr-btn-primary" onclick="abrirModalCrearEmpleado()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Registrar Empleado</span>
            </button>
        </header>

        <!-- Fila de 3 Tarjetas KPI -->
        <section class="usr-kpi-grid" aria-label="Resumen de cuentas de personal">
            <article class="usr-kpi-card">
                <div class="usr-kpi-copy">
                    <span class="usr-kpi-title">Personal registrado</span>
                    <span class="usr-kpi-sub">Total empleados</span>
                </div>
                <div class="usr-kpi-right">
                    <span class="usr-kpi-num">{{ $totalEmpleados }}</span>
                    <div class="usr-kpi-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                </div>
            </article>

            <article class="usr-kpi-card">
                <div class="usr-kpi-copy">
                    <span class="usr-kpi-title">Accesos activos</span>
                    <span class="usr-kpi-sub">Empleados habilitados</span>
                </div>
                <div class="usr-kpi-right">
                    <span class="usr-kpi-num">{{ $accesosActivos }}</span>
                    <div class="usr-kpi-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <polyline points="17 11 19 13 23 9"></polyline>
                        </svg>
                    </div>
                </div>
            </article>

            <article class="usr-kpi-card">
                <div class="usr-kpi-copy">
                    <span class="usr-kpi-title">Accesos inactivos</span>
                    <span class="usr-kpi-sub">Deshabilitados</span>
                </div>
                <div class="usr-kpi-right">
                    <span class="usr-kpi-num">{{ $accesosInactivos }}</span>
                    <div class="usr-kpi-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="18" y1="8" x2="23" y2="13"></line>
                            <line x1="23" y1="8" x2="18" y2="13"></line>
                        </svg>
                    </div>
                </div>
            </article>
        </section>

        <!-- Tarjeta de Tabla: Personal de la tienda -->
        <section class="usr-table-card">
            <form method="GET" action="{{ route('admin.usuarios.index') }}" class="usr-toolbar" id="formFiltrosUsuarios">
                <div class="usr-toolbar-left">
                    <h2 class="usr-toolbar-title">Personal de la tienda</h2>
                    <span class="usr-count-pill">
                        {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'empleado' : 'empleados' }}
                    </span>
                </div>

                <div class="usr-toolbar-right">
                    <div class="usr-search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#98A2B3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            type="text"
                            name="q"
                            value="{{ $termino }}"
                            placeholder="Buscar por nombre o correo"
                            aria-label="Buscar empleado por nombre, correo o CI"
                        />
                    </div>

                    <select
                        name="rol"
                        class="usr-filter-select"
                        aria-label="Filtrar por rol"
                        onchange="this.form.submit()"
                    >
                        <option value="">Rol: Todos</option>
                        @foreach ($roles as $rol)
                            <option
                                value="{{ $rol->id_rol }}"
                                @selected((string) $rolFiltro === (string) $rol->id_rol || $rolFiltro === $rol->nombre)
                            >
                                {{ $rol->nombre }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="estado"
                        class="usr-filter-select"
                        aria-label="Filtrar por estado"
                        onchange="this.form.submit()"
                    >
                        <option value="">Estado: Todos</option>
                        <option value="Activo" @selected($estadoFiltro === 'Activo')>Activo</option>
                        <option value="Inactivo" @selected($estadoFiltro === 'Inactivo')>Inactivo</option>
                    </select>

                    @if ($hayFiltrosActivos)
                        <a href="{{ route('admin.usuarios.index') }}" class="usr-filter-clear">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="usr-table-wrap">
                <table class="usr-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>CI</th>
                            <th>Correo</th>
                            <th>Rol Asignado</th>
                            <th>Ubicación</th>
                            <th>Estado</th>
                            <th>Último Acceso</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usuarios as $usuario)
                            @php
                                $esActivo = $usuario->estado === 'Activo';
                                $esCuentaPropia = $usuario->id_usuario === auth()->id();

                                $partes = preg_split('/\s+/', trim((string) $usuario->nombre_completo)) ?: [];
                                $inicialesEmp = strtoupper(
                                    mb_substr($partes[0] ?? 'E', 0, 1) .
                                    mb_substr($partes[1] ?? ($partes[0] ?? 'M'), 0, 1)
                                );

                                $ubicacionRaw = trim((string) ($usuario->ubicacion ?: 'Alto San Pedro · Santa Cruz'));
                                if (str_contains($ubicacionRaw, '·')) {
                                    [$ubicacionLinea1, $ubicacionLinea2] = array_map('trim', explode('·', $ubicacionRaw, 2));
                                } elseif (str_contains($ubicacionRaw, ',')) {
                                    [$ubicacionLinea1, $ubicacionLinea2] = array_map('trim', explode(',', $ubicacionRaw, 2));
                                } else {
                                    $ubicacionLinea1 = $ubicacionRaw;
                                    $ubicacionLinea2 = 'Santa Cruz';
                                }

                                $fechaAcceso = null;
                                $horaAcceso = null;
                                if ($usuario->ultimo_acceso) {
                                    $fechaAcceso = $usuario->ultimo_acceso->format('d') . ' ' . $mesesCortos[(int) $usuario->ultimo_acceso->format('n') - 1] . ' ' . $usuario->ultimo_acceso->format('Y');
                                    $horaAcceso = $usuario->ultimo_acceso->format('H:i') . ' · BOT';
                                }

                                $usuarioPayload = [
                                    'id_usuario' => $usuario->id_usuario,
                                    'nombre_completo' => $usuario->nombre_completo,
                                    'ci' => $usuario->ci ?? '',
                                    'correo' => $usuario->correo,
                                    'id_rol' => $usuario->id_rol,
                                    'ubicacion' => $ubicacionRaw,
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="usr-name-cell">
                                        <span class="usr-avatar {{ $esActivo ? 'active' : 'inactive' }}" aria-hidden="true">
                                            {{ $inicialesEmp }}
                                        </span>
                                        <span class="usr-name-text">{{ $usuario->nombre_completo }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="usr-ci-text">{{ $usuario->ci ?: '—' }}</span>
                                </td>
                                <td>
                                    <span class="usr-email-text">{{ $usuario->correo }}</span>
                                </td>
                                <td>
                                    <span class="usr-role-text">{{ $usuario->rol?->nombre ?? 'Sin rol' }}</span>
                                </td>
                                <td>
                                    <span class="usr-loc-main">{{ $ubicacionLinea1 }}</span>
                                    @if ($ubicacionLinea2 !== '')
                                        <span class="usr-loc-sub">{{ $ubicacionLinea2 }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($esActivo)
                                        <span class="usr-status-pill activo">
                                            <span class="usr-status-dot"></span>
                                            <span>Activo</span>
                                        </span>
                                    @else
                                        <span class="usr-status-pill inactivo">
                                            <span class="usr-status-dot"></span>
                                            <span>Inactivo</span>
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($fechaAcceso)
                                        <span class="usr-access-date">{{ $fechaAcceso }}</span>
                                        <span class="usr-access-time">{{ $horaAcceso }}</span>
                                    @else
                                        <span class="usr-access-time">Sin acceso</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="usr-actions-cell">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.usuarios.toggle-estado', $usuario) }}"
                                            style="display: inline-flex; align-items: center;"
                                            @if (! $esCuentaPropia)
                                                data-nombre="{{ $usuario->nombre_completo }}"
                                                data-accion="{{ $esActivo ? 'desactivar' : 'activar' }}"
                                                onsubmit="return abrirModalToggleUsuario(event, this)"
                                            @endif
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="usr-switch-btn"
                                                @disabled($esCuentaPropia)
                                                title="{{ $esCuentaPropia ? 'No puedes desactivar tu propia cuenta activa' : ($esActivo ? 'Desactivar acceso' : 'Activar acceso') }}"
                                                aria-label="{{ $esActivo ? 'Desactivar cuenta de ' . $usuario->nombre_completo : 'Activar cuenta de ' . $usuario->nombre_completo }}"
                                            >
                                                <span class="usr-switch-track {{ $esActivo ? 'on' : 'off' }}">
                                                    <span class="usr-switch-knob"></span>
                                                </span>
                                                <span class="usr-switch-label {{ $esActivo ? 'on' : 'off' }}">
                                                    {{ $esActivo ? 'Encendido' : 'Apagado' }}
                                                </span>
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            class="usr-edit-btn"
                                            title="Editar empleado"
                                            aria-label="Editar a {{ $usuario->nombre_completo }}"
                                            data-payload="{{ json_encode($usuarioPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
                                            onclick="abrirModalEditarEmpleado(JSON.parse(this.dataset.payload))"
                                        >
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 36px 20px; color: #667085; font-size: 13px;">
                                    No se encontraron empleados con los criterios seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pie de tabla y paginación -->
            <div class="usr-table-footer">
                <span class="usr-footer-summary">
                    Mostrando {{ $usuarios->firstItem() ?? 0 }}–{{ $usuarios->lastItem() ?? 0 }} de {{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'empleado' : 'empleados' }}
                </span>

                <div class="usr-pagination">
                    <a
                        href="{{ $usuarios->previousPageUrl() ?: '#' }}"
                        class="usr-page-btn {{ $usuarios->onFirstPage() ? 'disabled' : '' }}"
                        aria-disabled="{{ $usuarios->onFirstPage() ? 'true' : 'false' }}"
                    >
                        Anterior
                    </a>
                    <span class="usr-page-indicator">
                        Página {{ $usuarios->currentPage() }} de {{ max(1, $usuarios->lastPage()) }}
                    </span>
                    <a
                        href="{{ $usuarios->nextPageUrl() ?: '#' }}"
                        class="usr-page-btn {{ ! $usuarios->hasMorePages() ? 'disabled' : '' }}"
                        aria-disabled="{{ ! $usuarios->hasMorePages() ? 'true' : 'false' }}"
                    >
                        Siguiente
                    </a>
                </div>
            </div>
        </section>

        <!-- Banner informativo inferior -->
        <aside class="usr-control-banner" role="note">
            <svg class="usr-control-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <path d="M9 12l2 2 4-4"></path>
            </svg>
            <div>
                <div class="usr-control-title">El acceso está bajo tu control</div>
                <p class="usr-control-text">
                    Cada cuenta posee un rol único e intransferible. Al desactivar un acceso, el empleado no podrá ingresar y su historial de auditoría se conservará intacto.
                </p>
            </div>
        </aside>

        <!-- Pie de página -->
        <div class="usr-page-timestamp">
            Última actualización: {{ $ultimaActualizacionTexto }} · Hora de Bolivia (BOT)
        </div>
    </div>

    <!-- Modal Unificado: Registrar Nuevo Empleado / Editar Empleado -->
    <div
        id="modalEmpleado"
        class="emp-modal-backdrop"
        data-config="{{ json_encode($configModal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        onclick="if (event.target === this) cerrarModalEmpleado()"
    >
        <div class="emp-modal-card" role="dialog" aria-modal="true" aria-labelledby="empModalTitle">
            <div class="emp-modal-header">
                <h2 id="empModalTitle" class="emp-modal-title">Registrar Nuevo Empleado</h2>
                <button type="button" class="emp-modal-close" onclick="cerrarModalEmpleado()" aria-label="Cerrar ventana">×</button>
            </div>

            <form id="formEmpleado" method="POST" action="{{ route('admin.usuarios.store') }}">
                @csrf
                <input type="hidden" id="empMethodInput" name="_method" value="POST" disabled />
                <input type="hidden" id="empModalModo" name="_modal" value="crear" />
                <input type="hidden" id="empEditId" name="_edit_id" value="" />

                <div class="emp-modal-body">
                    <!-- Fila 1 -->
                    <div class="emp-grid-2">
                        <div class="emp-field">
                            <label for="emp_nombre_completo" class="emp-label">
                                Nombre Completo <span class="emp-label-req">*</span>
                            </label>
                            <input
                                id="emp_nombre_completo"
                                type="text"
                                name="nombre_completo"
                                class="emp-input"
                                placeholder="Ej. Sofía Morales"
                                required
                            />
                        </div>

                        <div class="emp-field">
                            <label for="emp_ci" class="emp-label">CI</label>
                            <input
                                id="emp_ci"
                                type="text"
                                name="ci"
                                class="emp-input"
                                placeholder="Ej. 10101010"
                                maxlength="30"
                            />
                        </div>
                    </div>

                    <!-- Fila 2 -->
                    <div class="emp-grid-2">
                        <div class="emp-field">
                            <label for="emp_correo" class="emp-label">
                                Correo Corporativo <span class="emp-label-req">*</span>
                            </label>
                            <input
                                id="emp_correo"
                                type="email"
                                name="correo"
                                class="emp-input"
                                placeholder="nombre@infometa.bo"
                                required
                            />
                        </div>

                        <div class="emp-field">
                            <label for="emp_password" class="emp-label" id="empPasswordLabel">
                                Contraseña Temporal <span class="emp-label-req" id="empPasswordReq">*</span>
                            </label>
                            <div class="emp-pass-box">
                                <input
                                    id="emp_password"
                                    type="password"
                                    name="password"
                                    minlength="8"
                                    placeholder="Mínimo 8 caracteres"
                                    required
                                />
                                <button
                                    type="button"
                                    class="emp-pass-toggle"
                                    onclick="toggleEmpPassword()"
                                    aria-label="Mostrar u ocultar contraseña"
                                    title="Mostrar u ocultar contraseña"
                                >
                                    <svg id="empEyeOpen" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg id="empEyeClosed" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Fila 3 -->
                    <div class="emp-grid-2">
                        <div class="emp-field">
                            <span class="emp-label">
                                Rol Asignado <span class="emp-label-req">*</span>
                            </span>
                            <div class="emp-roles-box" role="radiogroup" aria-label="Rol Asignado">
                                @foreach ($roles as $rol)
                                    <label class="emp-role-option">
                                        <input
                                            type="radio"
                                            name="id_rol"
                                            value="{{ $rol->id_rol }}"
                                            required
                                        />
                                        <span>{{ $rol->nombre }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="emp-field">
                            <label for="emp_ubicacion" class="emp-label">Ubicación</label>
                            <input
                                id="emp_ubicacion"
                                type="text"
                                name="ubicacion"
                                class="emp-input"
                                value="Alto San Pedro · Santa Cruz"
                                placeholder="Alto San Pedro · Santa Cruz"
                                maxlength="120"
                            />
                        </div>
                    </div>
                </div>

                <div class="emp-modal-footer">
                    <div class="emp-modal-actions">
                        <button type="button" class="emp-btn-cancel" onclick="cerrarModalEmpleado()">
                            Cancelar
                        </button>
                        <button type="submit" id="empSubmitBtn" class="emp-btn-submit">
                            Crear Cuenta
                        </button>
                    </div>
                    <p class="emp-modal-note" id="empModalNote">
                        Contraseña cifrada. El empleado deberá cambiarla en su primer acceso.
                    </p>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal propio de confirmación: Activar / Desactivar acceso de empleado --}}
    <div id="modalConfirmarToggleUsuario" class="modal-backdrop" onclick="if (event.target === this) cerrarModalToggleUsuario()" role="dialog" aria-modal="true" aria-labelledby="tituloToggleUsuario">
        <div style="width: 100%; max-width: 440px; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 24px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22); display: flex; flex-direction: column; gap: 16px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <span id="iconoToggleUsuario" style="width: 40px; height: 40px; border-radius: 11px; background: #FEF2F2; border: 1px solid #FECACA; color: #DC2626; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px; font-weight: 700;">!</span>
                    <div>
                        <h2 id="tituloToggleUsuario" style="margin: 0; font-size: 16.5px; font-weight: 700; color: #0F172A;">Confirmar cambio de estado</h2>
                        <p id="textoToggleUsuario" style="margin: 4px 0 0 0; font-size: 12.5px; color: #64748B; line-height: 1.45;"></p>
                    </div>
                </div>
                <button type="button" class="modal-close" onclick="cerrarModalToggleUsuario()" aria-label="Cerrar">×</button>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #EEF2F6; padding-top: 14px;">
                <button type="button" class="emp-btn-cancel" onclick="cerrarModalToggleUsuario()">Cancelar</button>
                <button type="button" id="btnConfirmarToggleUsuario" onclick="confirmarToggleUsuario()" style="height: 38px; padding: 0 16px; border-radius: 8px; border: none; background: #2264E5; color: #FFFFFF; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer;">
                    Confirmar
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('modalEmpleado');
        const config = JSON.parse(modal.dataset.config);
        const form = document.getElementById('formEmpleado');
        const methodInput = document.getElementById('empMethodInput');
        const modalModo = document.getElementById('empModalModo');
        const editIdInput = document.getElementById('empEditId');
        const titleEl = document.getElementById('empModalTitle');
        const submitBtn = document.getElementById('empSubmitBtn');
        const passwordInput = document.getElementById('emp_password');
        const passwordLabel = document.getElementById('empPasswordLabel');
        const noteEl = document.getElementById('empModalNote');

        const nombreInput = document.getElementById('emp_nombre_completo');
        const ciInput = document.getElementById('emp_ci');
        const correoInput = document.getElementById('emp_correo');
        const ubicacionInput = document.getElementById('emp_ubicacion');
        const roleRadios = Array.from(form.querySelectorAll('input[name="id_rol"]'));

        function resetPasswordVisibility() {
            passwordInput.type = 'password';
            document.getElementById('empEyeOpen').style.display = 'block';
            document.getElementById('empEyeClosed').style.display = 'none';
        }

        function seleccionarRol(idRol) {
            let marcado = false;
            roleRadios.forEach((radio) => {
                const match = String(radio.value) === String(idRol);
                radio.checked = match;
                if (match) marcado = true;
            });
            if (!marcado && roleRadios.length > 0) {
                roleRadios[0].checked = true;
            }
        }

        window.abrirModalCrearEmpleado = function (valoresIniciales) {
            form.action = config.storeUrl;
            methodInput.disabled = true;
            methodInput.value = 'POST';
            modalModo.value = 'crear';
            editIdInput.value = '';

            titleEl.textContent = 'Registrar Nuevo Empleado';
            submitBtn.textContent = 'Crear Cuenta';
            passwordLabel.innerHTML = 'Contraseña Temporal <span class="emp-label-req">*</span>';
            passwordInput.required = true;
            passwordInput.placeholder = 'Mínimo 8 caracteres';
            passwordInput.value = '';
            noteEl.textContent = 'Contraseña cifrada. El empleado deberá cambiarla en su primer acceso.';

            nombreInput.value = valoresIniciales ? (valoresIniciales.nombre_completo || '') : '';
            ciInput.value = valoresIniciales ? (valoresIniciales.ci || '') : '';
            correoInput.value = valoresIniciales ? (valoresIniciales.correo || '') : '';
            ubicacionInput.value = valoresIniciales ? (valoresIniciales.ubicacion || config.ubicacionDefault) : config.ubicacionDefault;
            seleccionarRol(valoresIniciales ? valoresIniciales.id_rol : (roleRadios[0] ? roleRadios[0].value : ''));

            resetPasswordVisibility();
            modal.classList.add('open');
            setTimeout(() => nombreInput.focus(), 60);
        };

        window.abrirModalEditarEmpleado = function (empleado) {
            form.action = config.baseUpdateUrl + '/' + empleado.id_usuario;
            methodInput.disabled = false;
            methodInput.value = 'PUT';
            modalModo.value = 'editar';
            editIdInput.value = empleado.id_usuario;

            titleEl.textContent = 'Editar Empleado';
            submitBtn.textContent = 'Guardar Cambios';
            passwordLabel.textContent = 'Nueva contraseña (opcional)';
            passwordInput.required = false;
            passwordInput.placeholder = 'Dejar vacío para mantener la actual';
            passwordInput.value = '';
            noteEl.textContent = 'Contraseña cifrada. Déjala vacía si no deseas modificarla.';

            nombreInput.value = empleado.nombre_completo || '';
            ciInput.value = empleado.ci || '';
            correoInput.value = empleado.correo || '';
            ubicacionInput.value = empleado.ubicacion || config.ubicacionDefault;
            seleccionarRol(empleado.id_rol);

            resetPasswordVisibility();
            modal.classList.add('open');
            setTimeout(() => nombreInput.focus(), 60);
        };

        window.cerrarModalEmpleado = function () {
            modal.classList.remove('open');
        };

        window.toggleEmpPassword = function () {
            const visible = passwordInput.type === 'text';
            passwordInput.type = visible ? 'password' : 'text';
            document.getElementById('empEyeOpen').style.display = visible ? 'block' : 'none';
            document.getElementById('empEyeClosed').style.display = visible ? 'none' : 'block';
        };

        let formTogglePendiente = null;
        window.abrirModalToggleUsuario = function (ev, formEl) {
            ev.preventDefault();
            formTogglePendiente = formEl;
            const nombre = formEl.dataset.nombre || 'este usuario';
            const accion = formEl.dataset.accion || 'actualizar';
            const esDesactivar = accion === 'desactivar';

            const tit = document.getElementById('tituloToggleUsuario');
            const txt = document.getElementById('textoToggleUsuario');
            const btn = document.getElementById('btnConfirmarToggleUsuario');
            const ico = document.getElementById('iconoToggleUsuario');

            if (tit) tit.textContent = esDesactivar ? '¿Desactivar acceso del empleado?' : '¿Activar acceso del empleado?';
            if (txt) txt.textContent = esDesactivar
                ? ('Se suspenderá el inicio de sesión de ' + nombre + ' hasta que vuelva a habilitarse.')
                : ('Se habilitará nuevamente el acceso al sistema para ' + nombre + '.');
            if (btn) {
                btn.textContent = esDesactivar ? 'Sí, desactivar' : 'Sí, activar';
                btn.style.background = esDesactivar ? '#DC2626' : '#16A34A';
            }
            if (ico) {
                ico.style.background = esDesactivar ? '#FEF2F2' : '#ECFDF3';
                ico.style.borderColor = esDesactivar ? '#FECACA' : '#BBF7D0';
                ico.style.color = esDesactivar ? '#DC2626' : '#15803D';
                ico.textContent = esDesactivar ? '!' : '✓';
            }

            document.getElementById('modalConfirmarToggleUsuario')?.classList.add('open');
            return false;
        };

        window.cerrarModalToggleUsuario = function () {
            formTogglePendiente = null;
            document.getElementById('modalConfirmarToggleUsuario')?.classList.remove('open');
        };

        window.confirmarToggleUsuario = function () {
            if (formTogglePendiente) {
                formTogglePendiente.submit();
            }
        };

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (modal.classList.contains('open')) {
                    cerrarModalEmpleado();
                }
                cerrarModalToggleUsuario();
            }
        });

        if (config.estadoPrevio) {
            if (config.estadoPrevio.modo === 'editar' && config.estadoPrevio.id_usuario) {
                abrirModalEditarEmpleado(config.estadoPrevio);
            } else {
                abrirModalCrearEmpleado(config.estadoPrevio);
            }
        }
    })();
</script>
@endpush
