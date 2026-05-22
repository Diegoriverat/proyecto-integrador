<?php
// public/login.php — Inicio de sesión SEGURO
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

iniciarSesionSegura();

// Si ya hay sesión activa, ir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // (1) CSRF
    if (!validarCsrf($_POST['csrf'] ?? null)) {
        $error = 'Sesión inválida. Recarga la página.';
    }
    // (2) Rate limiting (fuerza bruta)
    elseif (!verificarRateLimit($pdo, $ip)) {
        $error = 'Demasiados intentos. Espera 15 minutos.';
    } else {
        $usuarioInput = trim($_POST['usuario'] ?? '');
        $passwordInput = $_POST['password'] ?? '';

        try {
            // (3) PREPARED STATEMENT — nunca concatenar
            $stmt = $pdo->prepare(
                "SELECT id, nombre, usuario, password, rol
                 FROM usuarios
                 WHERE usuario = ?
                 LIMIT 1"
            );
            $stmt->execute([$usuarioInput]);
            $user = $stmt->fetch();

            // (4) password_verify — nunca comparar texto plano
            if ($user && password_verify($passwordInput, $user['password'])) {

                // (5) Regenerar ID de sesión (anti session-fixation)
                session_regenerate_id(true);

                $_SESSION['usuario_id']       = (int) $user['id'];
                $_SESSION['nombre']           = $user['nombre'];
                $_SESSION['rol']              = $user['rol'];
                $_SESSION['ultima_actividad'] = time();

                registrarIntento($pdo, $ip, $usuarioInput, true);

                header('Location: dashboard.php');
                exit;
            }

            registrarIntento($pdo, $ip, $usuarioInput, false);
            // (6) Mensaje genérico (no revela si existe el usuario)
            $error = 'Usuario o contraseña incorrectos.';
        } catch (PDOException $e) {
            error_log('Error login: ' . $e->getMessage());
            $error = 'Ocurrió un error. Intenta más tarde.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión - TechLib</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="card">
    <h1>TechLib · Iniciar sesión</h1>

    <?php if (isset($_GET['registro']) && $_GET['registro'] === 'ok'): ?>
        <p class="success">Registro exitoso. Ya puedes iniciar sesión.</p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="login.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

        <label>Usuario
            <input type="text" name="usuario" required>
        </label>

        <label>Contraseña
            <input type="password" name="password" required>
        </label>

        <button type="submit">Entrar</button>
    </form>

    <p><a href="registro.php">Crear cuenta nueva</a></p>
</div>
</body>
</html>
