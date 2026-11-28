<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />
    <title>Captura Móvil {{ $orden->codigo_ord }} — InfoMeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Jockey+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="background: var(--bg-app);">
@php
    $req = $progresoSeries['total_requeridos'];
    $reg = $progresoSeries['total_registrados'];
    $pct = $req > 0 ? (int) round(($reg / $req) * 100) : 100;
@endphp

<!-- Cabecera Mobile-First -->
<header style="background: var(--sidebar-bg); color: #FFFFFF; padding: 16px 18px; display: flex; justify-content: space-between; align-items: center;">
    <div style="display: flex; align-items: center; gap: 10px;">
        <div class="brand-icon">IM</div>
        <div>
            <div style="font-family: var(--font-brand); font-size: 22px; line-height: 1;">InfoMeta Móvil</div>
            <div style="font-size: 11.5px; color: var(--sidebar-text);">{{ $orden->codigo_ord }} · {{ $orden->cliente?->nombre_razon_social }}</div>
        </div>
    </div>
    <a href="{{ route('taller.ensamblajes.show', $orden->codigo_ord) }}" class="btn btn-secondary btn-sm">Estación</a>
</header>

<main style="max-width: 540px; margin: 0 auto; padding: 16px; display: flex; flex-direction: column; gap: 16px;">
    @if (session('success'))
        <div class="banner-success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="banner-danger">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
        <div class="banner-danger">{{ $errors->first() }}</div>
    @endif

    <!-- Barra de Progreso X de Y -->
    <section class="card" style="padding: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <span class="form-label">Progreso de Series y Etiquetas</span>
            <span class="badge {{ $progresoSeries['completo'] ? 'badge-success' : 'badge-info' }}">
                {{ $reg }} de {{ $req }} registradas ({{ $pct }}%)
            </span>
        </div>
        <div style="width: 100%; height: 10px; background: var(--neutral-bg); border-radius: var(--radius-pill); overflow: hidden;">
            <div style="width: {{ $pct }}%; height: 100%; background: {{ $progresoSeries['completo'] ? 'var(--success-dot)' : 'var(--primary)' }}; transition: width 0.25s ease;"></div>
        </div>
    </section>

    <!-- Formulario Mobile-First de Captura S/N + Cámara -->
    @if (! $progresoSeries['completo'])
        <section class="card" style="padding: 18px;">
            <h2 style="font-size: 16px; font-weight: 700; margin-bottom: 12px;">Capturar Etiqueta S/N (CU-05)</h2>

            <form method="POST" action="{{ route('taller.ensamblajes.series.store', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <input type="hidden" name="return_url" value="{{ $urlActualFirmada }}" />

                <div class="form-group">
                    <label class="form-label">1. Selecciona Componente Pendiente *</label>
                    <select name="sku" class="input-control" style="height: 48px; font-size: 14px;" required>
                        @foreach ($progresoSeries['items'] as $it)
                            @if ($it['requiere_serie'] && $it['pendientes'] > 0)
                                <option value="{{ $it['sku'] }}" @selected(old('sku') === $it['sku'])>
                                    {{ $it['sku'] }} — {{ $it['nombre'] }} (Faltan {{ $it['pendientes'] }})
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">2. Número de Serie (S/N) *</label>
                    <input
                        type="text"
                        name="numero_serie"
                        value="{{ old('numero_serie') }}"
                        class="input-control code-mono"
                        style="height: 48px; font-size: 15px;"
                        placeholder="Escribe o escanea el S/N..."
                        required
                    />
                </div>

                <div class="form-group">
                    <label class="form-label">3. Fotografiar Etiqueta S/N (WebP &lt; 500 KB) *</label>
                    <input
                        type="file"
                        name="foto_etiqueta"
                        accept="image/*"
                        capture="environment"
                        class="input-control"
                        style="height: 48px; padding-top: 11px;"
                        required
                    />
                </div>

                <button type="submit" class="btn btn-primary" style="height: 50px; font-size: 15px; width: 100%;">
                    Guardar S/N y Subir Etiqueta
                </button>
            </form>
        </section>
    @else
        <div class="banner-success">
            <strong>¡Trazabilidad completada!</strong> Todas las unidades serializadas de {{ $orden->codigo_ord }} cuentan con S/N y fotografía WebP registrada. Puedes volver a la estación para finalizar el Control de Calidad.
        </div>
    @endif

    <!-- Subir foto general de trabajo opcional -->
    <section class="card" style="padding: 18px;">
        <h3 style="font-size: 14.5px; font-weight: 700; margin-bottom: 6px;">Fotografía General del Armado (Opcional)</h3>
        <p class="cell-sub" style="margin-bottom: 12px;">Evidencia adicional de instalación o cableado (no sustituye las etiquetas S/N).</p>
        <form method="POST" action="{{ route('taller.ensamblajes.foto-trabajo.store', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 10px;">
            @csrf
            <input type="hidden" name="return_url" value="{{ $urlActualFirmada }}" />
            <input type="file" name="foto_trabajo" accept="image/*" capture="environment" class="input-control" style="height: 46px; padding-top: 10px;" required />
            <button type="submit" class="btn btn-secondary" style="height: 46px; width: 100%;">Subir Foto de Trabajo</button>
        </form>
    </section>

    <!-- Galería de Evidencias WebP cargadas -->
    <section class="card" style="padding: 16px;">
        <span class="form-label" style="display: block; margin-bottom: 10px;">Evidencias WebP Cargadas ({{ $evidencias->count() }})</span>
        @if ($evidencias->isEmpty())
            <p class="cell-sub">Aún no se subieron fotos para esta orden.</p>
        @else
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                @foreach ($evidencias as $ev)
                    <a href="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" target="_blank" style="text-decoration: none; border: 1px solid var(--border-light); border-radius: var(--radius-md); overflow: hidden; background: var(--bg-subtle);">
                        <img src="{{ asset('storage/' . $ev->ruta_archivo_webp) }}" alt="{{ $ev->tipo_foto }}" style="width: 100%; height: 105px; object-fit: cover;" />
                        <div style="padding: 6px 8px;">
                            <span class="cell-main" style="font-size: 11.5px;">{{ $ev->tipo_foto }}</span>
                            <span class="code-mono" style="font-size: 10.5px;">{{ $ev->peso_kb }} KB</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</main>
</body>
</html>
