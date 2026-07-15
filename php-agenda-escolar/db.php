<?php
/**
 * db.php - Conexion a SQLite y creacion de tablas
 * Encoding: UTF-8 sin BOM
 */

define('DB_PATH', __DIR__ . '/colegio.db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec("PRAGMA encoding = 'UTF-8'");
            $pdo->exec("PRAGMA journal_mode = WAL");
            initDB($pdo);
        } catch (PDOException $e) {
            die('Error al conectar con la base de datos: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }
    return $pdo;
}

function initDB(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS eventos (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            titulo      TEXT NOT NULL,
            fecha       TEXT NOT NULL,
            hora        TEXT NOT NULL DEFAULT '00:00',
            curso       TEXT NOT NULL DEFAULT '',
            tipo        TEXT NOT NULL DEFAULT 'general',
            descripcion TEXT NOT NULL DEFAULT '',
            creado_en   TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        )
    ");

    $count = (int) $pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("
            INSERT INTO eventos (titulo, fecha, hora, curso, tipo, descripcion)
            VALUES (:titulo, :fecha, :hora, :curso, :tipo, :descripcion)
        ");
        $ejemplos = [
            ['Examen de Matematicas',  date('Y-m-d', strtotime('+2 days')),  '09:00', '3 Primaria',  'examen',    'Temas: fracciones y decimales. Traer calculadora.'],
            ['Reunion de Padres',      date('Y-m-d', strtotime('+5 days')),  '18:00', 'General',     'reunion',   'Sala de actos. Asistencia obligatoria.'],
            ['Excursion al Museo',     date('Y-m-d', strtotime('+7 days')),  '08:30', '5 Primaria',  'actividad', 'Llevar almuerzo y autorizacion firmada.'],
            ['Entrega de Notas',       date('Y-m-d', strtotime('+10 days')), '07:00', 'General',     'general',   'Entrega de libretas del segundo trimestre.'],
            ['Taller de Lectura',      date('Y-m-d', strtotime('+3 days')),  '10:00', '2 Primaria',  'actividad', 'Biblioteca central, traer libro personal.'],
        ];
        foreach ($ejemplos as $e) {
            $stmt->execute([
                ':titulo'      => $e[0],
                ':fecha'       => $e[1],
                ':hora'        => $e[2],
                ':curso'       => $e[3],
                ':tipo'        => $e[4],
                ':descripcion' => $e[5],
            ]);
        }
    }
}

/** Devuelve la clase CSS y etiqueta segun el tipo de evento */
function tipoInfo(string $tipo): array {
    $map = [
        'examen'    => ['badge-examen',    'Examen'],
        'reunion'   => ['badge-reunion',   'Reunion'],
        'actividad' => ['badge-actividad', 'Actividad'],
        'general'   => ['badge-general',   'General'],
        'feriado'   => ['badge-feriado',   'Feriado'],
    ];
    return $map[$tipo] ?? $map['general'];
}

/** Clase CSS segun si la fecha es pasada, hoy o futura */
function clsFecha(string $fecha): string {
    $hoy = date('Y-m-d');
    if ($fecha < $hoy)      return 'fecha-pasada';
    if ($fecha === $hoy)    return 'fecha-hoy';
    return 'fecha-proxima';
}
