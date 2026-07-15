<?php
/**
 * db.php — Conexión a SQLite y creación de tablas
 */

define('DB_PATH', __DIR__ . '/colegio.db');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_PATH);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            initDB($pdo);
        } catch (PDOException $e) {
            die('Error al conectar con la base de datos: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

function initDB(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS eventos (
            id        INTEGER PRIMARY KEY AUTOINCREMENT,
            titulo    TEXT NOT NULL,
            fecha     TEXT NOT NULL,
            hora      TEXT NOT NULL DEFAULT '00:00',
            curso     TEXT NOT NULL DEFAULT '',
            descripcion TEXT NOT NULL DEFAULT '',
            creado_en TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );
    ");

    // Datos de ejemplo si la tabla está vacía
    $count = (int) $pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("
            INSERT INTO eventos (titulo, fecha, hora, curso, descripcion)
            VALUES (:titulo, :fecha, :hora, :curso, :descripcion)
        ");
        $ejemplos = [
            ['Examen de Matemáticas', date('Y-m-d', strtotime('+2 days')), '09:00', '3° Primaria', 'Temas: fracciones y decimales.'],
            ['Reunión de Padres',     date('Y-m-d', strtotime('+5 days')), '18:00', 'General',     'Sala de actos, asistencia obligatoria.'],
            ['Excursión al Museo',    date('Y-m-d', strtotime('+7 days')), '08:30', '5° Primaria', 'Llevar almuerzo y autorización firmada.'],
        ];
        foreach ($ejemplos as $e) {
            $stmt->execute([
                ':titulo'      => $e[0],
                ':fecha'       => $e[1],
                ':hora'        => $e[2],
                ':curso'       => $e[3],
                ':descripcion' => $e[4],
            ]);
        }
    }
}
