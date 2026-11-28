@extends('layouts.app')

@section('title', 'Apertura de Caja y Registro de Fondo Inicial — InfoMeta')
@section('breadcrumb-parent', 'Caja')
@section('breadcrumb-current', 'Apertura de Turno')

@section('content')
    @php
        $tasaService = app(\App\Services\TasaCambioService::class);
        $tasaHoy = $tasaService->obtenerTasaHoy();
        $tasaVigente = $tasaHoy ?? $tasaService->obtenerTasaVigente();
        $tasaUsd = $tasaVigente ? (float) $tasaVigente->tasa_usd : 0.0;
        $tasaUsdFmt = number_format($tasaUsd, 2, ',', '.');
    @endphp

    <style>
        .trn-page {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Encabezado */
        .trn-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .trn-title {
            font-size: 28px;
            font-weight: 700;
            color: #192D3D;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .trn-subtitle {
            font-size: 14px;
            color: #72808E;
            margin-top: 4px;
        }

        .trn-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 100px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .trn-status-pill.closed {
            background-color: #FFF4E5;
            color: #B65D12;
        }

        .trn-status-pill.open {
            background-color: #ECFDF3;
            color: #167647;
        }

        /* Tarjeta de contexto 3 columnas */
        .trn-context-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 8px;
            padding: 20px 24px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            box-shadow: var(--shadow-card);
        }

        .trn-ctx-item {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .trn-ctx-label {
            font-size: 11.5px;
            color: #72808E;
        }

        .trn-ctx-val {
            font-size: 13.5px;
            font-weight: 600;
            color: #192D3D;
            margin-top: 2px;
        }

        /* Grid principal 2 columnas */
        .trn-main-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.6fr) minmax(360px, 1fr);
            gap: 24px;
            align-items: start;
        }

        .trn-card {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 12px;
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            box-shadow: var(--shadow-card);
        }

        .trn-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .trn-icon-box {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background-color: #EDF2F8;
            color: #1A3459;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .trn-card-title {
            font-size: 18px;
            font-weight: 600;
            color: #192D3D;
            line-height: 1.25;
        }

        .trn-card-sub {
            font-size: 12px;
            color: #72808E;
            margin-top: 2px;
        }

        /* Campos monetarios grandes 64px */
        .trn-money-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .trn-money-box {
            height: 64px;
            padding: 0 16px;
            border: 1.2px solid #E2E8EE;
            border-radius: 8px;
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .trn-money-box:focus-within {
            border-color: #1A3459;
            box-shadow: 0 0 0 3px rgba(26, 52, 89, 0.1);
        }

        .trn-money-prefix {
            font-size: 18px;
            font-weight: 500;
            color: #72808E;
            flex-shrink: 0;
        }

        .trn-money-input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            text-align: right;
            font-family: var(--font-sans);
            font-size: 28px;
            font-weight: 600;
            color: #1A3459;
        }

        .trn-money-input::-webkit-outer-spin-button,
        .trn-money-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .trn-tc-box {
            background-color: #F8FAFB;
            border: 1px solid #E2E8EE;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .trn-info-banner {
            background-color: #EDF2F8;
            border-radius: 8px;
            padding: 16px;
            color: #1A3459;
            font-size: 12px;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        /* Columna Derecha */
        .trn-total-big {
            font-size: 40px;
            font-weight: 600;
            color: #1A3459;
            line-height: 1.1;
            letter-spacing: -0.02em;
        }

        .trn-divider {
            height: 1px;
            background-color: #E2E8EE;
        }

        .trn-btn-primary {
            width: 100%;
            height: 50px;
            border-radius: 8px;
            border: none;
            background-color: #1A3459;
            color: #FFFFFF;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .trn-btn-primary:hover {
            background-color: #122642;
        }

        .trn-btn-secondary {
            width: 100%;
            height: 42px;
            border-radius: 8px;
            border: 1px solid #E2E8EE;
            background-color: #FFFFFF;
            color: #192D3D;
            font-family: var(--font-sans);
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .trn-btn-secondary:hover {
            background-color: #F8FAFB;
        }

        /* Franja inferior de advertencia */
        .trn-warn-strip {
            background-color: #FFFFFF;
            border: 1px solid #E2E8EE;
            border-radius: 8px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        @media (max-width: 1024px) {
            .trn-main-grid {
                grid-template-columns: 1fr;
            }

            .trn-context-card {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }

        @media (max-width: 640px) {
            .trn-money-grid {
                grid-template-columns: 1fr;
            }

            .trn-card {
                padding: 20px;
            }
        }
    </style>

    <div class="trn-page">
        <!-- Encabezado -->
        <div class="trn-header">
            <div>
                <h1 class="trn-title">Apertura de Caja y Registro de Fondo Inicial</h1>
                <p class="trn-subtitle">Declara el efectivo disponible antes de comenzar tu turno</p>
            </div>

            @if ($turnoAbierto)
                <span class="trn-status-pill open">
                    <span style="width: 8px; height: 8px; border-radius: 99px; background: #167647;"></span>
                    <span>Turno Abierto</span>
                </span>
            @else
                <span class="trn-status-pill closed">
                    <span style="width: 8px; height: 8px; border-radius: 99px; background: #B65D12;"></span>
                    <span>Turno Cerrado</span>
                </span>
            @endif
        </div>

        <!-- Tarjeta horizontal de contexto del turno -->
        <section class="trn-context-card">
            <div class="trn-ctx-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#72808E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <div>
                    <div class="trn-ctx-label">Cajero responsable</div>
                    <div class="trn-ctx-val">{{ auth()->user()?->nombre_completo }}</div>
                </div>
            </div>

            <div class="trn-ctx-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#72808E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                <div>
                    <div class="trn-ctx-label">Ubicación</div>
                    <div class="trn-ctx-val">Alto San Pedro, Santa Cruz</div>
                </div>
            </div>

            <div class="trn-ctx-item">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#72808E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <div>
                    <div class="trn-ctx-label">{{ $turnoAbierto ? 'Fecha y hora de apertura' : 'Fecha y hora del sistema' }}</div>
                    <div class="trn-ctx-val code-mono">
                        {{ $turnoAbierto ? $turnoAbierto->fecha->format('d/m/Y') . ' · ' . substr($turnoAbierto->hora_apertura, 0, 5) : now()->format('d/m/Y · H:i') }}
                    </div>
                </div>
            </div>
        </section>

        @if (! $turnoAbierto)
            <!-- FORMULARIO DE APERTURA EN 2 COLUMNAS -->
            <form id="formAperturaCaja" method="POST" action="{{ route('caja.turno.abrir') }}" style="display: flex; flex-direction: column; gap: 20px;">
                @csrf

                <div class="trn-main-grid">
                    <!-- Columna Izquierda: Fondo inicial del turno -->
                    <section class="trn-card">
                        <div class="trn-card-head">
                            <div class="trn-icon-box" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                    <circle cx="12" cy="12" r="2.5"></circle>
                                    <path d="M6 12h.01M18 12h.01"></path>
                                </svg>
                            </div>
                            <div>
                                <h2 class="trn-card-title">Fondo inicial del turno</h2>
                                <p class="trn-card-sub">Declara el dinero físico disponible en gaveta, por moneda.</p>
                            </div>
                        </div>

                        <div class="trn-money-grid">
                            <div class="form-group">
                                <label for="monto_inicial_bob" class="form-label" style="color: #192D3D;">
                                    Efectivo inicial en bolivianos (BOB)
                                </label>
                                <div class="trn-money-box">
                                    <span class="trn-money-prefix">Bs.</span>
                                    <input
                                        id="monto_inicial_bob"
                                        type="number"
                                        name="monto_inicial_bob"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('monto_inicial_bob', '0.00') }}"
                                        class="trn-money-input"
                                        oninput="recalcularEquivalenteFondo()"
                                        required
                                    />
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="monto_inicial_usd" class="form-label" style="color: #192D3D;">
                                    Efectivo inicial en dólares físicos (USD)
                                </label>
                                <div class="trn-money-box">
                                    <span class="trn-money-prefix">$us</span>
                                    <input
                                        id="monto_inicial_usd"
                                        type="number"
                                        name="monto_inicial_usd"
                                        step="0.01"
                                        min="0"
                                        value="{{ old('monto_inicial_usd', '0.00') }}"
                                        class="trn-money-input"
                                        oninput="recalcularEquivalenteFondo()"
                                        required
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Caja de tasa de cambio -->
                        <div class="trn-tc-box">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#72808E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="17 1 21 5 17 9"></polyline>
                                    <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                                    <polyline points="7 23 3 19 7 15"></polyline>
                                    <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                                </svg>
                                <div>
                                    <div style="font-size: 13px; font-weight: 600; color: #192D3D;">Tipo de cambio USD del día</div>
                                    <div style="font-size: 11.5px; color: #72808E;">Fijado por Administración · Solo lectura</div>
                                </div>
                            </div>
                            @if ($tasaHoy)
                                <div style="font-size: 18px; font-weight: 600; color: #1A3459;">
                                    {{ $tasaUsdFmt }} Bs/USD
                                </div>
                            @elseif ($tasaVigente)
                                <div style="text-align: right;">
                                    <div style="font-size: 18px; font-weight: 600; color: #B65D12;">{{ $tasaUsdFmt }} Bs/USD</div>
                                    <div style="font-size: 11px; color: #B65D12;">Referencia previa (tasa de hoy pendiente)</div>
                                </div>
                            @else
                                <span class="badge badge-warning">Sin tasa configurada hoy</span>
                            @endif
                        </div>

                        <!-- Banner informativo -->
                        <div class="trn-info-banner">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            <span>El fondo inicial es dinero destinado a dar cambio y no se contabiliza como ingreso por ventas. Se utilizará para calcular el efectivo esperado durante el arqueo de caja.</span>
                        </div>
                    </section>

                    <!-- Columna Derecha: Equivalente total en bolivianos -->
                    <aside class="trn-card">
                        <div>
                            <h2 class="trn-card-title">Equivalente total en bolivianos</h2>
                            <div style="display: inline-flex; align-items: center; gap: 5px; font-size: 11px; color: #72808E; margin-top: 4px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                                    <line x1="8" y1="6" x2="16" y2="6"></line>
                                    <line x1="8" y1="10" x2="16" y2="10"></line>
                                </svg>
                                <span>Calculado automáticamente</span>
                            </div>
                        </div>

                        <div>
                            <div id="lblEquivalenteTotalBs" class="trn-total-big">Bs. 0,00</div>
                            <div style="font-size: 12px; color: #72808E; margin-top: 10px; font-weight: 500;">
                                Fondo BOB + (USD físico × {{ $tasaUsdFmt }})
                            </div>
                            <div style="font-size: 11px; color: #72808E; margin-top: 6px; line-height: 1.45;">
                                Valoración de referencia, no ingreso ni conversión física. Los fondos se registran por separado en BOB y USD.
                            </div>
                        </div>

                        <div class="trn-divider"></div>

                        <div style="font-size: 12px; color: #72808E; line-height: 1.45;">
                            Al confirmar, el turno pasará a <strong style="color: #192D3D;">Abierto</strong> y se habilitará el Punto de Venta.
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <button type="submit" class="trn-btn-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Confirmar Apertura e Iniciar Turno</span>
                            </button>

                            <button type="button" class="trn-btn-secondary" onclick="limpiarFondosApertura()">
                                Cancelar
                            </button>
                        </div>
                    </aside>
                </div>

                <!-- Franja inferior de advertencia -->
                <div class="trn-warn-strip">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B65D12" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <div style="font-size: 12px; line-height: 1.4;">
                            <span style="font-weight: 500; color: #192D3D;">Solo se permite un turno abierto a la vez</span>
                            <span style="color: #72808E;"> · Los cobros permanecerán bloqueados hasta confirmar la apertura del turno.</span>
                        </div>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 500; color: #72808E;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>Cobros bloqueados</span>
                    </div>
                </div>
            </form>
        @else
            <!-- MODO LECTURA CUANDO YA HAY UN TURNO ABIERTO -->
            @php
                $fondoBob = (float) $turnoAbierto->monto_inicial_bob;
                $fondoUsd = (float) $turnoAbierto->monto_inicial_usd;
                $equivAbiertoBs = $fondoBob + ($fondoUsd * $tasaUsd);
            @endphp
            <div class="trn-main-grid">
                <section class="trn-card">
                    <div class="trn-card-head">
                        <div class="trn-icon-box" style="background: #ECFDF3; color: #167647;" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <div>
                            <h2 class="trn-card-title">Turno Activo #{{ $turnoAbierto->id_sesion }}</h2>
                            <p class="trn-card-sub">Fondos iniciales declarados en gaveta al abrir la sesión.</p>
                        </div>
                    </div>

                    <div class="trn-money-grid">
                        <div style="background: #F8FAFB; border: 1px solid #E2E8EE; border-radius: 8px; padding: 16px;">
                            <div style="font-size: 12px; color: #72808E;">Efectivo inicial declarado (BOB)</div>
                            <div style="font-size: 26px; font-weight: 600; color: #1A3459; margin-top: 6px;">
                                Bs. {{ number_format($fondoBob, 2, ',', '.') }}
                            </div>
                        </div>

                        <div style="background: #F8FAFB; border: 1px solid #E2E8EE; border-radius: 8px; padding: 16px;">
                            <div style="font-size: 12px; color: #72808E;">Efectivo inicial declarado (USD)</div>
                            <div style="font-size: 26px; font-weight: 600; color: #1A3459; margin-top: 6px;">
                                $us {{ number_format($fondoUsd, 2, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div class="trn-tc-box">
                        <div>
                            <div style="font-size: 13px; font-weight: 600; color: #192D3D;">Ingresos acumulados del turno</div>
                            <div style="font-size: 11.5px; color: #72808E;">Suma consolidada de cobros procesados en esta sesión</div>
                        </div>
                        <div style="font-size: 20px; font-weight: 700; color: #167647;">
                            Bs. {{ number_format((float) $turnoAbierto->total_ingresos_bs, 2, ',', '.') }}
                        </div>
                    </div>
                </section>

                <aside class="trn-card">
                    <div>
                        <h2 class="trn-card-title">Equivalente del fondo inicial</h2>
                        <p class="trn-card-sub">Referencia según tipo de cambio {{ $tasaUsdFmt }} Bs/USD</p>
                    </div>

                    <div class="trn-total-big">
                        Bs. {{ number_format($equivAbiertoBs, 2, ',', '.') }}
                    </div>

                    <div class="trn-divider"></div>

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="{{ route('caja.cobros') }}" class="trn-btn-primary">
                            Ir a Órdenes y Cobros
                        </a>
                        <a href="{{ route('caja.arqueo') }}" class="trn-btn-secondary">
                            Ir a Arqueo y Cierre
                        </a>
                    </div>
                </aside>
            </div>
        @endif

        <!-- Sección inferior discreta: Historial de turnos anteriores -->
        <section class="card" style="margin-top: 6px;">
            <div class="toolbar">
                <div>
                    <span class="cell-main" style="font-size: 15px;">Historial de turnos anteriores</span>
                    <span class="cell-sub">Turnos cerrados del cajero con sus fondos iniciales, ingresos y actas de arqueo.</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sesión</th>
                            <th>Fecha</th>
                            <th>Horario</th>
                            <th>Fondos Iniciales</th>
                            <th>Total Ingresos</th>
                            <th>Diferencias</th>
                            <th style="text-align: right;">Acta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historialTurnos as $hist)
                            @php
                                $conDif = abs((float) $hist->diferencia_bob) >= 0.01 || abs((float) $hist->diferencia_usd) >= 0.01;
                            @endphp
                            <tr>
                                <td><span class="code-mono">#{{ $hist->id_sesion }}</span></td>
                                <td><span class="code-mono">{{ $hist->fecha->format('d/m/Y') }}</span></td>
                                <td><span class="code-mono">{{ substr($hist->hora_apertura, 0, 5) }} - {{ substr((string) $hist->hora_cierre, 0, 5) }}</span></td>
                                <td>
                                    Bs. {{ number_format((float) $hist->monto_inicial_bob, 2, ',', '.') }} /
                                    $us {{ number_format((float) $hist->monto_inicial_usd, 2, ',', '.') }}
                                </td>
                                <td><span class="code-mono">Bs. {{ number_format((float) $hist->total_ingresos_bs, 2, ',', '.') }}</span></td>
                                <td>
                                    @if ($conDif)
                                        <span class="badge badge-warning">
                                            BOB {{ number_format((float) $hist->diferencia_bob, 2, ',', '.') }} / USD {{ number_format((float) $hist->diferencia_usd, 2, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="badge badge-success">● Cuadrado</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('caja.arqueo.reporte', $hist->id_sesion) }}" class="btn btn-secondary btn-sm">Ver acta</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 24px; color: var(--text-muted);">
                                    Aún no tienes turnos cerrados registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    const tasaUsdApertura = {{ $tasaUsd }};

    function recalcularEquivalenteFondo() {
        const inputBob = document.getElementById('monto_inicial_bob');
        const inputUsd = document.getElementById('monto_inicial_usd');
        const lbl = document.getElementById('lblEquivalenteTotalBs');
        if (!inputBob || !inputUsd || !lbl) return;

        const bob = Math.max(0, parseFloat(inputBob.value) || 0);
        const usd = Math.max(0, parseFloat(inputUsd.value) || 0);
        const totalBs = bob + (usd * tasaUsdApertura);

        lbl.textContent = 'Bs. ' + totalBs.toLocaleString('es-BO', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function limpiarFondosApertura() {
        const inputBob = document.getElementById('monto_inicial_bob');
        const inputUsd = document.getElementById('monto_inicial_usd');
        if (inputBob) inputBob.value = '0.00';
        if (inputUsd) inputUsd.value = '0.00';
        recalcularEquivalenteFondo();
    }

    recalcularEquivalenteFondo();
</script>
@endpush
