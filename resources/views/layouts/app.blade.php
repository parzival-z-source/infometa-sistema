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
        'Asesor de Ventas' => 'Ventas',
        'Cajero' => 'Caja',
        'Técnico de Ensamblaje' => 'Módulo técnico',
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
                <style>
                    .sidebar .nav-item.admin-nav.active {
                        background-color: #1A3459;
                        color: #FFFFFF;
                        font-weight: 600;
                        border-radius: 10px;
                    }
                    .sidebar .nav-item.admin-nav.active svg {
                        color: #75D1C7;
                    }
                </style>
                <nav class="nav-group">
                    <div class="nav-group-title">PRINCIPAL</div>

                    <a href="{{ route('admin.dashboard') }}" class="nav-item admin-nav {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span>Resumen general</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.usuarios.index') }}" class="nav-item admin-nav {{ request()->routeIs('admin.usuarios.*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>Usuarios y Roles</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.catalogo') }}" class="nav-item admin-nav {{ request()->routeIs('admin.catalogo*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                            <span>Catálogo e Inventario</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.auditoria') }}" class="nav-item admin-nav {{ request()->routeIs('admin.auditoria*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="18" y1="20" x2="18" y2="10"></line>
                                <line x1="12" y1="20" x2="12" y2="4"></line>
                                <line x1="6" y1="20" x2="6" y2="14"></line>
                            </svg>
                            <span>Reportes y Auditoría</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.rma') }}" class="nav-item admin-nav {{ request()->routeIs('admin.rma*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="M9 12l2 2 4-4"></path>
                            </svg>
                            <span>Garantías y RMA</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.compras') }}" class="nav-item admin-nav {{ request()->routeIs('admin.compras*') || request()->routeIs('admin.proveedores*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <span>Compras a Proveedores</span>
                        </span>
                    </a>

                    <a href="{{ route('admin.autorizaciones') }}" class="nav-item admin-nav {{ request()->routeIs('admin.autorizaciones*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 11l3 3L22 4"></path>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                            <span>Autorizaciones</span>
                        </span>
                        @if (($sidebarAutPendientesCount ?? 0) > 0)
                            <span class="nav-counter">{{ $sidebarAutPendientesCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('admin.sop') }}" class="nav-item admin-nav {{ request()->routeIs('admin.sop*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>Manuales y Guías</span>
                        </span>
                    </a>
                </nav>
            @elseif ($rolNombre === 'Asesor de Ventas')
                <nav class="nav-group">
                    <div class="nav-group-title">ESPACIO DE VENTAS</div>

                    <a href="{{ route('preventa.dashboard') }}" class="nav-item {{ request()->routeIs('preventa.dashboard') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span>Panel Preventa</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.catalogo') }}" class="nav-item {{ request()->routeIs('preventa.catalogo*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                            <span>Catálogo</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.cotizaciones') }}" class="nav-item {{ request()->routeIs('preventa.cotizaciones*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                            <span>Cotizaciones</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.ordenes') }}" class="nav-item {{ request()->routeIs('preventa.ordenes*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                                <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                                <path d="M9 14l2 2 4-4"></path>
                            </svg>
                            <span>Órdenes Maestras</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.clientes') }}" class="nav-item {{ request()->routeIs('preventa.clientes*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>Clientes</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.reparaciones') }}" class="nav-item {{ request()->routeIs('preventa.reparaciones*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                            </svg>
                            <span>Recepción de Servicio Técnico</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.entregas') }}" class="nav-item {{ request()->routeIs('preventa.entregas*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="1" y="3" width="15" height="13" rx="1"></rect>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                <circle cx="18.5" cy="18.5" r="2.5"></circle>
                            </svg>
                            <span>Entregas</span>
                        </span>
                    </a>

                    <a href="{{ route('preventa.presupuestos') }}" class="nav-item {{ request()->routeIs('preventa.presupuestos*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="M9 12l2 2 4-4"></path>
                            </svg>
                            <span>Autorización de Presupuestos</span>
                        </span>
                    </a>
                </nav>
            @elseif ($rolNombre === 'Cajero')
                @php
                    $cajaBloqueada = ! ($sidebarCajaTurnoAbierto ?? false);
                @endphp
                <nav class="nav-group">
                    <div class="nav-group-title">TESORERÍA Y CAJA</div>

                    <a href="{{ route('caja.dashboard') }}" class="nav-item {{ request()->routeIs('caja.dashboard') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span>Panel de Caja</span>
                        </span>
                    </a>

                    <a href="{{ route('caja.turno') }}" class="nav-item {{ request()->routeIs('caja.turno*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 9.9-1"></path>
                            </svg>
                            <span>Apertura / Turno</span>
                        </span>
                    </a>

                    <a href="{{ route('caja.cobros') }}" class="nav-item {{ request()->routeIs('caja.cobros*') || request()->routeIs('caja.comprobantes*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                            <span>Órdenes y Cobros</span>
                        </span>
                        @if ($cajaBloqueada)
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#8B95A3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" title="Requiere apertura de turno">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        @endif
                    </a>

                    <a href="{{ route('caja.arqueo') }}" class="nav-item {{ request()->routeIs('caja.arqueo*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                                <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                                <path d="M9 14l2 2 4-4"></path>
                            </svg>
                            <span>Arqueo de Caja</span>
                        </span>
                        @if ($cajaBloqueada)
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#8B95A3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" title="Requiere apertura de turno">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        @endif
                    </a>
                </nav>
            @elseif ($rolNombre === 'Técnico de Ensamblaje')
                <nav class="nav-group">
                    <div class="nav-group-title">ESPACIO DE TRABAJO</div>

                    <a href="{{ route('taller.dashboard') }}" class="nav-item {{ request()->routeIs('taller.dashboard') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                            </svg>
                            <span>Tablero de Órdenes</span>
                        </span>
                    </a>

                    <a href="{{ route('taller.ensamblajes') }}" class="nav-item {{ request()->routeIs('taller.ensamblajes*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="4" width="16" height="16" rx="2"></rect>
                                <rect x="9" y="9" width="6" height="6"></rect>
                                <line x1="9" y1="1" x2="9" y2="4"></line>
                                <line x1="15" y1="1" x2="15" y2="4"></line>
                                <line x1="9" y1="20" x2="9" y2="23"></line>
                                <line x1="15" y1="20" x2="15" y2="23"></line>
                                <line x1="20" y1="9" x2="23" y2="9"></line>
                                <line x1="20" y1="14" x2="23" y2="14"></line>
                                <line x1="1" y1="9" x2="4" y2="9"></line>
                                <line x1="1" y1="14" x2="4" y2="14"></line>
                            </svg>
                            <span>Historial de Armado</span>
                        </span>
                    </a>

                    <a href="{{ route('taller.reparaciones') }}" class="nav-item {{ request()->routeIs('taller.reparaciones*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                            </svg>
                            <span>Servicio Técnico</span>
                        </span>
                    </a>

                    <a href="{{ route('taller.sop') }}" class="nav-item {{ request()->routeIs('taller.sop*') ? 'active' : '' }}">
                        <span class="nav-item-main">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                            </svg>
                            <span>Manuales/Guías</span>
                        </span>
                    </a>
                </nav>
            @endif
        </div>

        <div class="sidebar-footer">
            <div class="location-box">
                <div class="location-row">
                    <svg class="location-pin" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <div class="location-text">
                        <span class="location-title">Santa Cruz, Bolivia</span>
                        <span class="location-sub">Alto San Pedro</span>
                    </div>
                </div>
            </div>
            <div class="sidebar-divider"></div>
            <div class="user-profile">
                <div class="user-avatar">{{ $iniciales }}</div>
                <div style="min-width: 0;">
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
                    <span class="breadcrumb-sep">{{ in_array($rolNombre, ['Asesor de Ventas', 'Cajero', 'Técnico de Ensamblaje'], true) ? '›' : '/' }}</span>
                    <span class="breadcrumb-current">@yield('breadcrumb-current', 'Inicio')</span>
                </div>
            </div>

            <div class="topbar-status">
                @if ($rolNombre === 'Asesor de Ventas')
                    <div class="online-indicator">
                        <span class="online-dot" style="background-color: #25815F;"></span>
                        <span>Inventario actualizado</span>
                    </div>
                    <div class="topbar-divider"></div>
                    <span>{{ $fechaHoyTexto }}</span>
                    @if (isset($topbarTasaVigente) && $topbarTasaVigente)
                        <div class="topbar-divider"></div>
                        <span class="tc-pill-neutral" title="Tasa de cambio vigente de solo lectura">
                            Tasa del día: <strong>{{ number_format((float) $topbarTasaVigente->tasa_usd, 2, ',', '.') }} Bs/USD</strong>
                        </span>
                    @endif
                    <div class="topbar-divider"></div>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                    </form>
                @elseif ($rolNombre === 'Cajero')
                    <div class="online-indicator">
                        <span class="online-dot" style="background-color: {{ ($sidebarCajaTurnoAbierto ?? false) ? '#25815F' : '#B65D12' }};"></span>
                        <span>{{ ($sidebarCajaTurnoAbierto ?? false) ? 'Turno Abierto' : 'Turno Cerrado' }}</span>
                    </div>
                    <div class="topbar-divider"></div>
                    <span>{{ $fechaHoyTexto }}</span>
                    @if (isset($topbarTasaVigente) && $topbarTasaVigente)
                        <div class="topbar-divider"></div>
                        <span class="tc-pill-neutral" title="Tasa de cambio vigente de solo lectura">
                            Tasa del día: <strong>{{ number_format((float) $topbarTasaVigente->tasa_usd, 2, ',', '.') }} Bs/USD</strong>
                        </span>
                    @endif
                    <div class="topbar-divider"></div>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                    </form>
                @elseif ($rolNombre === 'Técnico de Ensamblaje')
                    <div class="online-indicator">
                        <span class="online-dot" style="background-color: #25815F;"></span>
                        <span style="color: #25815F;">Sistema en línea</span>
                    </div>
                    <div class="topbar-divider"></div>
                    <span>{{ $fechaHoyTexto }}</span>
                    <div class="topbar-divider"></div>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                    </form>
                @elseif ($rolNombre === 'Administrador')
                    <div class="online-indicator">
                        <span class="online-dot" style="background-color: #25815F;"></span>
                        <span style="color: #25815F;">Sistema en línea</span>
                    </div>
                    <div class="topbar-divider"></div>
                    <span>{{ $fechaHoyTexto }}</span>
                    <div class="topbar-divider"></div>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
                    </form>
                @else
                    @if (isset($topbarTasaVigente) && $topbarTasaVigente)
                        <span class="tc-pill" title="Tasa de cambio vigente de solo lectura">
                            USD Bs. {{ number_format((float) $topbarTasaVigente->tasa_usd, 2) }}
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
                @endif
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
