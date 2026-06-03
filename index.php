<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FactuPro — Iniciar Sesión</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --ink:     #0f1117;
            --ink2:    #1e2230;
            --gold:    #c9a84c;
            --gold2:   #e8c96e;
            --cream:   #f5f0e8;
            --muted:   #8a8fa8;
            --line:    #2e3244;
            --error:   #e05c5c;
        }

        html, body { height: 100%; }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--ink);
            color: var(--cream);
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
        }

        /* ===== LEFT PANEL ===== */
        .left-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem;
            background: var(--ink2);
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 60% 50% at 20% 80%, rgba(201,168,76,.12) 0%, transparent 70%),
                radial-gradient(ellipse 40% 40% at 80% 20%, rgba(201,168,76,.06) 0%, transparent 60%);
            pointer-events: none;
        }

        /* Grid lines decoration */
        .grid-deco {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(201,168,76,.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(201,168,76,.04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }

        .brand {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: .75rem;
        }
        .brand-icon {
            width: 40px;
            height: 40px;
            background: var(--gold);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .brand-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: -.01em;
            color: var(--cream);
        }
        .brand-name span { color: var(--gold); }

        .left-hero {
            position: relative;
            z-index: 1;
        }
        .left-hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.2rem, 4vw, 3.2rem);
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: -.02em;
            color: var(--cream);
            margin-bottom: 1.2rem;
        }
        .left-hero h1 em {
            font-style: normal;
            color: var(--gold);
            display: block;
        }
        .left-hero p {
            font-size: .95rem;
            font-weight: 300;
            color: var(--muted);
            line-height: 1.7;
            max-width: 320px;
        }

        .features {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            gap: .75rem;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: .75rem;
            font-size: .85rem;
            color: var(--muted);
        }
        .feature-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--gold);
            flex-shrink: 0;
        }

        /* ===== RIGHT PANEL ===== */
        .right-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: var(--ink);
            position: relative;
        }
        .right-panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
            opacity: .3;
        }

        .login-box {
            width: 100%;
            max-width: 380px;
            animation: slideIn .5s ease both;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .login-heading {
            margin-bottom: 2.5rem;
        }
        .login-heading .eyebrow {
            font-size: .7rem;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: .5rem;
        }
        .login-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -.02em;
            color: var(--cream);
        }
        .login-heading p {
            margin-top: .4rem;
            font-size: .85rem;
            color: var(--muted);
        }

        /* Error alert */
        .alert-error {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .8rem 1rem;
            background: rgba(224,92,92,.1);
            border: 1px solid rgba(224,92,92,.3);
            border-radius: 10px;
            color: var(--error);
            font-size: .85rem;
            margin-bottom: 1.5rem;
            animation: shake .4s ease;
        }
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%,60%  { transform: translateX(-6px); }
            40%,80%  { transform: translateX(6px); }
        }

        /* Form */
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            font-size: .75rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: .5rem;
        }
        .input-wrap {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: .9rem;
            pointer-events: none;
            transition: color .2s;
        }
        .form-input {
            width: 100%;
            padding: .85rem 1rem .85rem 2.6rem;
            background: var(--ink2);
            border: 1px solid var(--line);
            border-radius: 12px;
            color: var(--cream);
            font-family: 'Outfit', sans-serif;
            font-size: .95rem;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-input::placeholder { color: #3e4460; }
        .form-input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201,168,76,.12);
        }
        .form-input:focus + .input-icon,
        .input-wrap:focus-within .input-icon { color: var(--gold); }

        /* Password toggle */
        .toggle-pass {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: .9rem;
            padding: 0;
            transition: color .2s;
        }
        .toggle-pass:hover { color: var(--gold); }

        .btn-submit {
            width: 100%;
            padding: .9rem;
            margin-top: .5rem;
            background: var(--gold);
            color: var(--ink);
            border: none;
            border-radius: 12px;
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: .03em;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: background .2s, transform .1s, box-shadow .2s;
        }
        .btn-submit::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,.15) 0%, transparent 60%);
            pointer-events: none;
        }
        .btn-submit:hover {
            background: var(--gold2);
            box-shadow: 0 8px 28px rgba(201,168,76,.35);
            transform: translateY(-1px);
        }
        .btn-submit:active { transform: translateY(0); }

        /* Demo credentials hint */
        .demo-hint {
            margin-top: 1.75rem;
            padding: 1rem;
            background: var(--ink2);
            border: 1px solid var(--line);
            border-radius: 12px;
        }
        .demo-hint .hint-label {
            font-size: .68rem;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--gold);
            margin-bottom: .5rem;
        }
        .demo-row {
            display: flex;
            justify-content: space-between;
            font-size: .82rem;
            color: var(--muted);
            padding: .2rem 0;
        }
        .demo-row strong { color: var(--cream); font-weight: 500; }
        .copy-btn {
            font-size: .72rem;
            color: var(--gold);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            transition: opacity .15s;
        }
        .copy-btn:hover { opacity: .7; }

        /* Responsive */
        @media (max-width: 768px) {
            body { grid-template-columns: 1fr; }
            .left-panel { display: none; }
            .right-panel { padding: 2rem 1.5rem; }
        }
    </style>
