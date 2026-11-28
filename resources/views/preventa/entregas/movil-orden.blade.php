<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Despacho Móvil {{ $orden->codigo_ord }} — InfoMeta</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@500;600&family=Jockey+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body style="background: var(--bg-app);">
<header style="background: var(--sidebar-bg); color: #FFF; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <strong style="font-family: var(--font-brand); font-size: 22px;">InfoMeta Despacho</strong>
        <div style="font-size: 11.5px; color: var(--sidebar-text);">{{ $orden->codigo_ord }} · Venta Directa</div>
    </div>
    <a href="{{ route('preventa.entregas.show', ['ord', $orden->codigo_ord]) }}" class="btn btn-secondary btn-sm">Mostrador</a>
</header>

<main style="max-width: 520px; margin: 0 auto; padding: 16px; display: flex; flex-direction: column; gap: 14px;">
    @if (session('success'))
        <div class="banner-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="banner-danger">{{ session('error') }}</div>
    @endif

    <section class="card" style="padding: 16px;">
        <span class="form-label">Series Registradas: {{ $progresoSeries['total_registrados'] }} / {{ $progresoSeries['total_requeridos'] }}</span>
    </section>

    @if (! $progresoSeries['completo'])
        <section class="card" style="padding: 16px;">
            <form method="POST" action="{{ route('preventa.entregas.ord.series', $orden->codigo_ord) }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 12px;">
                @csrf
                <input type="hidden" name="return_url" value="{{ $urlActualFirmada }}" />
                <select name="sku" class="input-control" style="height: 46px;" required>
                    @foreach ($progresoSeries['items'] as $it)
                        @if ($it['requiere_serie'] && $it['pendientes'] > 0)
                            <option value="{{ $it['sku'] }}">{{ $it['sku'] }} — {{ $it['nombre'] }}</option>
                        @endif
                    @endforeach
                </select>
                <input type="text" name="numero_serie" class="input-control code-mono" style="height: 46px;" placeholder="S/N..." required />
                <input type="file" name="foto_etiqueta" accept="image/*" capture="environment" class="input-control" style="height: 46px; padding-top: 10px;" required />
                <button type="submit" class="btn btn-primary" style="height: 48px; width: 100%;">Guardar S/N y Foto WebP</button>
            </form>
        </section>
    @else
        <div class="banner-success">¡Todas las etiquetas S/N están listas! Ya puedes confirmar el acta en mostrador.</div>
    @endif
</main>
</body>
</html>
