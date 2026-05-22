<?php
// public/descargar.php — Entrega controlada de PDFs
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerirLogin();   // (a) Verifica autenticación

/**
 * PREGUNTA 11 — Función reutilizable verificarAcceso()
 *
 * @return bool true si el usuario actual tiene préstamo activo del libro.
 */
function verificarAcceso(PDO $conn, int $libro_id): bool
{
    // (a) Sesión activa
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    // (b) Préstamo activo del libro (d) prepared statement
    $stmt = $conn->prepare(
        "SELECT 1 FROM prestamos
         WHERE usuario_id = ? AND libro_id = ? AND activo = 1
         LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['usuario_id'], $libro_id]);

    // (c) Devuelve true/false
    return (bool) $stmt->fetchColumn();
}

// Validar parámetro
$libro_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$libro_id) {
    http_response_code(400);
    die('ID de libro no válido.');
}

// Verificar permiso de acceso
if (!verificarAcceso($pdo, $libro_id)) {
    http_response_code(403);
    die('No tienes permiso para descargar este libro.');
}

// Obtener nombre del archivo
$stmt = $pdo->prepare("SELECT archivo_pdf FROM libros WHERE id = ?");
$stmt->execute([$libro_id]);
$libro = $stmt->fetch();
if (!$libro) {
    http_response_code(404);
    die('Libro no encontrado.');
}

// Limpiar nombre de archivo (evita path traversal)
$nombre = basename($libro['archivo_pdf']);
$ruta   = __DIR__ . '/../pdfs/' . $nombre;
$rutaReal = realpath($ruta);
$dirPdfs  = realpath(__DIR__ . '/../pdfs');

// Asegurar que la ruta resuelta sigue dentro del directorio pdfs/
if ($rutaReal === false || $dirPdfs === false || strpos($rutaReal, $dirPdfs) !== 0) {
    http_response_code(404);
    die('Archivo no disponible.');
}

if (!is_file($rutaReal)) {
    http_response_code(404);
    die('Archivo no encontrado en el servidor.');
}

// Enviar el archivo
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nombre . '"');
header('Content-Length: ' . filesize($rutaReal));
header('X-Content-Type-Options: nosniff');
readfile($rutaReal);
exit;
