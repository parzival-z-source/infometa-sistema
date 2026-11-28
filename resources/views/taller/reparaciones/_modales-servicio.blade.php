<style>
    /* === MODAL 1: ¡PRESUPUESTO ENVIADO AL ASESOR! === */
    .mpenv-card {
        width: 100%;
        max-width: 500px;
        background-color: #FFFFFF;
        border: 1px solid #DEE4EC;
        border-radius: 16px;
        padding: 32px 28px;
        box-shadow: 0 12px 36px rgba(23, 34, 53, 0.12);
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 16px;
        max-height: 92vh;
        overflow-y: auto;
    }

    .mpenv-check-circle {
        width: 52px;
        height: 52px;
        border-radius: 9999px;
        background-color: #EAF8F0;
        color: #157448;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #B7E8CC;
    }

    .mpenv-summary {
        width: 100%;
        background-color: #F8FAFC;
        border: 1px solid #DEE4EC;
        border-radius: 12px;
        padding: 18px;
        text-align: left;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .mpenv-sum-top {
        padding-bottom: 12px;
        border-bottom: 1px solid #DEE4EC;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .mpenv-sum-mid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .mpenv-sum-bot {
        padding-top: 12px;
        border-top: 1px solid #DEE4EC;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .mpenv-banner {
        width: 100%;
        background-color: #EFF5FF;
        border: 1px solid #D6E4FF;
        border-radius: 8px;
        padding: 13px 15px;
        color: #1E40AF;
        font-size: 11.5px;
        line-height: 1.45;
        text-align: left;
    }

    /* === MODAL 3: PREPARAR DEVOLUCIÓN SIN REPARACIÓN === */
    .mdev-card {
        width: 100%;
        max-width: 530px;
        background-color: #FFFFFF;
        border: 1px solid #DEE4EC;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-height: 92vh;
        overflow-y: auto;
    }

    .mdev-red-banner {
        background-color: #FEF2F2;
        border: 1px solid #FECACA;
        border-radius: 10px;
        padding: 13px 15px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .mdev-soft-box {
        background-color: #F8FAFC;
        border: 1px solid #DEE4EC;
        border-radius: 10px;
        padding: 14px 16px;
    }

    .mdev-check-row {
        background-color: #F8FAFC;
        border: 1px solid #DEE4EC;
        border-radius: 8px;
        padding: 10px 12px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        font-size: 12.5px;
        color: #172235;
        line-height: 1.4;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .mdev-check-row:hover {
        border-color: #BFDBFE;
        background-color: #F4F8FF;
    }

    .mdev-check-row input {
        width: 16px;
        height: 16px;
        accent-color: #2563EB;
        margin-top: 1px;
        flex-shrink: 0;
    }

    .mdev-btn-confirm {
        height: 40px;
        padding: 0 18px;
        border-radius: 8px;
        border: none;
        background-color: #2563EB;
        color: #FFFFFF;
        font-family: var(--font-sans);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: opacity 0.15s ease, background-color 0.15s ease;
    }

    .mdev-btn-confirm:hover:not(:disabled) {
        background-color: #1D4ED8;
    }

    .mdev-btn-confirm:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    @media (max-width: 560px) {
        .mpenv-sum-mid {
            grid-template-columns: 1fr;
        }
    }
</style>

{{-- ===================================================================== --}}
{{-- MODAL 1: ¡PRESUPUESTO ENVIADO AL ASESOR!                              --}}
{{-- ===================================================================== --}}
@if (session('presupuesto_enviado'))
    @php
        $pEnv = session('presupuesto_enviado');
    @endphp
    <div id="modalPresupuestoEnviado" class="modal-backdrop open" onclick="if (event.target === this) this.classList.remove('open')">
        <div class="mpenv-card" role="dialog" aria-modal="true" aria-labelledby="mpenvTitulo">
            <div class="mpenv-check-circle" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <div>
                <h2 id="mpenvTitulo" style="font-size: 21px; font-weight: 700; color: #172235; margin: 0;">
                    ¡Presupuesto Enviado al Asesor!
                </h2>
                <p style="font-size: 13px; color: #637085; margin: 6px 0 0 0; line-height: 1.5;">
                    La propuesta <strong>{{ $pEnv['version'] }}</strong> de la orden <strong class="code-mono">{{ $pEnv['codigo_rep'] }}</strong> ya está disponible para que el Asesor gestione la respuesta del cliente.
                </p>
            </div>

            <div class="mpenv-summary">
                <div class="mpenv-sum-top">
                    <div>
                        <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.05em; color: #637085; text-transform: uppercase;">ORDEN / VERSIÓN</div>
                        <div class="code-mono" style="font-size: 16px; font-weight: 700; color: #172235; margin-top: 2px;">
                            {{ $pEnv['codigo_rep'] }} · {{ $pEnv['version'] }}
                        </div>
                    </div>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 9999px; background: #FFF8EB; border: 1px solid #FDE68A; color: #96651D; font-size: 11.5px; font-weight: 600;">
                        <span>●</span>
                        <span>Pendiente de Autorización</span>
                    </span>
                </div>

                <div class="mpenv-sum-mid">
                    <div>
                        <div style="font-size: 10.5px; font-weight: 700; color: #637085; text-transform: uppercase;">Cliente y Equipo</div>
                        <div style="font-size: 13px; font-weight: 600; color: #172235; margin-top: 3px;">{{ $pEnv['cliente'] }}</div>
                        <div style="font-size: 11.5px; color: #637085; margin-top: 2px;">{{ $pEnv['equipo'] }}</div>
                    </div>
                    <div>
                        <div style="font-size: 10.5px; font-weight: 700; color: #637085; text-transform: uppercase;">Asesor Asignado</div>
                        <div style="font-size: 13px; font-weight: 600; color: #172235; margin-top: 3px;">{{ $pEnv['asesor'] }}</div>
                        <div style="font-size: 11.5px; color: #637085; margin-top: 2px;">{{ $pEnv['fecha_hora'] }}</div>
                    </div>
                </div>

                <div class="mpenv-sum-bot">
                    <span style="font-size: 12.5px; color: #475569; font-weight: 500;">
                        Importe total estimado ({{ $pEnv['cantidad_repuestos'] }} {{ $pEnv['cantidad_repuestos'] === 1 ? 'repuesto' : 'repuestos' }} + M.O.)
                    </span>
                    <strong style="font-size: 16px; font-weight: 700; color: #1D4ED8; font-variant-numeric: tabular-nums;">
                        Bs. {{ $pEnv['total_bs'] }}
                    </strong>
                </div>
            </div>

            <div class="mpenv-banner">
                La intervención y la reserva de <strong>{{ $pEnv['repuestos_resumen'] }}</strong> permanecerán bloqueadas hasta que el cliente apruebe el presupuesto.
            </div>

            <a
                href="{{ route('taller.dashboard') }}"
                style="width: 100%; height: 42px; border-radius: 8px; background: #2563EB; color: #FFFFFF; font-size: 13px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;"
            >
                Volver al Tablero de Órdenes
            </a>
        </div>
    </div>
@endif

{{-- ===================================================================== --}}
{{-- MODAL 3: PREPARAR DEVOLUCIÓN SIN REPARACIÓN                           --}}
{{-- ===================================================================== --}}
<div id="modalPrepararDevolucion" class="modal-backdrop" onclick="if (event.target === this) cerrarModalDevolucion()">
    <div class="mdev-card" role="dialog" aria-modal="true" aria-labelledby="mdevTitulo">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <h2 id="mdevTitulo" style="font-size: 18px; font-weight: 700; color: #172235; margin: 0;">Preparar Devolución sin Reparación</h2>
                    <span id="mdevCodigoBadge" class="code-mono" style="padding: 3px 8px; border-radius: 6px; background: #F1F5F9; color: #334155; font-size: 11.5px; font-weight: 700;">REP-000000</span>
                </div>
                <p style="font-size: 12.5px; color: #637085; margin: 4px 0 0 0;">
                    Verifica el estado físico del equipo para habilitar su retiro en Mostrador.
                </p>
            </div>
            <button
                type="button"
                onclick="cerrarModalDevolucion()"
                aria-label="Cerrar"
                style="width: 28px; height: 28px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-size: 18px; line-height: 1; cursor: pointer; flex-shrink: 0;"
            >×</button>
        </div>

        <div class="mdev-red-banner">
            <div style="min-width: 0; flex: 1;">
                <div id="mdevBannerTitulo" style="font-size: 13px; font-weight: 700; color: #991B1B;">Equipo sin intervención técnica</div>
                <div id="mdevBannerSub" style="font-size: 11.5px; color: #7F1D1D; margin-top: 3px; line-height: 1.4;">
                    Intervención técnica y uso de repuestos bloqueados.
                </div>
            </div>
            <span id="mdevMontoPill" style="display: none; padding: 4px 10px; border-radius: 9999px; background: #FFFFFF; border: 1px solid #FCA5A5; color: #B91C1C; font-size: 11.5px; font-weight: 700; white-space: nowrap;">
                Bs. 0,00 ref.
            </span>
        </div>

        <div class="mdev-soft-box" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div>
                <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.05em; color: #637085; text-transform: uppercase;">CLIENTE</div>
                <div id="mdevClienteNombre" style="font-size: 13px; font-weight: 600; color: #172235; margin-top: 3px;">—</div>
                <div id="mdevClienteDoc" style="font-size: 11.5px; color: #637085; margin-top: 2px;">—</div>
            </div>
            <div>
                <div style="font-size: 10px; font-weight: 700; letter-spacing: 0.05em; color: #637085; text-transform: uppercase;">EQUIPO Y ACCESORIOS</div>
                <div id="mdevEquipo" style="font-size: 13px; font-weight: 600; color: #172235; margin-top: 3px;">—</div>
                <div id="mdevAccesorios" style="font-size: 11.5px; color: #637085; margin-top: 2px;">—</div>
            </div>
        </div>

        <form id="formPrepararDevolucionModal" method="POST" action="" style="display: flex; flex-direction: column; gap: 14px;">
            @csrf
            <input type="hidden" name="cargo_diagnostico_bs" value="0.00" />
            <input type="hidden" id="mdevObsHidden" name="observaciones_devolucion" value="" />

            <div style="display: flex; flex-direction: column; gap: 8px;">
                <span style="font-size: 12.5px; font-weight: 700; color: #172235;">Verificación previa al retiro *</span>

                <label class="mdev-check-row">
                    <input type="checkbox" class="mdev-chk-obligatorio" />
                    <span>Equipo reensamblado y cerrado en su condición física de ingreso.</span>
                </label>

                <label class="mdev-check-row">
                    <input type="checkbox" class="mdev-chk-obligatorio" />
                    <span id="mdevChkAccesoriosTxt">Accesorios completos verificados.</span>
                </label>

                <label class="mdev-check-row">
                    <input type="checkbox" class="mdev-chk-obligatorio" />
                    <span>Sin repuestos instalados ni consumidos del almacén.</span>
                </label>
            </div>

            <div class="mdev-soft-box" style="display: flex; flex-direction: column; gap: 10px;">
                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 12.5px;">
                    <span style="color: #637085;">Cargo por diagnóstico autorizado:</span>
                    <strong style="color: #172235;">Bs. 0,00 (Sin cargo)</strong>
                </div>
                <div style="height: 1px; background-color: #E5E9EF;"></div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12px;">
                    <span style="color: #637085;">Técnico:</span>
                    <span style="padding: 3px 9px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-weight: 600;">Preparada para Devolución</span>
                    <span style="color: #637085;">Financiero:</span>
                    <span style="padding: 3px 9px; border-radius: 9999px; background: #EAF8F0; color: #157448; font-weight: 600;">Sin Cargo</span>
                </div>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                <button
                    type="button"
                    onclick="cerrarModalDevolucion()"
                    style="height: 40px; padding: 0 16px; border-radius: 8px; border: none; background: #F1F5F9; color: #374151; font-family: var(--font-sans); font-size: 13px; font-weight: 600; cursor: pointer;"
                >
                    Cancelar
                </button>
                <button type="submit" id="btnConfirmarDevolucionModal" class="mdev-btn-confirm" disabled>
                    Confirmar Preparada para Devolución
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        let devDataActual = null;

        function actualizarBotonDevolucion() {
            const chks = Array.from(document.querySelectorAll('#modalPrepararDevolucion .mdev-chk-obligatorio'));
            const todos = chks.length === 3 && chks.every(function (c) { return c.checked; });
            const btn = document.getElementById('btnConfirmarDevolucionModal');
            if (btn) btn.disabled = !todos;
        }

        document.querySelectorAll('#modalPrepararDevolucion .mdev-chk-obligatorio').forEach(function (chk) {
            chk.addEventListener('change', actualizarBotonDevolucion);
        });

        window.cerrarModalDevolucion = function () {
            const el = document.getElementById('modalPrepararDevolucion');
            if (el) el.classList.remove('open');
        };

        window.abrirModalPrepararDevolucion = function (data) {
            devDataActual = data;
            document.getElementById('mdevCodigoBadge').textContent = data.codigo_rep || 'REP';
            document.getElementById('mdevClienteNombre').textContent = data.cliente || '—';
            document.getElementById('mdevClienteDoc').textContent = data.cliente_doc || '—';
            document.getElementById('mdevEquipo').textContent = data.equipo || '—';
            document.getElementById('mdevAccesorios').textContent = data.accesorios || 'Sin accesorios declarados';
            document.getElementById('mdevChkAccesoriosTxt').textContent =
                'Accesorios completos verificados (' + (data.accesorios || 'sin accesorios declarados') + ').';

            const bTitle = document.getElementById('mdevBannerTitulo');
            const bSub = document.getElementById('mdevBannerSub');
            const mPill = document.getElementById('mdevMontoPill');

            if (data.tiene_presupuesto && data.version) {
                bTitle.textContent = 'Presupuesto ' + data.version + ' Rechazado por el Cliente';
                bSub.textContent = (data.fecha_contexto ? (data.fecha_contexto + ' · ') : '') + 'Intervención técnica y uso de repuestos bloqueados.';
                if (data.monto_ref_bs) {
                    mPill.textContent = 'Bs. ' + data.monto_ref_bs + ' ref.';
                    mPill.style.display = 'inline-flex';
                } else {
                    mPill.style.display = 'none';
                }
            } else {
                bTitle.textContent = data.motivo_titulo || 'Equipo sin intervención técnica';
                bSub.textContent = (data.fecha_contexto ? (data.fecha_contexto + ' · ') : '') + 'Intervención técnica y uso de repuestos bloqueados.';
                mPill.style.display = 'none';
            }

            const form = document.getElementById('formPrepararDevolucionModal');
            form.action = data.url_post;

            document.querySelectorAll('#modalPrepararDevolucion .mdev-chk-obligatorio').forEach(function (chk) {
                chk.checked = false;
            });
            actualizarBotonDevolucion();

            const btn = document.getElementById('btnConfirmarDevolucionModal');
            btn.textContent = 'Confirmar Preparada para Devolución';

            document.getElementById('modalPrepararDevolucion').classList.add('open');
        };

        document.getElementById('formPrepararDevolucionModal')?.addEventListener('submit', function () {
            const extra = devDataActual && devDataActual.nota_extra ? (' ' + devDataActual.nota_extra) : '';
            document.getElementById('mdevObsHidden').value =
                'Verificación previa al retiro completada: equipo reensamblado en su condición física de ingreso, accesorios verificados (' +
                ((devDataActual && devDataActual.accesorios) || 'sin accesorios') +
                '), sin repuestos instalados ni consumidos del almacén.' + extra;
            const btn = document.getElementById('btnConfirmarDevolucionModal');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Confirmando...';
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.cerrarModalDevolucion();
                const mp = document.getElementById('modalPresupuestoEnviado');
                if (mp) mp.classList.remove('open');
            }
        });
    })();
</script>
