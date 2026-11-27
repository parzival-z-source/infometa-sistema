<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Iniciar Sesión — InfoMeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Jockey+One&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login-shell">
    <div class="login-card">
        <div style="text-align: center; display: flex; flex-direction: column; gap: 8px;">
            <div class="login-brand">
                <div class="login-brand-icon">IM</div>
                <span class="login-brand-name">InfoMeta</span>
            </div>
            <p class="page-subtitle">
                Sistema Web Transaccional · Alto San Pedro, Santa Cruz
            </p>
        </div>

        @if (session('status'))
            <div class="banner-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="banner-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" style="display: flex; flex-direction: column; gap: 16px;">
            @csrf

            <div class="form-group">
                <label for="correo" class="form-label">Correo institucional</label>
                <input
                    id="correo"
                    type="email"
                    name="correo"
                    value="{{ old('correo') }}"
                    class="input-control"
                    placeholder="usuario@infometa.bo"
                    required
                    autofocus
                />
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Contraseña</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="input-control"
                    placeholder="••••••••"
                    required
                />
            </div>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--text-secondary); cursor: pointer;">
                <input type="checkbox" name="remember" value="1" />
                <span>Mantener sesión iniciada</span>
            </label>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Ingresar al Sistema
            </button>
        </form>

        <div class="banner-info" style="font-size: 11.5px;">
            <strong>Control de acceso estricto (RN-06):</strong> Cada cuenta opera bajo un único rol institucional sin privilegios cruzados.
        </div>
    </div>
</div>
</body>
</html>
