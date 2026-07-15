<?php
/**
 * index.php - Pantalla de Login
 */
header('Content-Type: text/html; charset=UTF-8');
session_start();

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: agenda.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    if ($usuario === 'admin' && $clave === 'admin123') {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $_SESSION['usuario']   = $usuario;
        header('Location: agenda.php');
        exit;
    } else {
        $error = 'Usuario o contrasena incorrectos. Intentalo de nuevo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Escolar &mdash; Acceso</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* ── Variables ─────────────────────────────────────── */
        :root {
            --c-navy:   #0f2744;
            --c-blue:   #1e5fa8;
            --c-sky:    #3b82f6;
            --c-accent: #f59e0b;
            --c-light:  #f0f6ff;
        }

        /* ── Layout ────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        /* ── Panel izquierdo ───────────────────────────────── */
        .panel-left {
            background: var(--c-navy);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem 2.5rem;
            position: relative;
            overflow: hidden;
        }
        .panel-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 30%, rgba(59,130,246,.25) 0%, transparent 55%),
                radial-gradient(circle at 80% 75%, rgba(245,158,11,.12) 0%, transparent 50%);
        }
        .panel-left .inner { position: relative; z-index: 1; text-align: center; max-width: 380px; }

        .school-icon {
            width: 90px; height: 90px;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            border-radius: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            margin-bottom: 1.75rem;
            box-shadow: 0 12px 40px rgba(59,130,246,.35);
        }
        .panel-left h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
            letter-spacing: -.02em;
            line-height: 1.2;
            margin-bottom: .6rem;
        }
        .panel-left p {
            color: rgba(255,255,255,.55);
            font-size: .95rem;
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .features { list-style: none; text-align: left; }
        .features li {
            display: flex;
            align-items: center;
            gap: .65rem;
            color: rgba(255,255,255,.7);
            font-size: .88rem;
            padding: .45rem 0;
        }
        .features li i {
            width: 28px; height: 28px;
            background: rgba(255,255,255,.08);
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--c-accent);
            font-size: .85rem;
            flex-shrink: 0;
        }

        .panel-left .tagline {
            margin-top: 2.5rem;
            font-size: .75rem;
            color: rgba(255,255,255,.3);
        }

        /* ── Panel derecho (formulario) ────────────────────── */
        .panel-right {
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
        }
        .form-box { width: 100%; max-width: 380px; }

        .form-box .welcome {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--c-navy);
            letter-spacing: -.02em;
            margin-bottom: .3rem;
        }
        .form-box .subtitle {
            color: #6b7280;
            font-size: .9rem;
            margin-bottom: 2rem;
        }

        .form-label { font-size: .82rem; font-weight: 700; color: #374151; letter-spacing: .04em; text-transform: uppercase; margin-bottom: .4rem; }

        .input-wrap { position: relative; }
        .input-wrap .icon {
            position: absolute;
            left: .9rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1rem;
            pointer-events: none;
        }
        .input-wrap input {
            width: 100%;
            padding: .7rem .9rem .7rem 2.5rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: .95rem;
            color: #111;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
        .input-wrap input:focus {
            border-color: var(--c-sky);
            box-shadow: 0 0 0 3px rgba(59,130,246,.12);
        }
        .input-wrap input::placeholder { color: #c0c9d3; }

        .mb-form { margin-bottom: 1.1rem; }

        .toggle-pwd {
            position: absolute;
            right: .9rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            font-size: 1rem;
            padding: 0;
            line-height: 1;
        }
        .toggle-pwd:hover { color: var(--c-sky); }

        .btn-ingresar {
            width: 100%;
            padding: .75rem;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: .5rem;
            letter-spacing: .02em;
            transition: opacity .2s, transform .15s;
        }
        .btn-ingresar:hover  { opacity: .92; transform: translateY(-1px); }
        .btn-ingresar:active { transform: translateY(0); }

        .alert-custom {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            border-radius: 10px;
            color: #b91c1c;
            font-size: .88rem;
            padding: .7rem 1rem;
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-bottom: 1.2rem;
        }

        .hint-box {
            margin-top: 1.5rem;
            background: var(--c-light);
            border-radius: 10px;
            padding: .8rem 1rem;
            font-size: .8rem;
            color: var(--c-blue);
        }
        .hint-box strong { display: block; margin-bottom: .2rem; color: var(--c-navy); }

        .footer-note {
            margin-top: 2rem;
            text-align: center;
            font-size: .75rem;
            color: #d1d5db;
        }

        /* ── Responsive ────────────────────────────────────── */
        @media (max-width: 768px) {
            body { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right { padding: 2rem 1.5rem; }
        }
    </style>
</head>
<body>

<!-- ── Panel izquierdo ──────────────────────────────────────────────────── -->
<div class="panel-left">
    <div class="inner">
        <div class="school-icon">&#127979;</div>
        <h1>Agenda Escolar</h1>
        <p>Gestion centralizada de eventos, examenes y actividades del colegio.</p>

        <ul class="features">
            <li><i class="bi bi-calendar-check"></i> Control de eventos por fecha y curso</li>
            <li><i class="bi bi-funnel"></i> Filtros rapidos por grado y fecha</li>
            <li><i class="bi bi-shield-lock"></i> Acceso protegido por sesion</li>
            <li><i class="bi bi-graph-up"></i> Panel de estadisticas en tiempo real</li>
        </ul>

        <p class="tagline">&copy; <?= date('Y') ?> &mdash; Sistema de Agenda Escolar v2.0</p>
    </div>
</div>

<!-- ── Panel derecho (login) ───────────────────────────────────────────── -->
<div class="panel-right">
    <div class="form-box">
        <p class="welcome">Bienvenido</p>
        <p class="subtitle">Ingresa tus credenciales para continuar</p>

        <?php if ($error !== ''): ?>
            <div class="alert-custom">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php" autocomplete="off" novalidate>

            <div class="mb-form">
                <label class="form-label">Usuario</label>
                <div class="input-wrap">
                    <i class="bi bi-person icon"></i>
                    <input
                        type="text"
                        name="usuario"
                        placeholder="Ingresa tu usuario"
                        value="<?= htmlspecialchars($_POST['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        autofocus
                        required>
                </div>
            </div>

            <div class="mb-form">
                <label class="form-label">Contrasena</label>
                <div class="input-wrap">
                    <i class="bi bi-lock icon"></i>
                    <input type="password" id="pwd" name="clave" placeholder="Ingresa tu contrasena" required>
                    <button type="button" class="toggle-pwd" onclick="togglePwd()" id="toggleBtn">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-ingresar">
                <i class="bi bi-box-arrow-in-right"></i>&nbsp; Ingresar al sistema
            </button>
        </form>

        <div class="hint-box">
            <strong><i class="bi bi-info-circle"></i> Credenciales de acceso</strong>
            Usuario: <code>admin</code> &nbsp;&bull;&nbsp; Contrasena: <code>admin123</code>
        </div>

        <p class="footer-note">Acceso restringido solo a personal autorizado</p>
    </div>
</div>

<script>
function togglePwd() {
    var input = document.getElementById('pwd');
    var icon  = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
