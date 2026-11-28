@extends('layouts.mobile-taller')

@section('title', 'Ajustes — Taller Móvil | InfoMeta')

@section('content')
    @php
        $partes = preg_split('/\s+/', trim($tecnico?->nombre_completo ?? 'TE'));
        $ini = strtoupper(substr($partes[0] ?? 'T', 0, 1) . substr($partes[1] ?? ($partes[0] ?? 'E'), 0, 1));
    @endphp

    <div style="padding: 8px 20px 20px 20px; display: flex; flex-direction: column; gap: 16px;">
        <h1 style="font-size: 28px; font-weight: 700; color: #17232B; line-height: 1.2; letter-spacing: -0.02em; margin: 0;">
            Ajustes
        </h1>

        {{-- Perfil del Técnico --}}
        <section style="background: #FFFFFF; border: 1px solid #E9EDF0; border-radius: 16px; padding: 18px; box-shadow: 0 3px 12px rgba(24, 44, 61, 0.04); display: flex; align-items: center; gap: 14px;">
            <div style="width: 52px; height: 52px; border-radius: 9999px; background: #EAF5EF; border: 1.5px solid #2264E5; color: #2264E5; font-size: 18px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                {{ $ini }}
            </div>
            <div style="min-width: 0;">
                <div style="font-size: 16px; font-weight: 700; color: #17232B;">{{ $tecnico?->nombre_completo ?? 'Técnico' }}</div>
                <div style="font-size: 12.5px; color: #2264E5; font-weight: 600; margin-top: 2px;">{{ $tecnico?->rol?->nombre ?? 'Técnico de Ensamblaje' }}</div>
                <div style="font-size: 12px; color: #74808B; margin-top: 2px;">{{ $tecnico?->correo }}</div>
            </div>
        </section>

        {{-- Sucursal y datos de estación --}}
        <section style="background: #FFFFFF; border: 1px solid #E9EDF0; border-radius: 16px; padding: 18px; box-shadow: 0 3px 12px rgba(24, 44, 61, 0.04); display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span style="color: #74808B;">Sucursal</span>
                <strong style="color: #17232B;">Alto San Pedro, Santa Cruz</strong>
            </div>
            <div style="height: 1px; background: #EEF2F6;"></div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span style="color: #74808B;">Documento CI</span>
                <strong style="color: #17232B; font-family: 'JetBrains Mono', ui-monospace, monospace;">{{ $tecnico?->ci ?? '—' }}</strong>
            </div>
            <div style="height: 1px; background: #EEF2F6;"></div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <span style="color: #74808B;">Estado de sesión</span>
                <span style="padding: 3px 9px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-size: 11.5px; font-weight: 600;">● Conectado</span>
            </div>
        </section>

        {{-- Acciones --}}
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <a
                href="{{ route('taller.dashboard') }}"
                style="width: 100%; height: 46px; border-radius: 12px; background: #FFFFFF; border: 1px solid #E1E6EB; color: #17232B; font-size: 13.5px; font-weight: 600; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px;"
            >
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                    <line x1="8" y1="21" x2="16" y2="21"></line>
                    <line x1="12" y1="17" x2="12" y2="21"></line>
                </svg>
                <span>Ir a Versión Escritorio</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    style="width: 100%; height: 46px; border-radius: 12px; background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;"
                >
                    Cerrar Sesión
                </button>
            </form>
        </div>
    </div>
@endsection
