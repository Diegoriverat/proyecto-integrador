<?php
// public/buscar.php — Búsqueda segura (parametrizada + XSS escape)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requerirLogin();

$termino = trim(isset($_GET['q']) ? $_GET['q'] : '');
$libros = [];

if ($termino !== '') {
    // Prepared statement con parámetros únicos (:t1 y :t2 con el mismo valor)
    $stmt = $pdo->prepare(
        "SELECT id, titulo, autor, disponible
         FROM libros
         WHERE titulo LIKE :t1 OR autor LIKE :t2
         LIMIT 100"
    );
    $like = '%' . $termino . '%';
    $stmt->execute([':t1' => $like, ':t2' => $like]);
    $libros = $stmt->fetchAll();
}

// Verificar qué libros tiene el usuario en préstamo activo
$prestados = [];
if (!empty($libros)) {
    $ids = array_column($libros, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sqlPrest = "SELECT libro_id FROM prestamos
                 WHERE usuario_id = ? AND activo = 1
                 AND libro_id IN ($placeholders)";
    $stmt = $pdo->prepare($sqlPrest);
    $stmt->execute(array_merge([$_SESSION['usuario_id']], $ids));
    $prestados = array_column($stmt->fetchAll(), 'libro_id');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Buscar libros - TechLib</title>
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
    <h1>Buscar libros</h1>

    <form method="GET" action="buscar.php">
        <label>Buscar por título o autor
            <input type="text" name="q" value="<?= e($termino) ?>" required>
        </label>
        <button type="submit">Buscar</button>
    </form>

    <?php if ($termino !== ''): ?>
        <h2>Resultados para "<?= e($termino) ?>"</h2>

        <?php if (empty($libros)): ?>
            <p>No se encontraron resultados.</p>
        <?php else: ?>
            <?php foreach ($libros as $libro): ?>
                <div class="resultado">
                    <h3><?= e($libro['titulo']) ?></h3>
                    <p>Autor: <?= e($libro['autor']) ?></p>
                    <?php if (in_array($libro['id'], $prestados, true)): ?>
                        <a href="descargar.php?id=<?= (int)$libro['id'] ?>">Descargar PDF</a>
                    <?php elseif ((int)$libro['disponible'] === 1): ?>
                        <form method="POST" action="prestamo.php" style="display:inline">
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                            <button type="submit">Solicitar préstamo</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">No disponible</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
