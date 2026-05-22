<?php
// public/registro.php — Registro seguro de usuarios
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

iniciarSesionSegura();

$errores = [];
$nombre = $email = $usuario = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // (1) Protección CSRF
    if (!validarCsrf($_POST['csrf'] ?? null)) {
        $errores[] = 'Token de seguridad inválido. Vuelve a intentarlo.';
    }

    // (2) Validación y saneamiento
    $nombre   = trim($_POST['nombre']   ?? '');
    $email    = trim($_POST['email']    ?? '');
    $usuario  = trim($_POST['usuario']  ?? '');
    $password = $_POST['password'] ?? '';

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
        $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
    }
    $email = filter_var($email, FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $errores[] = 'El correo no es válido.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $usuario)) {
        $errores[] = 'El usuario debe tener 4-50 caracteres alfanuméricos o "_".';
    }
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    // (3) Si todo está bien, insertar con prepared statement y password_hash
    if (empty($errores)) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);

            // EL ROL SE ASIGNA EN BACKEND. Nunca tomar $_POST['rol'].
            $rolPorDefecto = 'alumno';

            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre, email, usuario, password, rol)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$nombre, $email, $usuario, $hash, $rolPorDefecto]);

            header('Location: login.php?registro=ok');
            exit;
        } catch (PDOException $e) {
            // 1062 = duplicado de UNIQUE (email o usuario)
            if ($e->errorInfo[1] ?? 0 === 1062) {
                $errores[] = 'El usuario o el correo ya están registrados.';
            } else {
                error_log('Error registro: ' . $e->getMessage());
                $errores[] = 'No se pudo completar el registro. Intenta más tarde.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - TechLib</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="card">
    <h1>Crear cuenta en TechLib</h1>

    <?php foreach ($errores as $err): ?>
        <p class="error"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="POST" action="registro.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

        <label>Nombre completo
            <input type="text" name="nombre" value="<?= e($nombre) ?>" required>
        </label>

        <label>Correo electrónico
            <input type="email" name="email" value="<?= e($email) ?>" required>
        </label>

        <label>Usuario
            <input type="text" name="usuario" value="<?= e($usuario) ?>" required>
        </label>

        <label>Contraseña (mínimo 8 caracteres)
            <input type="password" name="password" required minlength="8">
        </label>

        <button type="submit">Registrarme</button>
    </form>

    <p><a href="login.php">¿Ya tienes cuenta? Inicia sesión</a></p>
</div>
</body>
</html>
