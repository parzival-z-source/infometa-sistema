<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Enlace Móvil Expirado o No Autorizado — InfoMeta</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Jockey+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login-shell">
    <div class="login-card">
        <div class="login-brand">
            <div class="login-brand-icon">IM</div>
            <span class="login-brand-name">InfoMeta</span>
        </div>

        <div class="banner-danger">
            <strong>Acceso móvil bloqueado (CU-05 flujo 7a):</strong><br>
            {{ $motivoBloqueo }}
        </div>

        <a href="{{ route('taller.ensamblajes.show', $orden->codigo_ord) }}" class="btn btn-primary" style="width: 100%;">
            Ir a la Orden y Regenerar QR
        </a>
    </div>
</div>
</body>
</html>
