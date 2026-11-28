<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title>Código QR Expirado — InfoMeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            background-color: #F5F6F8;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #17232B;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .qre-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid #E9EDF0;
            border-radius: 20px;
            padding: 32px 24px;
            box-shadow: 0 12px 32px rgba(24, 44, 61, 0.08);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
        }
        .qre-icon {
            width: 58px;
            height: 58px;
            border-radius: 9999px;
            background: #FFF4E5;
            color: #B65D12;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .qre-btn {
            width: 100%;
            height: 44px;
            border-radius: 10px;
            background: #2264E5;
            color: #FFFFFF;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <div class="qre-card">
        <div style="font-size: 20px; font-weight: 800; color: #17232B; letter-spacing: -0.02em;">InfoMeta</div>

        <div class="qre-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>

        <h1 style="font-size: 21px; font-weight: 700; color: #17232B; margin: 0;">Código QR expirado</h1>

        <p style="font-size: 13.5px; color: #64748B; line-height: 1.55; margin: 0;">
            {{ $motivo ?? 'Este acceso temporal ha vencido o no es válido. Solicita renovar el QR desde el escritorio para volver a escanear.' }}
        </p>

        <a href="{{ route('login') }}" class="qre-btn">Iniciar sesión manualmente</a>
    </div>
</body>
</html>
