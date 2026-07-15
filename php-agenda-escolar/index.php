<?php
/**
 * index.php — Pantalla de Login
 */
session_start();

// Si ya tiene sesión activa, redirigir a la agenda
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: agenda.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    // Credenciales fijas (cámbialas en producción)
    if ($usuario === 'admin' && $clave === 'admin123') {
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $_SESSION['usuario']   = $usuario;
        header('Location: agenda.php');
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Escolar — Iniciar Sesión</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        body {
            background: linear-gradient(135deg, #1a3a5c 0%, #2e7d9e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-login {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 1rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.35);
        }
        .card-header-custom {
            background: #1a3a5c;
            color: #fff;
            border-radius: 1rem 1rem 0 0 !important;
            padding: 1.5rem 2rem 1rem;
            text-align: center;
        }
        .card-header-custom .icon {
            font-size: 2.8rem;
        }
        .card-body {
            padding: 2rem;
        }
        .btn-login {
            background: #1a3a5c;
            color: #fff;
            border: none;
            font-weight: 600;
            letter-spacing: .03em;
        }
        .btn-login:hover {
            background: #2e7d9e;
            color: #fff;
        }
        .form-control:focus {
            border-color: #2e7d9e;
            box-shadow: 0 0 0 .2rem rgba(46,125,158,.25);
        }
    </style>
</head>
<body>
    <div class="card card-login">
        <div class="card-header-custom">
            <div class="icon">🏫</div>
            <h4 class="mt-2 mb-0 fw-bold">Agenda Escolar</h4>
            <small class="text-white-50">Sistema de Gestión de Eventos</small>
        </div>
        <div class="card-body">
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="index.php" novalidate>
                <div class="mb-3">
                    <label for="usuario" class="form-label fw-semibold">Usuario</label>
                    <input
                        type="text"
                        class="form-control"
                        id="usuario"
                        name="usuario"
                        placeholder="Ingresa tu usuario"
                        value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
                        required
                        autofocus
                    >
                </div>
                <div class="mb-4">
                    <label for="clave" class="form-label fw-semibold">Contraseña</label>
                    <input
                        type="password"
                        class="form-control"
                        id="clave"
                        name="clave"
                        placeholder="Ingresa tu contraseña"
                        required
                    >
                </div>
                <button type="submit" class="btn btn-login w-100 py-2">
                    Iniciar Sesión
                </button>
            </form>
        </div>
        <div class="card-footer text-center text-muted small py-3 bg-white rounded-bottom">
            &copy; <?= date('Y') ?> Agenda Escolar — v1.0
        </div>
    </div>
</body>
</html>
