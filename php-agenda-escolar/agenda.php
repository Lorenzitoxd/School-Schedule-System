<?php
/**
 * agenda.php - Vista principal protegida por sesion
 */
header('Content-Type: text/html; charset=UTF-8');
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/db.php';
$pdo = getDB();

// ─── Acciones POST ────────────────────────────────────────────────────────────
$flash = ['msg' => '', 'tipo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agregar') {
        $titulo      = trim($_POST['titulo']      ?? '');
        $fecha       = trim($_POST['fecha']       ?? '');
        $hora        = trim($_POST['hora']        ?? '08:00');
        $curso       = trim($_POST['curso']       ?? '');
        $tipo        = trim($_POST['tipo']        ?? 'general');
        $descripcion = trim($_POST['descripcion'] ?? '');

        $tiposValidos = ['examen', 'reunion', 'actividad', 'feriado', 'general'];
        if (!in_array($tipo, $tiposValidos, true)) $tipo = 'general';

        if ($titulo === '' || $fecha === '') {
            $flash = ['msg' => 'El titulo y la fecha son obligatorios.', 'tipo' => 'danger'];
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO eventos (titulo, fecha, hora, curso, tipo, descripcion)
                VALUES (:titulo, :fecha, :hora, :curso, :tipo, :descripcion)
            ");
            $stmt->execute([
                ':titulo'      => $titulo,
                ':fecha'       => $fecha,
                ':hora'        => $hora,
                ':curso'       => $curso,
                ':tipo'        => $tipo,
                ':descripcion' => $descripcion,
            ]);
            $flash = ['msg' => 'Evento registrado correctamente.', 'tipo' => 'success'];
        }
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM eventos WHERE id = :id")->execute([':id' => $id]);
            $flash = ['msg' => 'Evento eliminado.', 'tipo' => 'warning'];
        }
    }
}

// ─── Filtros ──────────────────────────────────────────────────────────────────
$filtroCurso = trim($_GET['curso'] ?? '');
$filtroFecha = trim($_GET['fecha'] ?? '');
$filtroTipo  = trim($_GET['tipo']  ?? '');

$where  = [];
$params = [];

if ($filtroCurso !== '') { $where[] = "curso LIKE :curso"; $params[':curso'] = '%' . $filtroCurso . '%'; }
if ($filtroFecha !== '') { $where[] = "fecha = :fecha";    $params[':fecha'] = $filtroFecha; }
if ($filtroTipo  !== '') { $where[] = "tipo  = :tipo";     $params[':tipo']  = $filtroTipo; }

$sql = "SELECT * FROM eventos" . ($where ? " WHERE " . implode(' AND ', $where) : '') . " ORDER BY fecha ASC, hora ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eventos = $stmt->fetchAll();

// Datos auxiliares
$cursos = $pdo->query("SELECT DISTINCT curso FROM eventos WHERE curso != '' ORDER BY curso ASC")->fetchAll(PDO::FETCH_COLUMN);

$hoy = date('Y-m-d');
$totalEventos  = (int) $pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn();
$eventosHoy    = (int) $pdo->query("SELECT COUNT(*) FROM eventos WHERE fecha = date('now','localtime')")->fetchColumn();
$proximos7     = (int) $pdo->query("SELECT COUNT(*) FROM eventos WHERE fecha BETWEEN date('now','localtime') AND date('now','localtime','+7 days')")->fetchColumn();
$proximoEvento = $pdo->query("SELECT titulo, fecha FROM eventos WHERE fecha >= date('now','localtime') ORDER BY fecha ASC LIMIT 1")->fetch();

