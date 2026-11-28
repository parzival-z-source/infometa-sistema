<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Iniciar Sesión — InfoMeta</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .im-login-layout {
            min-height: 100vh;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #FFFFFF;
        }

        /* Panel Izquierdo (50% Hero Tienda InfoMeta) */
        .im-login-hero {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 44px 48px 36px 48px;
            background-color: #0F172A;
            color: #FFFFFF;
        }

        .im-login-hero-img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            z-index: 0;
        }

        .im-login-hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(15, 23, 42, 0.55) 0%,
                rgba(15, 23, 42, 0.20) 45%,
                rgba(15, 23, 42, 0.88) 100%
            );
            z-index: 1;
        }

        .im-login-hero-top,
        .im-login-hero-bottom {
            position: relative;
            z-index: 2;
        }

        .im-login-hero-kicker {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: rgba(255, 255, 255, 0.8);
        }

        .im-login-hero-title {
            font-size: 38px;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: #FFFFFF;
            margin-bottom: 26px;
        }

        .im-login-hero-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.75);
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.14);
        }

        /* Panel Derecho (50% Formulario centrado) */
        .im-login-panel {
            background-color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .im-login-form-wrap {
            width: 100%;
            max-width: 416px;
            padding: 32px 24px;
        }

        .im-brand-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 34px;
        }

        .im-brand-box {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            background-color: #173B65;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: #FFFFFF;
            font-size: 22px;
            font-weight: 700;
        }

        .im-brand-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .im-brand-title {
            color: #173B65;
            font-size: 34px;
            font-weight: 700;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            letter-spacing: -0.02em;
            line-height: 1;
        }

        .im-welcome-block {
            margin-bottom: 26px;
        }

        .im-welcome-heading {
            color: #15243B;
            font-size: 30px;
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: -0.015em;
            margin-bottom: 6px;
        }

        .im-welcome-sub {
            color: #77808E;
            font-size: 15px;
            font-weight: 400;
            line-height: 1.45;
        }

        .im-alert-stack {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .im-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .im-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .im-label {
            color: #15243B;
            font-size: 14px;
            font-weight: 500;
            line-height: 1.3;
        }

        .im-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .im-input {
            width: 100%;
            height: 54px;
            border: 1px solid #DCE1E8;
            border-radius: 6px;
            padding: 0 16px;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 15px;
            color: #15243B;
            background-color: #FFFFFF;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .im-input::placeholder {
            color: #9AA3AF;
        }

        .im-input:focus {
            border-color: #173B65;
            box-shadow: 0 0 0 3px rgba(23, 59, 101, 0.12);
        }

        .im-input-password {
            padding-right: 48px;
        }

        .im-toggle-pwd {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            border-radius: 6px;
            color: #77808E;
            cursor: pointer;
            padding: 0;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .im-toggle-pwd:hover {
            color: #173B65;
            background-color: #F4F6F9;
        }

        .im-help-row {
            text-align: right;
            font-size: 13px;
            color: #6388B3;
            line-height: 1.35;
            margin-top: -4px;
        }

        .im-submit-btn {
            width: 100%;
            height: 56px;
            background-color: #173B65;
            color: #FFFFFF;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 15px;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.15s ease;
            margin-top: 4px;
        }

        .im-submit-btn:hover {
            background-color: #102B4A;
        }

        .im-security-note {
            margin-top: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #77808E;
            font-size: 12px;
            line-height: 1.4;
        }

        @media (max-width: 899px) {
            .im-login-layout {
                grid-template-columns: 1fr;
            }

            .im-login-hero {
                display: none;
            }

            .im-login-panel {
                padding: 24px 16px;
            }
        }
    </style>
</head>
<body>
<div class="im-login-layout">
    <!-- Panel Izquierdo (50% Foto Tienda InfoMeta) -->
    <aside class="im-login-hero" aria-label="Información institucional InfoMeta">
        <img
            src="{{ asset('images/tienda-infometa.jpg') }}"
            alt="Tienda InfoMeta Alto San Pedro"
            class="im-login-hero-img"
        />
        <div class="im-login-hero-overlay"></div>

        <div class="im-login-hero-top">
            <span class="im-login-hero-kicker">SISTEMA INFOMETA · ALTO SAN PEDRO</span>
        </div>

        <div class="im-login-hero-bottom">
            <h1 class="im-login-hero-title">
                Gestión de Ventas,<br>Inventario y Ensamblaje
            </h1>
            <div class="im-login-hero-footer">
                <span>Tecnología que conecta tu operación.</span>
                <span>© 2026 InfoMeta</span>
            </div>
        </div>
    </aside>

    <!-- Panel Derecho (50% Formulario de Acceso) -->
    <main class="im-login-panel">
        <div class="im-login-form-wrap">
            <div class="im-brand-header">
                <div class="im-brand-box">
                    @if (file_exists(public_path('images/logo-infometa.png')))
                        <img src="{{ asset('images/logo-infometa.png') }}" alt="Logo InfoMeta" />
                    @else
                        <span>IM</span>
                    @endif
                </div>
                <span class="im-brand-title">InfoMeta</span>
            </div>

            <div class="im-welcome-block">
                <h2 class="im-welcome-heading">Bienvenido</h2>
                <p class="im-welcome-sub">Ingresa tus credenciales para continuar</p>
            </div>

            @if (session('status') || session('error') || $errors->any())
                <div class="im-alert-stack">
                    @if (session('status'))
                        <div class="banner-success">{{ session('status') }}</div>
                    @endif

                    @if (session('error'))
                        <div class="banner-danger">{{ session('error') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="banner-danger">
                            {{ $errors->first() }}
                        </div>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="im-form">
                @csrf

                <div class="im-field">
                    <label for="correo" class="im-label">Correo electrónico corporativo</label>
                    <input
                        id="correo"
                        type="email"
                        name="correo"
                        value="{{ old('correo') }}"
                        class="im-input"
                        placeholder="usuario@infometa.bo"
                        required
                        autofocus
                        autocomplete="email"
                    />
                </div>

                <div class="im-field">
                    <label for="password" class="im-label">Contraseña</label>
                    <div class="im-input-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="im-input im-input-password"
                            placeholder="Ingresa tu contraseña"
                            required
                            autocomplete="current-password"
                        />
                        <button
                            type="button"
                            id="btnTogglePassword"
                            class="im-toggle-pwd"
                            onclick="alternarVisibilidadPassword()"
                            aria-label="Mostrar u ocultar contraseña"
                            title="Mostrar u ocultar contraseña"
                        >
                            <!-- Ícono ojo (mostrar) -->
                            <svg id="iconEyeOpen" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <!-- Ícono ojo tachado (ocultar) -->
                            <svg id="iconEyeClosed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="im-help-row">
                    ¿Problemas de acceso? Contacta al Administrador
                </div>

                <button type="submit" class="im-submit-btn">
                    Iniciar Sesión
                </button>
            </form>

            <div class="im-security-note">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#77808E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="M9 12l2 2 4-4"></path>
                </svg>
                <span>Acceso exclusivo para personal autorizado</span>
            </div>
        </div>
    </main>
</div>

<script>
    function alternarVisibilidadPassword() {
        const input = document.getElementById('password');
        const eyeOpen = document.getElementById('iconEyeOpen');
        const eyeClosed = document.getElementById('iconEyeClosed');
        if (!input) return;

        const mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        if (eyeOpen && eyeClosed) {
            eyeOpen.style.display = mostrar ? 'none' : 'block';
            eyeClosed.style.display = mostrar ? 'block' : 'none';
        }
    }
</script>
</body>
</html>
