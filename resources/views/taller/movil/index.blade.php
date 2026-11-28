@extends('layouts.mobile-taller')

@section('title', 'Órdenes de Trabajo — Taller Móvil | InfoMeta')

@push('styles')
<style>
    .mo-page-title {
        font-size: 28px;
        font-weight: 700;
        color: #17232B;
        line-height: 1.2;
        letter-spacing: -0.02em;
        margin: 0;
        padding: 8px 20px 0 20px;
    }

    .mo-body {
        padding: 0 20px 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    /* Control segmentado */
    .mo-segmented {
        height: 44px;
        padding: 4px;
        background-color: #E9EDF0;
        border-radius: 10px;
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 4px;
    }

    .mo-seg-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 500;
        color: #74808B;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .mo-seg-tab.active {
        background-color: #FFFFFF;
        color: #2264E5;
        font-weight: 600;
        box-shadow: 0 3px 12px rgba(24, 44, 61, 0.04);
    }

    /* Lista de tarjetas */
    .mo-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .mo-card {
        background-color: #FFFFFF;
        border: 1px solid #E9EDF0;
        border-radius: 16px;
        box-shadow: 0 3px 12px rgba(24, 44, 61, 0.04);
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .mo-card-meta {
        font-size: 12px;
        font-weight: 600;
        color: #74808B;
    }

    .mo-card-title {
        font-size: 17px;
        font-weight: 600;
        color: #17232B;
        line-height: 21px;
        margin: 0;
    }

    .mo-card-client {
        font-size: 13px;
        color: #17232B;
    }

    .mo-badge-proceso {
        display: inline-flex;
        align-items: center;
        align-self: flex-start;
        background-color: #EFF5FF;
        color: #2563EB;
        font-size: 12px;
        font-weight: 600;
        border-radius: 6px;
        padding: 5px 9px;
    }

    .mo-badge-pendiente {
        display: inline-flex;
        align-items: center;
        align-self: flex-start;
        gap: 6px;
        background-color: #EDF2F7;
        color: #596C7F;
        font-size: 11px;
        font-weight: 600;
        border-radius: 100px;
        padding: 4px 9px;
    }

    .mo-dot-pend {
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background-color: #596C7F;
        display: inline-block;
    }

    .mo-btn-primary {
        width: 100%;
        height: 43px;
        border-radius: 10px;
        padding: 0 14px;
        background-color: #2264E5;
        border: none;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
    }

    .mo-btn-outline {
        width: 100%;
        height: 43px;
        border-radius: 10px;
        padding: 0 14px;
        background-color: #FFFFFF;
        border: 1px solid #E1E6EB;
        color: #17232B;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
    }

    .mo-empty {
        background-color: #FFFFFF;
        border: 1px solid #E9EDF0;
        border-radius: 16px;
        padding: 36px 20px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    /* Hoja de confirmación móvil */
    .mo-sheet-backdrop {
        position: fixed;
        inset: 0;
        background-color: rgba(18, 29, 48, 0.52);
        display: none;
        align-items: flex-end;
        justify-content: center;
        z-index: 60;
        padding: 12px;
    }

    .mo-sheet-backdrop.open {
        display: flex;
    }

    .mo-sheet-card {
        width: 100%;
        max-width: 456px;
        background-color: #FFFFFF;
        border-radius: 18px;
        padding: 22px 20px;
        box-shadow: 0 16px 40px rgba(15, 23, 42, 0.22);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
</style>
@endpush

@section('content')
    <h1 class="mo-page-title">Órdenes de Trabajo</h1>

    <div class="mo-body">
        {{-- Control segmentado --}}
        <div class="mo-segmented" role="tablist" aria-label="Filtrar órdenes">
            <a
                href="{{ route('taller.movil.index', ['tab' => 'todas']) }}"
                class="mo-seg-tab {{ $tab === 'todas' ? 'active' : '' }}"
                role="tab"
                aria-selected="{{ $tab === 'todas' ? 'true' : 'false' }}"
            >
                Todas ({{ $countTodas }})
            </a>
            <a
                href="{{ route('taller.movil.index', ['tab' => 'proceso']) }}"
                class="mo-seg-tab {{ $tab === 'proceso' ? 'active' : '' }}"
                role="tab"
                aria-selected="{{ $tab === 'proceso' ? 'true' : 'false' }}"
            >
                En Proceso ({{ $countEnProceso }})
            </a>
        </div>

        {{-- Lista de tarjetas --}}
        <div class="mo-list">
            @forelse ($ordenes as $ord)
                <article class="mo-card">
                    <div class="mo-card-meta">
                        <span style="font-family: 'JetBrains Mono', ui-monospace, monospace;">{{ $ord['codigo'] }}</span>
                        <span> - {{ $ord['fecha_texto'] }}</span>
                    </div>

                    <h2 class="mo-card-title">{{ $ord['titulo'] }}</h2>

                    <div class="mo-card-client">Cliente: {{ $ord['cliente'] }}</div>

                    @if ($ord['en_proceso'])
                        <span class="mo-badge-proceso">{{ $ord['estado_tecnico'] }}</span>

                        <a href="{{ $ord['url_continuar'] }}" class="mo-btn-primary">
                            <span>{{ $ord['tipo'] === 'ord' ? 'Continuar Registro' : 'Continuar Reparación' }}</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                    @else
                        @php
                            $initPayload = [
                                'tipo' => $ord['tipo'],
                                'codigo' => $ord['codigo'],
                                'titulo' => $ord['titulo'],
                                'url_post' => $ord['url_iniciar'],
                            ];
                            $initPayloadJson = json_encode($initPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                        @endphp
                        <span class="mo-badge-pendiente">
                            <span class="mo-dot-pend" aria-hidden="true"></span>
                            <span>{{ $ord['estado_tecnico'] }}</span>
                        </span>

                        <button
                            type="button"
                            class="mo-btn-outline"
                            data-payload="{{ $initPayloadJson }}"
                            onclick="abrirConfirmacionMovil(JSON.parse(this.dataset.payload))"
                        >
                            <span>{{ $ord['tipo'] === 'ord' ? 'Iniciar Ensamblaje' : 'Iniciar Diagnóstico' }}</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#74808B" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    @endif
                </article>
            @empty
                <div class="mo-empty">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                    </svg>
                    <div style="font-size: 15px; font-weight: 700; color: #17232B;">
                        {{ $tab === 'proceso' ? 'Sin órdenes en proceso' : 'Sin órdenes activas en taller' }}
                    </div>
                    <div style="font-size: 12.5px; color: #74808B; line-height: 1.45;">
                        {{ $tab === 'proceso'
                            ? 'Inicia una orden pendiente desde la pestaña Todas para comenzar a registrar avances.'
                            : 'Cuando Caja habilite un ensamblaje o Mostrador reciba un equipo, aparecerá aquí.' }}
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Modal de confirmación rápida para iniciar orden desde móvil --}}
    <div id="moSheetConfirm" class="mo-sheet-backdrop" onclick="if (event.target === this) cerrarConfirmacionMovil()">
        <div class="mo-sheet-card" role="dialog" aria-modal="true" aria-labelledby="moSheetTitle">
            <h2 id="moSheetTitle" style="font-size: 18px; font-weight: 700; color: #17232B; margin: 0;">¿Iniciar orden?</h2>
            <p id="moSheetDesc" style="font-size: 13px; color: #64748B; line-height: 1.5; margin: 0;">—</p>

            <form id="moFormIniciar" method="POST" action="" style="display: flex; flex-direction: column; gap: 10px;">
                @csrf
                <input type="hidden" id="moInpRecepcion" name="recepcion_verificada" value="1" />
                <input type="hidden" id="moInpOrigen" name="origen" value="movil" />

                <button
                    type="submit"
                    id="moBtnSubmit"
                    style="width: 100%; height: 44px; border-radius: 10px; border: none; background: #2264E5; color: #FFFFFF; font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;"
                >
                    Sí, Iniciar Trabajo
                </button>
                <button
                    type="button"
                    onclick="cerrarConfirmacionMovil()"
                    style="width: 100%; height: 42px; border-radius: 10px; border: none; background: #F1F5F9; color: #334155; font-family: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer;"
                >
                    Cancelar
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function abrirConfirmacionMovil(data) {
        document.getElementById('moFormIniciar').action = data.url_post;
        const inpRec = document.getElementById('moInpRecepcion');
        const inpOri = document.getElementById('moInpOrigen');
        const btn = document.getElementById('moBtnSubmit');
        btn.disabled = false;
        btn.textContent = 'Sí, Iniciar Trabajo';

        if (data.tipo === 'ord') {
            document.getElementById('moSheetTitle').textContent = '¿Iniciar ' + data.codigo + '?';
            document.getElementById('moSheetDesc').textContent =
                'Confirmas recepción física de componentes para ' + data.titulo + '. La orden quedará asignada a tu cuenta.';
            inpRec.disabled = false;
            inpOri.disabled = false;
        } else {
            document.getElementById('moSheetTitle').textContent = '¿Iniciar diagnóstico de ' + data.codigo + '?';
            document.getElementById('moSheetDesc').textContent =
                'La orden pasará a En Diagnóstico y quedará asignada a tu cuenta en taller.';
            inpRec.disabled = true;
            inpOri.disabled = true;
        }

        document.getElementById('moSheetConfirm').classList.add('open');
    }

    function cerrarConfirmacionMovil() {
        document.getElementById('moSheetConfirm').classList.remove('open');
    }

    document.getElementById('moFormIniciar')?.addEventListener('submit', function () {
        const btn = document.getElementById('moBtnSubmit');
        btn.disabled = true;
        btn.textContent = 'Iniciando...';
    });
</script>
@endpush
