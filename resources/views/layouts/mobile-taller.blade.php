<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Taller Móvil — InfoMeta')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background-color: #F5F6F8;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #17232B;
            -webkit-font-smoothing: antialiased;
        }

        .mt-shell {
            max-width: 480px;
            width: 100%;
            margin: 0 auto;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            padding-bottom: 76px;
            background-color: #F5F6F8;
        }

        .mt-header {
            height: 72px;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background-color: #F5F6F8;
            flex-shrink: 0;
        }

        .mt-brand {
            font-size: 24px;
            font-weight: 800;
            color: #17232B;
            letter-spacing: -0.03em;
            text-decoration: none;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            gap: 9px;
        }

        .mt-header-right {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .mt-role-tag {
            font-size: 12px;
            font-weight: 500;
            color: #74808B;
        }

        .mt-avatar {
            width: 38px;
            height: 38px;
            border-radius: 9999px;
            background-color: #EAF5EF;
            border: 1px solid #2264E5;
            color: #2264E5;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            flex-shrink: 0;
        }

        .mt-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .mt-flash {
            margin: 0 20px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.4;
        }

        .mt-flash.success {
            background-color: #ECFDF3;
            border: 1px solid #A7F3D0;
            color: #167647;
        }

        .mt-flash.error {
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
        }

        .mt-flash.warning {
            background-color: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
        }

        /* Barra inferior fija */
        .mt-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100%;
            max-width: 480px;
            background-color: #FFFFFF;
            border-top: 1px solid #E1E6EB;
            z-index: 40;
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }

        .mt-bottom-row {
            height: 64px;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .mt-nav-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            text-decoration: none;
            color: #74808B;
            font-size: 10px;
            font-weight: 500;
            transition: color 0.15s ease;
        }

        .mt-nav-link.active {
            color: #2264E5;
            font-weight: 700;
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $uMovil = auth()->user();
    $partesNom = preg_split('/\s+/', trim($uMovil?->nombre_completo ?? 'TE'));
    $inicialesMovil = strtoupper(
        substr($partesNom[0] ?? 'T', 0, 1) .
        substr($partesNom[1] ?? ($partesNom[0] ?? 'E'), 0, 1)
    );
    $logoInfoMetaUrl = file_exists(public_path('images/login-infometa.png'))
        ? asset('images/login-infometa.png')
        : asset('images/logo-infometa.png');
@endphp

<div class="mt-shell">
    <header class="mt-header">
        <a href="{{ route('taller.movil.index') }}" class="mt-brand">
            <img src="{{ $logoInfoMetaUrl }}" alt="InfoMeta" style="width: 36px; height: 36px; object-fit: contain; border-radius: 8px; background: white; padding: 2px;">
            <span>InfoMeta</span>
        </a>
        <div class="mt-header-right">
            <span class="mt-role-tag">Taller</span>
            <a href="{{ route('taller.movil.ajustes') }}" class="mt-avatar" title="{{ $uMovil?->nombre_completo }}">
                {{ $inicialesMovil }}
            </a>
        </div>
    </header>

    <main class="mt-main">
        @if (session('success'))
            <div class="mt-flash success">{{ session('success') }}</div>
        @endif

        @if (session('warning'))
            <div class="mt-flash warning">{{ session('warning') }}</div>
        @endif

        @if (session('error'))
            <div class="mt-flash error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <nav class="mt-bottom-nav" aria-label="Navegación móvil de taller">
        <div class="mt-bottom-row">
            <a href="{{ route('taller.movil.index') }}" class="mt-nav-link {{ request()->routeIs('taller.movil.index') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Órdenes</span>
            </a>

            <a href="{{ route('taller.movil.ajustes') }}" class="mt-nav-link {{ request()->routeIs('taller.movil.ajustes') ? 'active' : '' }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span>Ajustes</span>
            </a>
        </div>
    </nav>
</div>

@stack('scripts')
</body>
</html>