$tipos = [
    'examen'    => ['label' => 'Examen',    'color' => '#ef4444', 'bg' => '#fef2f2', 'icon' => 'bi-pencil-square'],
    'reunion'   => ['label' => 'Reunion',   'color' => '#8b5cf6', 'bg' => '#f5f3ff', 'icon' => 'bi-people-fill'],
    'actividad' => ['label' => 'Actividad', 'color' => '#0ea5e9', 'bg' => '#f0f9ff', 'icon' => 'bi-star-fill'],
    'feriado'   => ['label' => 'Feriado',   'color' => '#f59e0b', 'bg' => '#fffbeb', 'icon' => 'bi-calendar-x'],
    'general'   => ['label' => 'General',   'color' => '#6b7280', 'bg' => '#f9fafb', 'icon' => 'bi-calendar-event'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Escolar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --c-navy:   #0f2744;
            --c-blue:   #1e5fa8;
            --c-sky:    #3b82f6;
            --c-accent: #f59e0b;
            --c-bg:     #f3f6fb;
            --sidebar:  260px;
        }

        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--c-bg); margin: 0; min-height: 100vh; }

        /* ── Sidebar ─────────────────────────────────────────── */
        .sidebar {
            position: fixed;
            top: 0; left: 0; bottom: 0;
            width: var(--sidebar);
            background: var(--c-navy);
            display: flex;
            flex-direction: column;
            z-index: 100;
            overflow-y: auto;
        }
        .sidebar-brand {
            padding: 1.5rem 1.4rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-brand .icon-wrap {
            width: 44px; height: 44px;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: .6rem;
        }
        .sidebar-brand h2 { color: #fff; font-size: 1rem; font-weight: 700; margin: 0; letter-spacing: -.01em; }
        .sidebar-brand small { color: rgba(255,255,255,.4); font-size: .72rem; }

        .sidebar-section {
            padding: .8rem 1rem .2rem;
            font-size: .67rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: rgba(255,255,255,.3);
        }

        .nav-item-custom {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .6rem 1.2rem;
            color: rgba(255,255,255,.6);
            font-size: .875rem;
            cursor: pointer;
            border-radius: 8px;
            margin: .1rem .7rem;
            transition: background .15s, color .15s;
            text-decoration: none;
        }
        .nav-item-custom:hover,
        .nav-item-custom.active { background: rgba(255,255,255,.08); color: #fff; }
        .nav-item-custom i { font-size: 1rem; width: 20px; text-align: center; }

        .sidebar-footer {
            margin-top: auto;
            padding: 1rem 1.2rem 1.5rem;
            border-top: 1px solid rgba(255,255,255,.08);
        }
        .user-box {
            display: flex;
            align-items: center;
            gap: .7rem;
            margin-bottom: .8rem;
        }
        .user-avatar {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .9rem; color: #fff; font-weight: 700; flex-shrink: 0;
        }
        .user-name  { color: #fff; font-size: .85rem; font-weight: 600; line-height: 1.2; }
        .user-role  { color: rgba(255,255,255,.4); font-size: .72rem; }
        .btn-logout {
            display: flex; align-items: center; gap: .5rem;
            width: 100%; padding: .5rem .9rem;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 8px;
            color: rgba(255,255,255,.6);
            font-size: .82rem;
            text-decoration: none;
            transition: background .15s, color .15s;
        }
        .btn-logout:hover { background: rgba(239,68,68,.15); color: #f87171; }

        /* ── Main ────────────────────────────────────────────── */
        .main { margin-left: var(--sidebar); min-height: 100vh; }

        /* ── Topbar ──────────────────────────────────────────── */
        .topbar {
            background: #fff;
            border-bottom: 1px solid #e8edf5;
            padding: .85rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 90;
        }
        .topbar-title { font-size: 1.15rem; font-weight: 700; color: var(--c-navy); }
        .topbar-sub   { font-size: .8rem; color: #9ca3af; margin-top: .05rem; }
        .topbar-date  { font-size: .8rem; color: #6b7280; background: #f3f6fb; padding: .35rem .75rem; border-radius: 20px; }

        /* ── Cards de estadistica ────────────────────────────── */
        .content { padding: 1.5rem 1.75rem; }

        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 1.1rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .stat-icon {
            width: 46px; height: 46px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .stat-num  { font-size: 1.6rem; font-weight: 800; color: var(--c-navy); line-height: 1; }
        .stat-lbl  { font-size: .75rem; color: #9ca3af; margin-top: .2rem; }
        .stat-card.prox .stat-extra {
            font-size: .7rem; color: #9ca3af; margin-top: .2rem;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        /* ── Filtro bar ───────────────────────────────────────── */
        .filter-bar {
            background: #fff;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: flex-end;
            gap: .75rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .filter-bar .fg { display: flex; flex-direction: column; gap: .25rem; }
        .filter-bar label { font-size: .73rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; }
        .filter-bar select,
        .filter-bar input[type=date] {
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            padding: .4rem .75rem;
            font-size: .85rem;
            color: #374151;
            outline: none;
            min-width: 150px;
        }
        .filter-bar select:focus,
        .filter-bar input:focus { border-color: var(--c-sky); box-shadow: 0 0 0 3px rgba(59,130,246,.1); }
        .btn-filter {
            padding: .45rem 1rem;
            border-radius: 8px;
            font-size: .85rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            display: inline-flex; align-items: center; gap: .35rem;
        }
        .btn-filter.primary { background: var(--c-blue); color: #fff; }
        .btn-filter.primary:hover { background: var(--c-sky); }
        .btn-filter.ghost  { background: #f3f4f6; color: #374151; }
        .btn-filter.ghost:hover { background: #e5e7eb; }
        .btn-new {
            margin-left: auto;
            padding: .5rem 1.1rem;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex; align-items: center; gap: .4rem;
            transition: opacity .15s, transform .1s;
        }
        .btn-new:hover { opacity: .88; transform: translateY(-1px); }

        /* ── Tabla ────────────────────────────────────────────── */
        .table-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            overflow: hidden;
        }
        .table-head-row {
            padding: .9rem 1.25rem;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .table-head-row h3 { font-size: .92rem; font-weight: 700; color: var(--c-navy); margin: 0; }
        .table-count { font-size: .78rem; color: #9ca3af; background: #f3f6fb; padding: .2rem .65rem; border-radius: 20px; }

        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #f8fafc;
            color: #6b7280;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            padding: .65rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            white-space: nowrap;
        }
        tbody td {
            padding: .75rem 1rem;
            border-bottom: 1px solid #f8f8f8;
            font-size: .875rem;
            color: #374151;
            vertical-align: middle;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafcff; }

        /* Badges de tipo */
        .badge-tipo {
            display: inline-flex; align-items: center; gap: .3rem;
            padding: .28em .75em;
            border-radius: 20px;
            font-size: .72rem;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Fecha */
        .fecha-pasada { color: #c4c9d4; }
        .fecha-hoy    { color: #16a34a; font-weight: 700; }
        .fecha-proxima{ color: #374151; }
        .badge-hoy    {
            background: #dcfce7; color: #15803d;
            font-size: .65rem; font-weight: 700;
            padding: .15em .5em; border-radius: 4px;
            margin-left: .3rem;
        }

        /* Titulo */
        .ev-titulo { font-weight: 600; color: var(--c-navy); }

        /* Btn eliminar */
        .btn-del {
            background: none; border: 1.5px solid #fee2e2;
            border-radius: 7px; color: #ef4444;
            padding: .3rem .5rem; cursor: pointer; font-size: .9rem;
            transition: background .15s;
        }
        .btn-del:hover { background: #fef2f2; }

        /* Empty state */
        .empty-state { text-align: center; padding: 3.5rem 1rem; }
        .empty-state .empty-icon { font-size: 3rem; color: #d1d5db; margin-bottom: 1rem; }
        .empty-state p { color: #9ca3af; font-size: .9rem; margin: 0; }

        /* ── Flash ───────────────────────────────────────────── */
        .flash {
            display: flex; align-items: center; gap: .6rem;
            padding: .7rem 1rem; border-radius: 10px; font-size: .875rem;
            margin-bottom: 1.1rem;
        }
        .flash.success { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .flash.danger  { background: #fef2f2; color: #b91c1c; border: 1px solid #fca5a5; }
        .flash.warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }

        /* ── Modal ───────────────────────────────────────────── */
        .modal-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,.45);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: #fff;
            border-radius: 16px;
            width: 100%; max-width: 480px;
            box-shadow: 0 24px 64px rgba(0,0,0,.2);
            overflow: hidden;
            animation: slideUp .2s ease;
        }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: none; opacity: 1; } }

        .modal-header-custom {
            background: linear-gradient(135deg, var(--c-navy), var(--c-blue));
            color: #fff;
            padding: 1.2rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between;
        }
        .modal-header-custom h5 { font-size: .95rem; font-weight: 700; margin: 0; }
        .modal-close {
            background: rgba(255,255,255,.12); border: none;
            width: 30px; height: 30px; border-radius: 8px;
            color: #fff; cursor: pointer; font-size: 1rem;
            display: flex; align-items: center; justify-content: center;
            transition: background .15s;
        }
        .modal-close:hover { background: rgba(255,255,255,.22); }
        .modal-body-custom { padding: 1.4rem 1.5rem; }
        .modal-footer-custom {
            padding: .9rem 1.5rem;
            border-top: 1px solid #f0f0f0;
            display: flex; justify-content: flex-end; gap: .6rem;
        }

        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #374151; margin-bottom: .35rem; }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            border: 1.5px solid #e5e7eb;
            border-radius: 9px;
            padding: .55rem .85rem;
            font-size: .9rem;
            color: #111;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--c-sky);
            box-shadow: 0 0 0 3px rgba(59,130,246,.12);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
        .btn-cancel {
            padding: .5rem 1.1rem; border-radius: 8px; font-size: .875rem; font-weight: 600;
            border: 1.5px solid #e5e7eb; background: #fff; color: #374151; cursor: pointer;
        }
        .btn-cancel:hover { background: #f3f4f6; }
        .btn-save {
            padding: .5rem 1.3rem; border-radius: 8px; font-size: .875rem; font-weight: 700;
            background: linear-gradient(135deg, var(--c-blue), var(--c-sky));
            color: #fff; border: none; cursor: pointer;
            transition: opacity .15s;
        }
        .btn-save:hover { opacity: .88; }

        /* ── Responsive ──────────────────────────────────────── */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; }
            .stat-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 540px) {
            .stat-grid { grid-template-columns: 1fr; }
            .filter-bar { flex-direction: column; align-items: stretch; }
            .btn-new { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- ─── SIDEBAR ──────────────────────────────────────────────────────────── -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="icon-wrap">&#127979;</div>
        <h2>Agenda Escolar</h2>
        <small>Panel de Administracion</small>
    </div>

    <p class="sidebar-section">Menu</p>
    <a href="agenda.php" class="nav-item-custom active">
        <i class="bi bi-calendar3"></i> Agenda de eventos
    </a>
    <a href="agenda.php?tipo=examen" class="nav-item-custom">
        <i class="bi bi-pencil-square"></i> Examenes
    </a>
    <a href="agenda.php?tipo=reunion" class="nav-item-custom">
        <i class="bi bi-people-fill"></i> Reuniones
    </a>
    <a href="agenda.php?tipo=actividad" class="nav-item-custom">
        <i class="bi bi-star-fill"></i> Actividades
    </a>
    <a href="agenda.php?fecha=<?= $hoy ?>" class="nav-item-custom">
        <i class="bi bi-calendar-check"></i> Hoy
    </a>

    <div class="sidebar-footer">
        <div class="user-box">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario'], 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['usuario'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="user-role">Administrador</div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="bi bi-box-arrow-left"></i> Cerrar sesion
        </a>
    </div>
</aside>

<!-- ─── MAIN ─────────────────────────────────────────────────────────────── -->
<div class="main">

    <!-- Topbar -->
    <div class="topbar">
        <div>
            <div class="topbar-title"><i class="bi bi-calendar3 me-2" style="color:var(--c-sky)"></i>Agenda de Eventos</div>
            <div class="topbar-sub">Gestion de eventos escolares</div>
        </div>
        <div class="topbar-date">
            <i class="bi bi-clock"></i>&nbsp;
            <?php
                $dias = ['Domingo','Lunes','Martes','Miercoles','Jueves','Viernes','Sabado'];
                $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                echo $dias[date('w')] . ', ' . date('d') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y');
            ?>
        </div>
    </div>

    <div class="content">

        <!-- Flash -->
        <?php if ($flash['msg'] !== ''): ?>
            <div class="flash <?= htmlspecialchars($flash['tipo'], ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($flash['tipo'] === 'success'): ?><i class="bi bi-check-circle-fill"></i>
                <?php elseif ($flash['tipo'] === 'danger'): ?><i class="bi bi-exclamation-circle-fill"></i>
                <?php else: ?><i class="bi bi-exclamation-triangle-fill"></i><?php endif; ?>
                <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#eff6ff;color:var(--c-sky)"><i class="bi bi-calendar3"></i></div>
                <div>
                    <div class="stat-num"><?= $totalEventos ?></div>
                    <div class="stat-lbl">Total eventos</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#f0fdf4;color:#16a34a"><i class="bi bi-calendar-check-fill"></i></div>
                <div>
                    <div class="stat-num"><?= $eventosHoy ?></div>
                    <div class="stat-lbl">Eventos hoy</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fffbeb;color:#d97706"><i class="bi bi-bell-fill"></i></div>
                <div>
                    <div class="stat-num"><?= $proximos7 ?></div>
                    <div class="stat-lbl">Proximos 7 dias</div>
                </div>
            </div>
            <div class="stat-card prox">
                <div class="stat-icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-arrow-right-circle-fill"></i></div>
                <div style="overflow:hidden">
                    <div class="stat-num" style="font-size:1rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        <?= $proximoEvento ? htmlspecialchars($proximoEvento['titulo'], ENT_QUOTES, 'UTF-8') : '—' ?>
                    </div>
                    <div class="stat-lbl">Proximo evento</div>
                    <?php if ($proximoEvento): ?>
                        <div class="stat-extra"><?= date('d/m/Y', strtotime($proximoEvento['fecha'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <form method="GET" action="agenda.php">
            <div class="filter-bar">
                <div class="fg">
                    <label>Curso</label>
                    <select name="curso">
                        <option value="">Todos los cursos</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $filtroCurso === $c ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Tipo</label>
                    <select name="tipo">
                        <option value="">Todos los tipos</option>
                        <?php foreach ($tipos as $k => $t): ?>
                            <option value="<?= $k ?>" <?= $filtroTipo === $k ? 'selected' : '' ?>>
                                <?= $t['label'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Fecha</label>
                    <input type="date" name="fecha" value="<?= htmlspecialchars($filtroFecha, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <button type="submit" class="btn-filter primary"><i class="bi bi-funnel-fill"></i> Filtrar</button>
                <a href="agenda.php" class="btn-filter ghost"><i class="bi bi-x-circle"></i> Limpiar</a>
                <button type="button" class="btn-new" onclick="openModal()">
                    <i class="bi bi-plus-lg"></i> Nuevo evento
                </button>
            </div>
        </form>

        <!-- Tabla -->
        <div class="table-card">
            <div class="table-head-row">
                <h3><i class="bi bi-list-ul me-2"></i>Listado de eventos</h3>
                <span class="table-count"><?= count($eventos) ?> resultado(s)</span>
            </div>

            <?php if (empty($eventos)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-calendar-x"></i></div>
                    <p>No se encontraron eventos con los filtros seleccionados.</p>
                </div>
            <?php else: ?>
            <div style="overflow-x:auto">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Titulo</th>
                            <th>Tipo</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Curso</th>
                            <th>Descripcion</th>
                            <th>Accion</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($eventos as $i => $ev):
                        $tInfo = $tipos[$ev['tipo']] ?? $tipos['general'];
                        $clsF  = clsFecha($ev['fecha']);
                        $fechaFmt = date('d/m/Y', strtotime($ev['fecha']));
                    ?>
                    <tr>
                        <td style="color:#c4c9d4;width:36px"><?= $i + 1 ?></td>
                        <td>
                            <span class="ev-titulo"><?= htmlspecialchars($ev['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                        </td>
                        <td>
                            <span class="badge-tipo"
                                  style="background:<?= $tInfo['bg'] ?>;color:<?= $tInfo['color'] ?>">
                                <i class="bi <?= $tInfo['icon'] ?>"></i>
                                <?= $tInfo['label'] ?>
                            </span>
                        </td>
                        <td class="<?= $clsF ?>">
                            <?= $fechaFmt ?>
                            <?php if ($ev['fecha'] === $hoy): ?><span class="badge-hoy">HOY</span><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($ev['hora'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($ev['curso'] !== ''): ?>
                                <span style="font-size:.8rem;font-weight:600;color:var(--c-blue)">
                                    <?= htmlspecialchars($ev['curso'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php else: ?>
                                <span style="color:#d1d5db">&#8212;</span>
                            <?php endif; ?>
                        </td>
                        <td style="max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#6b7280;font-size:.82rem">
                            <?= htmlspecialchars($ev['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <form method="POST" action="agenda.php"
                                  onsubmit="return confirm('¿Eliminar este evento?')">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                                <button type="submit" class="btn-del" title="Eliminar evento">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<!-- ─── MODAL NUEVO EVENTO ────────────────────────────────────────────────── -->
<div class="modal-overlay" id="modalOverlay" onclick="handleOverlayClick(event)">
    <div class="modal-box">
        <div class="modal-header-custom">
            <h5><i class="bi bi-calendar-plus me-2"></i>Nuevo Evento</h5>
            <button type="button" class="modal-close" onclick="closeModal()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <form method="POST" action="agenda.php">
            <input type="hidden" name="accion" value="agregar">
            <div class="modal-body-custom">

                <div class="form-group">
                    <label>Titulo <span style="color:#ef4444">*</span></label>
                    <input type="text" name="titulo" placeholder="Ej: Examen de Historia" maxlength="200" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha <span style="color:#ef4444">*</span></label>
                        <input type="date" name="fecha" value="<?= $hoy ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Hora</label>
                        <input type="time" name="hora" value="08:00">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="tipo">
                            <?php foreach ($tipos as $k => $t): ?>
                                <option value="<?= $k ?>"><?= $t['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Curso / Grado</label>
                        <input type="text" name="curso" placeholder="Ej: 3 Primaria" maxlength="100" list="listCursos">
                        <datalist id="listCursos">
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= htmlspecialchars($c, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0">
                    <label>Descripcion</label>
                    <textarea name="descripcion" rows="3" maxlength="800" placeholder="Detalles adicionales..."></textarea>
                </div>

            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancelar</button>
                <button type="submit" class="btn-save"><i class="bi bi-check-lg"></i> Guardar evento</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal()  { document.getElementById('modalOverlay').classList.add('open'); }
function closeModal() { document.getElementById('modalOverlay').classList.remove('open'); }
function handleOverlayClick(e) { if (e.target === document.getElementById('modalOverlay')) closeModal(); }
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeModal(); });
</script>

</body>
</html>
