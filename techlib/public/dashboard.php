<?php
// public/dashboard.php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerirLogin();

// Préstamos activos del usuario actual
$stmt = $pdo->prepare(
    "SELECT p.id, p.fecha_inicio, p.fecha_fin, l.id AS libro_id, l.titulo, l.autor
     FROM prestamos p
     JOIN libros l ON l.id = p.libro_id
     WHERE p.usuario_id = ? AND p.activo = 1
     ORDER BY p.fecha_fin DESC"
);
$stmt->execute([$_SESSION['usuario_id']]);
$prestamos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi panel - TechLib</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<nav>
    <strong>TechLib</strong>
    <a href="dashboard.php">Inicio</a>
    <a href="buscar.php">Buscar libros</a>
    <a href="perfil.php">Mi perfil</a>
    <?php if (($_SESSION['rol'] ?? '') === 'admin'): ?>
        <a href="admin/index.php">Admin</a>
    <?php endif; ?>
    <a href="logout.php">Salir</a>
</nav>

<div class="card">
    <h1>Hola, <?= e($_SESSION['nombre']) ?></h1>
    <p>Rol: <?= e($_SESSION['rol']) ?></p>

    <h2>Tus préstamos activos</h2>
    <?php if (empty($prestamos)): ?>
        <p>No tienes préstamos activos. <a href="buscar.php">Busca libros</a> para solicitar uno.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Libro</th><th>Autor</th><th>Vence</th><th>Acción</th></tr></thead>
            <tbody>
            <?php foreach ($prestamos as $p): ?>
                <tr>
                    <td><?= e($p['titulo']) ?></td>
                    <td><?= e($p['autor']) ?></td>
                    <td><?= e($p['fecha_fin']) ?></td>
                    <td><a href="descargar.php?id=<?= (int)$p['libro_id'] ?>">Descargar PDF</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
