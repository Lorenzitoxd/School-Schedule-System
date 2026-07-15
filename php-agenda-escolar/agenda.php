<?php
/**
 * agenda.php — Vista principal protegida por sesión
 */
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/db.php';
$pdo = getDB();

// ─── Acciones POST ────────────────────────────────────────────────────────────
$mensaje = '';
$tipoMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // AGREGAR evento
    if ($accion === 'agregar') {
        $titulo      = trim($_POST['titulo']      ?? '');
        $fecha       = trim($_POST['fecha']       ?? '');
        $hora        = trim($_POST['hora']        ?? '00:00');
        $curso       = trim($_POST['curso']       ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($titulo === '' || $fecha === '') {
            $mensaje = 'El título y la fecha son obligatorios.';
            $tipoMsg = 'danger';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO eventos (titulo, fecha, hora, curso, descripcion)
                VALUES (:titulo, :fecha, :hora, :curso, :descripcion)
            ");
            $stmt->execute([
                ':titulo'      => $titulo,
                ':fecha'       => $fecha,
                ':hora'        => $hora,
                ':curso'       => $curso,
                ':descripcion' => $descripcion,
            ]);
            $mensaje = 'Evento agregado correctamente.';
            $tipoMsg = 'success';
        }
    }

    // ELIMINAR evento
    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM eventos WHERE id = :id")->execute([':id' => $id]);
            $mensaje = 'Evento eliminado.';
            $tipoMsg = 'warning';
        }
    }
}

// ─── Filtros GET ──────────────────────────────────────────────────────────────
$filtroCurso = trim($_GET['curso'] ?? '');
$filtroFecha = trim($_GET['fecha'] ?? '');

$where  = [];
$params = [];

if ($filtroCurso !== '') {
    $where[]              = "curso LIKE :curso";
    $params[':curso']     = '%' . $filtroCurso . '%';
}
if ($filtroFecha !== '') {
    $where[]              = "fecha = :fecha";
    $params[':fecha']     = $filtroFecha;
}

$sql = "SELECT * FROM eventos";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY fecha ASC, hora ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eventos = $stmt->fetchAll();

// Cursos únicos para el filtro
$cursos = $pdo->query("SELECT DISTINCT curso FROM eventos WHERE curso != '' ORDER BY curso ASC")->fetchAll(PDO::FETCH_COLUMN);

