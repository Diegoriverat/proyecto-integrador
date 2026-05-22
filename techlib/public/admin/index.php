<?php
// public/admin/index.php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
requerirRol('admin');   // solo administradores

$totalUsuarios = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$totalLibros   = (int) $pdo->query("SELECT COUNT(*) FROM libros")->fetchColumn();
$totalPrest    = (int) $pdo->query("SELECT COUNT(*) FROM prestamos WHERE activo = 1")->fetchColumn();

$usuarios = $pdo->query(
    "SELECT id, nombre, email, usuario, rol, creado_en FROM usuarios ORDER BY id DESC LIMIT 20"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin - TechLib</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<nav>
    <strong>TechLib · Admin</strong>
    <a href="../dashboard.php">Inicio</a>
    <a href="index.php">Panel</a>
    <a href="../logout.php">Salir</a>
</nav>
<div class="card">
    <h1>Panel de administración</h1>
    <p>Usuarios: <strong><?= $totalUsuarios ?></strong> · Libros: <strong><?= $totalLibros ?></strong> · Préstamos activos: <strong><?= $totalPrest ?></strong></p>

    <h2>Usuarios recientes</h2>
    <table>
        <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Usuario</th><th>Rol</th><th>Creado</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['nombre']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['usuario']) ?></td>
                <td><?= e($u['rol']) ?></td>
                <td><?= e($u['creado_en']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
