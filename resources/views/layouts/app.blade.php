<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'InfoMeta — Sistema Transaccional')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Jockey+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $usuarioAuth = auth()->user();
    $rolNombre = $usuarioAuth?->rol?->nombre ?? 'Sin Rol';
    $partesNombre = preg_split('/\s+/', trim($usuarioAuth?->nombre_completo ?? 'IM'));
    $iniciales = strtoupper(
        substr($partesNombre[0] ?? 'I', 0, 1) .
        substr($partesNombre[1] ?? ($partesNombre[0] ?? 'M'), 0, 1)
    );
    $mesesEs = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $fechaHoyTexto = now()->format('d') . ' ' . $mesesEs[(int) now()->format('n') - 1] . ' ' . now()->format('Y');
    $panelRaiz = match ($rolNombre) {
        'Administrador' => 'Panel de Administrador',
        'Asesor de Ventas' => 'Panel de Preventa',
        'Cajero' => 'Panel de Caja',
        'Técnico de Ensamblaje' => 'Panel de Taller',
        default => 'InfoMeta',
    };
@endphp

<div class="app-shell">
    <div id="sidebarOverlay" class="sidebar-overlay" onclick="toggleSidebar(false)"></div>

    <!-- SIDEBAR DE NAVEGACIÓN -->
    <aside id="appSidebar" class="sidebar">
        <div class="sidebar-top">
            <a href="{{ url('/') }}" class="brand">
                <div class="brand-icon">IM</div>
                <span class="brand-name">InfoMeta</span>
            </a>

            @if ($rolNombre === 'Administrador')
                <nav class="nav-group">
                    <div class="nav-group-title">Principal</div>
                    <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Resumen general</a>
                    <a href="{{ route('admin.usuarios.index') }}" class="nav-item {{ request()->routeIs('admin.usuarios.*') ? 'active' : '' }}">Usuarios y Roles</a>
                    <a href="{{ route('admin.tasa-cambio.index') }}" class="nav-item {{ request()->routeIs('admin.tasa-cambio.*') ? 'active' : '' }}">Tasa de Cambio y Parámetros</a>
                    <a href="{{ route('admin.catalogo') }}" class="nav-item {{ request()->routeIs('admin.catalogo*') ? 'active' : '' }}">Catálogo e Inventario</a>
                    <a href="{{ route('admin.rma') }}" class="nav-item {{ request()->routeIs('admin.rma*') ? 'active' : '' }}">Garantías y RMA</a>
                </nav>

                <nav class="nav-group">
                    <div class="nav-group-title">Administración</div>
                    <a href="{{ route('admin.compras') }}" class="nav-item {{ request()->routeIs('admin.compras*') || request()->routeIs('admin.proveedores*') ? 'active' : '' }}">Compras a Proveedores</a>
                    <a href="{{ route('admin.autorizaciones') }}" class="nav-item {{ request()->routeIs('admin.autorizaciones*') ? 'active' : '' }}">
                        <span>Autorizaciones</span>
                        @if (($sidebarAutPendientesCount ?? 0) > 0)
                            <span class="nav-counter">{{ $sidebarAutPendientesCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.auditoria') }}" class="nav-item {{ request()->routeIs('admin.auditoria*') ? 'active' : '' }}">Reportes y Auditoría</a>
                    <a href="{{ route('admin.sop') }}" class="nav-item {{ request()->routeIs('admin.sop*') ? 'active' : '' }}">Manuales SOP</a>
                </nav>
            @elseif ($rolNombre === 'Asesor de Ventas')
                <nav class="nav-group">
                    <div class="nav-group-title">Preventa</div>
                    <a href="{{ route('preventa.dashboard') }}" class="nav-item {{ request()->routeIs('preventa.dashboard') ? 'active' : '' }}">Panel Preventa</a>
                    <a href="{{ route('preventa.catalogo') }}" class="nav-item {{ request()->routeIs('preventa.catalogo*') ? 'active' : '' }}">Catálogo / Búsqueda</a>
                    <a href="{{ route('preventa.cotizaciones') }}" class="nav-item {{ request()->routeIs('preventa.cotizaciones*') ? 'active' : '' }}">Cotizaciones y Armado</a>
                    <a href="{{ route('preventa.ordenes') }}" class="nav-item {{ request()->routeIs('preventa.ordenes*') ? 'active' : '' }}">Órdenes Maestras</a>
                    <a href="{{ route('preventa.clientes') }}" class="nav-item {{ request()->routeIs('preventa.clientes*') ? 'active' : '' }}">Clientes</a>
                </nav>

                <nav class="nav-group">
                    <div class="nav-group-title">Taller y Entregas</div>
                    <a href="{{ route('preventa.reparaciones') }}" class="nav-item {{ request()->routeIs('preventa.reparaciones*') ? 'active' : '' }}">Recepción Servicio Técnico</a>
                    <a href="{{ route('preventa.presupuestos') }}" class="nav-item {{ request()->routeIs('preventa.presupuestos*') ? 'active' : '' }}">Presupuestos REP</a>
                    <a href="{{ route('preventa.entregas') }}" class="nav-item {{ request()->routeIs('preventa.entregas*') ? 'active' : '' }}">Entregas</a>
                </nav>
            @elseif ($rolNombre === 'Cajero')
                <nav class="nav-group">
                    <div class="nav-group-title">Tesorería y Caja</div>
                    <a href="{{ route('caja.dashboard') }}" class="nav-item {{ request()->routeIs('caja.dashboard') ? 'active' : '' }}">Resumen de Caja</a>
                    <a href="{{ route('caja.turno') }}" class="nav-item {{ request()->routeIs('caja.turno*') ? 'active' : '' }}">Apertura y Turno de Caja</a>
                    <a href="{{ route('caja.cobros') }}" class="nav-item {{ request()->routeIs('caja.cobros*') || request()->routeIs('caja.comprobantes*') ? 'active' : '' }}">Cobros y Comprobantes</a>
                    <a href="{{ route('caja.arqueo') }}" class="nav-item {{ request()->routeIs('caja.arqueo*') ? 'active' : '' }}">Arqueo Diario</a>
                </nav>
            @elseif ($rolNombre === 'Técnico de Ensamblaje')
                <nav class="nav-group">
                    <div class="nav-group-title">Taller Técnico</div>
                    <a href="{{ route('taller.dashboard') }}" class="nav-item {{ request()->routeIs('taller.dashboard') ? 'active' : '' }}">Resumen de Taller</a>
                    <a href="{{ route('taller.ensamblajes') }}" class="nav-item {{ request()->routeIs('taller.ensamblajes*') ? 'active' : '' }}">Tablero Kanban Ensamblajes</a>
                    <a href="{{ route('taller.reparaciones') }}" class="nav-item {{ request()->routeIs('taller.reparaciones*') ? 'active' : '' }}">Diagnóstico y Reparaciones (REP)</a>
                    <a href="{{ route('taller.sop') }}" class="nav-item {{ request()->routeIs('taller.sop*') ? 'active' : '' }}">Manuales y Guías (SOP)</a>
                </nav>
            @endif
        </div>

        <div class="sidebar-footer">
            <div class="location-box">
                <span class="location-title">Alto San Pedro</span>
                <span class="location-sub">Santa Cruz, Bolivia</span>
            </div>
            <div class="sidebar-divider"></div>
            <div class="user-profile">
                <div class="user-avatar">{{ $iniciales }}</div>
                <div>
                    <div class="user-name">{{ $usuarioAuth?->nombre_completo }}</div>
                    <div class="user-role">{{ $rolNombre }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sidebar-logout-btn">Cerrar sesión</button>
            </form>
        </div>
    </aside>

    <!-- CONTENEDOR PRINCIPAL -->
    <div class="main-wrapper">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleSidebar(true)" aria-label="Abrir menú">
                    ☰
                </button>
                <div class="breadcrumbs">
                    <span class="breadcrumb-muted">@yield('breadcrumb-parent', $panelRaiz)</span>
                    <span class="breadcrumb-sep">/</span>
                    <span class="breadcrumb-current">@yield('breadcrumb-current', 'Inicio')</span>
                </div>
            </div>

            <div class="topbar-status">
                @if (isset($topbarTasaVigente) && $topbarTasaVigente)
                    <span class="tc-pill" title="Tasa de cambio vigente de solo lectura (RN-09)">
                        USD Bs. {{ number_format((float) $topbarTasaVigente->tasa_usd, 2) }}
                        @if ($rolNombre === 'Administrador')
                            · USDT Bs. {{ number_format((float) $topbarTasaVigente->tasa_usdt, 2) }}
                        @endif
                    </span>
                    <div class="topbar-divider"></div>
                @endif

                <div class="online-indicator">
                    <span class="online-dot"></span>
                    <span>Sistema en línea</span>
                </div>
                <div class="topbar-divider"></div>
                <span>{{ $fechaHoyTexto }}</span>
                <div class="topbar-divider"></div>
                <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Salir</button>
                </form>
            </div>
        </header>

        <!-- ÁREA DE CONTENIDO -->
        <main class="content-area">
            @if (session('success'))
                <div class="banner-success">
                    <strong>Operación exitosa:</strong> {{ session('success') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="banner-warning">
                    <strong>Aviso operativo:</strong> {{ session('warning') }}
                </div>
            @endif

            @if (session('error'))
                <div class="banner-danger">
                    <strong>Atención:</strong> {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="banner-danger">
                    <strong>Revisa los siguientes campos:</strong>
                    <ul style="margin-left: 18px; margin-top: 4px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function toggleSidebar(open) {
        const sidebar = document.getElementById('appSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!sidebar || !overlay) return;
        sidebar.classList.toggle('open', open);
        overlay.classList.toggle('open', open);
    }
</script>
@stack('scripts')
</body>
</html>
