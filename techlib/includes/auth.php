<?php
// includes/auth.php — Funciones de sesión, autenticación y autorización
// Compatible con PHP 7.2+

/**
 * Inicia una sesión con cookies seguras.
 * Debe llamarse al inicio de cualquier página.
 */
function iniciarSesionSegura()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Compatibilidad: PHP 7.3+ acepta array con 'samesite'; PHP 7.2 no.
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        // Firma antigua para PHP 7.2
        session_set_cookie_params(
            0,                                  // lifetime
            '/; samesite=Lax',                  // hack: añade samesite al path
            '',                                 // domain
            !empty($_SERVER['HTTPS']),          // secure
            true                                // httponly
        );
    }

    session_name('TECHLIB_SID');
    session_start();

    // Expiración por inactividad (30 minutos)
    $maxInactivo = 30 * 60;
    if (isset($_SESSION['ultima_actividad']) &&
        (time() - $_SESSION['ultima_actividad']) > $maxInactivo) {
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['ultima_actividad'] = time();
}

/**
 * Verifica que exista un usuario autenticado. Si no, redirige a login.
 */
function requerirLogin()
{
    iniciarSesionSegura();
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Verifica que el usuario tenga el rol requerido.
 */
function requerirRol($rolNecesario)
{
    requerirLogin();
    if ((isset($_SESSION['rol']) ? $_SESSION['rol'] : '') !== $rolNecesario) {
        http_response_code(403);
        die('Acceso denegado.');
    }
}

/**
 * Escapa una cadena para mostrarla en HTML (previene XSS).
 */
function e($valor)
{
    return htmlspecialchars($valor === null ? '' : $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Genera y obtiene un token CSRF de la sesión.
 */
function csrfToken()
{
    iniciarSesionSegura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida un token CSRF recibido en el formulario.
 */
function validarCsrf($token)
{
    return !empty($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verifica si la IP actual está bloqueada por demasiados intentos fallidos.
 */
function verificarRateLimit(PDO $pdo, $ip)
{
    $sql = "SELECT COUNT(*) FROM intentos_login
            WHERE ip = ? AND exito = 0 AND fecha > (NOW() - INTERVAL 15 MINUTE)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ip]);
    $fallidos = (int) $stmt->fetchColumn();
    return $fallidos < 5; // máximo 5 intentos cada 15 minutos
}

/**
 * Registra un intento de login (exitoso o fallido).
 */
function registrarIntento(PDO $pdo, $ip, $usuario, $exito)
{
    $stmt = $pdo->prepare(
        "INSERT INTO intentos_login (ip, usuario, exito) VALUES (?, ?, ?)"
    );
    $stmt->execute([$ip, $usuario, $exito ? 1 : 0]);
}