// Estadísticas
$totalEventos  = (int) $pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn();
$eventosHoy    = (int) $pdo->query("SELECT COUNT(*) FROM eventos WHERE fecha = date('now','localtime')")->fetchColumn();
$proximos7dias = (int) $pdo->query("SELECT COUNT(*) FROM eventos WHERE fecha BETWEEN date('now','localtime') AND date('now','localtime','+7 days')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda Escolar</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <style>
        :root {
            --azul-oscuro: #1a3a5c;
            --azul-medio:  #2e7d9e;
        }
        body { background: #f0f4f8; }

        /* Navbar */
        .navbar { background: var(--azul-oscuro); }
        .navbar-brand { font-weight: 700; font-size: 1.2rem; }

        /* Tarjetas de estadísticas */
        .stat-card {
            border: none;
            border-radius: .8rem;
            color: #fff;
            padding: 1.2rem 1.5rem;
        }
        .stat-card.total  { background: var(--azul-oscuro); }
        .stat-card.hoy    { background: #198754; }
        .stat-card.proxim { background: #fd7e14; }
        .stat-card .num   { font-size: 2.2rem; font-weight: 700; line-height: 1; }
        .stat-card .lbl   { font-size: .85rem; opacity: .85; }

        /* Tabla */
        .table-container {
            background: #fff;
            border-radius: .8rem;
            box-shadow: 0 2px 12px rgba(0,0,0,.08);
            overflow: hidden;
        }
        .table thead th {
            background: var(--azul-oscuro);
            color: #fff;
            border: none;
            font-weight: 600;
            font-size: .88rem;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .table tbody tr:hover { background: #f0f7ff; }
        .badge-curso {
            background: #e3f0fb;
            color: var(--azul-oscuro);
            font-weight: 600;
            font-size: .78rem;
            border-radius: 2rem;
            padding: .3em .75em;
        }
        .fecha-pasada { color: #adb5bd; }
        .fecha-hoy    { color: #198754; font-weight: 700; }
        .fecha-proxima{ color: #fd7e14; font-weight: 600; }

        /* Modal formulario */
        .btn-agregar {
            background: var(--azul-oscuro);
            color: #fff;
            border: none;
            font-weight: 600;
        }
        .btn-agregar:hover { background: var(--azul-medio); color: #fff; }

        /* Filtro */
        .filtro-bar {
            background: #fff;
            border-radius: .8rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
            padding: 1rem 1.25rem;
        }
    </style>
</head>
<body>

<!-- ─── NAVBAR ─────────────────────────────────────────────────────────────── -->
<nav class="navbar navbar-dark px-3 py-2">
    <span class="navbar-brand">🏫 Agenda Escolar</span>
    <div class="d-flex align-items-center gap-3">
        <span class="text-white-50 small">👤 <?= htmlspecialchars($_SESSION['usuario']) ?></span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
    </div>
</nav>

<div class="container-xl py-4">

    <!-- ─── MENSAJE ──────────────────────────────────────────────────────────── -->
    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-<?= $tipoMsg ?> alert-dismissible fade show py-2 small" role="alert">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- ─── ESTADÍSTICAS ─────────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="stat-card total d-flex justify-content-between align-items-center">
                <div>
                    <div class="num"><?= $totalEventos ?></div>
                    <div class="lbl">Total de eventos</div>
                </div>
                <span style="font-size:2rem;opacity:.6">📅</span>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card hoy d-flex justify-content-between align-items-center">
                <div>
                    <div class="num"><?= $eventosHoy ?></div>
                    <div class="lbl">Eventos hoy</div>
                </div>
                <span style="font-size:2rem;opacity:.6">📌</span>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="stat-card proxim d-flex justify-content-between align-items-center">
                <div>
                    <div class="num"><?= $proximos7dias ?></div>
                    <div class="lbl">Próximos 7 días</div>
                </div>
                <span style="font-size:2rem;opacity:.6">🔔</span>
            </div>
        </div>
    </div>

    <!-- ─── FILTROS + BOTÓN AGREGAR ──────────────────────────────────────────── -->
    <div class="filtro-bar mb-3">
        <form method="GET" action="agenda.php" class="row g-2 align-items-end">
            <div class="col-sm-4">
                <label class="form-label small mb-1 fw-semibold">Filtrar por curso</label>
                <select name="curso" class="form-select form-select-sm">
                    <option value="">Todos los cursos</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>"
                            <?= $filtroCurso === $c ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label small mb-1 fw-semibold">Filtrar por fecha</label>
                <input type="date" name="fecha" class="form-control form-control-sm"
                       value="<?= htmlspecialchars($filtroFecha) ?>">
            </div>
            <div class="col-sm-auto">
                <button type="submit" class="btn btn-sm btn-secondary">Filtrar</button>
                <a href="agenda.php" class="btn btn-sm btn-outline-secondary ms-1">Limpiar</a>
            </div>
            <div class="col-sm-auto ms-sm-auto">
                <button type="button" class="btn btn-agregar btn-sm px-3"
                        data-bs-toggle="modal" data-bs-target="#modalAgregar">
                    + Nuevo evento
                </button>
            </div>
        </form>
    </div>

    <!-- ─── TABLA DE EVENTOS ─────────────────────────────────────────────────── -->
    <div class="table-container">
        <?php if (empty($eventos)): ?>
            <div class="text-center py-5 text-muted">
                <div style="font-size:3rem">📭</div>
                <p class="mt-2 mb-0">No hay eventos registrados con ese filtro.</p>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Título</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Curso</th>
                        <th>Descripción</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $hoy = date('Y-m-d');
                foreach ($eventos as $i => $ev):
                    $fecha = $ev['fecha'];
                    if ($fecha < $hoy)       $clsFecha = 'fecha-pasada';
                    elseif ($fecha === $hoy) $clsFecha = 'fecha-hoy';
                    else                     $clsFecha = 'fecha-proxima';

                    $fechaFormateada = date('d/m/Y', strtotime($fecha));
                ?>
                <tr>
                    <td class="text-muted small align-middle"><?= $i + 1 ?></td>
                    <td class="align-middle fw-semibold"><?= htmlspecialchars($ev['titulo']) ?></td>
                    <td class="align-middle <?= $clsFecha ?>">
                        <?= htmlspecialchars($fechaFormateada) ?>
                        <?php if ($fecha === $hoy): ?><span class="badge bg-success ms-1" style="font-size:.65rem">HOY</span><?php endif; ?>
                    </td>
                    <td class="align-middle"><?= htmlspecialchars($ev['hora']) ?></td>
                    <td class="align-middle">
                        <?php if ($ev['curso'] !== ''): ?>
                            <span class="badge-curso"><?= htmlspecialchars($ev['curso']) ?></span>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="align-middle small text-muted" style="max-width:280px">
                        <?= nl2br(htmlspecialchars($ev['descripcion'])) ?>
                    </td>
                    <td class="align-middle text-center">
                        <form method="POST" action="agenda.php"
                              onsubmit="return confirm('¿Eliminar este evento?')">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                🗑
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
    <div class="text-muted small mt-2 text-end">
        <?= count($eventos) ?> evento(s) mostrado(s)
    </div>

</div><!-- /container -->

<!-- ─── MODAL NUEVO EVENTO ────────────────────────────────────────────────── -->
<div class="modal fade" id="modalAgregar" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="agenda.php">
                <input type="hidden" name="accion" value="agregar">
                <div class="modal-header" style="background:var(--azul-oscuro);color:#fff;border-radius:.4rem .4rem 0 0">
                    <h5 class="modal-title" id="modalLabel">📅 Nuevo Evento</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Título <span class="text-danger">*</span></label>
                        <input type="text" name="titulo" class="form-control" maxlength="200"
                               placeholder="Ej: Examen de Historia" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                            <input type="date" name="fecha" class="form-control"
                                   value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col">
                            <label class="form-label fw-semibold">Hora</label>
                            <input type="time" name="hora" class="form-control" value="08:00">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Curso / Grado</label>
                        <input type="text" name="curso" class="form-control" maxlength="100"
                               placeholder="Ej: 4° Secundaria, General…"
                               list="listCursos">
                        <datalist id="listCursos">
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="3"
                                  maxlength="1000"
                                  placeholder="Detalles adicionales del evento…"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-agregar px-4">Guardar evento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmKrPAq7NyJlGXHN6MKWwUobLGm"
        crossorigin="anonymous"></script>
</body>
</html>
