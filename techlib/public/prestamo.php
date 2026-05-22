<?php
// public/prestamo.php — Crea un préstamo
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerirLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarCsrf($_POST['csrf'] ?? null)) {
    http_response_code(400);
    die('Solicitud inválida.');
}

$libro_id = filter_var($_POST['libro_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$libro_id) die('Libro no válido.');

// Verificar disponibilidad
$stmt = $pdo->prepare("SELECT disponible FROM libros WHERE id = ?");
$stmt->execute([$libro_id]);
$libro = $stmt->fetch();
if (!$libro || (int)$libro['disponible'] !== 1) {
    die('Libro no disponible.');
}

// Evitar préstamos duplicados
$stmt = $pdo->prepare(
    "SELECT id FROM prestamos
     WHERE usuario_id = ? AND libro_id = ? AND activo = 1"
);
$stmt->execute([$_SESSION['usuario_id'], $libro_id]);
if ($stmt->fetch()) {
    header('Location: dashboard.php');
    exit;
}

// Crear préstamo de 14 días
$stmt = $pdo->prepare(
    "INSERT INTO prestamos (usuario_id, libro_id, fecha_inicio, fecha_fin, activo)
     VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1)"
);
$stmt->execute([$_SESSION['usuario_id'], $libro_id]);

header('Location: dashboard.php');
exit;
