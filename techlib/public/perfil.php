<?php
// public/perfil.php — Perfil seguro (sin IDOR, sin SQL injection, sin password)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerirLogin();

// Solo se permite ver el perfil propio.
// Si llega ?id=N y no es el propio, denegar (excepto admin).
$idSolicitado = (int) ($_GET['id'] ?? $_SESSION['usuario_id']);
$esAdmin = ($_SESSION['rol'] ?? '') === 'admin';

if ($idSolicitado !== (int)$_SESSION['usuario_id'] && !$esAdmin) {
    http_response_code(403);
    die('No tienes permiso para ver este perfil.');
}

// Prepared statement; NUNCA seleccionar la columna password
$stmt = $pdo->prepare(
    "SELECT id, nombre, email, usuario, rol, creado_en
     FROM usuarios
     WHERE id = ?"
);
$stmt->execute([$idSolicitado]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    die('Usuario no encontrado.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi perfil - TechLib</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<nav>
    <strong>TechLib</strong>
    <a href="dashboard.php">Inicio</a>
    <a href="buscar.php">Buscar libros</a>
    <a href="perfil.php">Mi perfil</a>
    <a href="logout.php">Salir</a>
</nav>

<div class="card">
    <h1>Perfil de <?= e($user['nombre']) ?></h1>
    <p><strong>Email:</strong> <?= e($user['email']) ?></p>
    <p><strong>Usuario:</strong> <?= e($user['usuario']) ?></p>
    <p><strong>Rol:</strong> <?= e($user['rol']) ?></p>
    <p><strong>Miembro desde:</strong> <?= e($user['creado_en']) ?></p>
    <!-- La contraseña NUNCA se muestra -->
</div>
</body>
</html>