</head>
<body>

<!-- LEFT PANEL -->
<div class="left-panel">
    <div class="grid-deco"></div>

    <div class="brand">
        <div class="brand-icon">💼</div>
        <div class="brand-name">Factu<span>Pro</span></div>
    </div>

    <div class="left-hero">
        <h1>Facturación<em>inteligente.</em></h1>
        <p>Gestiona tus ventas, clientes y productos desde un solo lugar. Rápido, seguro y siempre disponible.</p>
    </div>

    <div class="features">
        <div class="feature-item"><div class="feature-dot"></div> Facturas en segundos</div>
        <div class="feature-item"><div class="feature-dot"></div> Control de inventario en tiempo real</div>
        <div class="feature-item"><div class="feature-dot"></div> Reportes y estadísticas detalladas</div>
        <div class="feature-item"><div class="feature-dot"></div> Gestión de clientes centralizada</div>
    </div>
</div>

<!-- RIGHT PANEL -->
<div class="right-panel">
    <div class="login-box">
        <div class="login-heading">
            <div class="eyebrow">Bienvenido de vuelta</div>
            <h2>Iniciar sesión</h2>
            <p>Ingresa tus credenciales para continuar</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
        <div class="alert-error">
            <span>⚠️</span>
            Usuario o contraseña incorrectos. Intenta de nuevo.
        </div>
        <?php endif; ?>

        <form action="login.php" method="POST" id="loginForm">
            <div class="form-group">
                <label for="usuario">Usuario</label>
                <div class="input-wrap">
                    <input type="text" id="usuario" name="usuario" class="form-input"
                           placeholder="Tu nombre de usuario" required autocomplete="username">
                    <span class="input-icon">👤</span>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password" class="form-input"
                           placeholder="••••••••" required autocomplete="current-password">
                    <span class="input-icon">🔒</span>
                    <button type="button" class="toggle-pass" onclick="togglePass()" id="toggleBtn" title="Mostrar contraseña">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                Ingresar al sistema →
            </button>
        </form>

        <div class="demo-hint">
            <div class="hint-label">Credenciales de prueba</div>
            <div class="demo-row">
                <span>Usuario</span>
                <strong id="demoUser">juan</strong>
                <button class="copy-btn" onclick="copyField('usuario', 'juan')">copiar</button>
            </div>
            <div class="demo-row">
                <span>Contraseña</span>
                <strong id="demoPass">123456</strong>
                <button class="copy-btn" onclick="copyField('password', '123456')">copiar</button>
            </div>
        </div>
    </div>
</div>

<script>
function togglePass() {
    const input = document.getElementById('password');
    const btn   = document.getElementById('toggleBtn');
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

function copyField(fieldId, value) {
    document.getElementById(fieldId).value = value;
    navigator.clipboard?.writeText(value);
}
</script>
</body>
</html>