<?php
// includes/db.php — Conexión PDO segura (configurado para XAMPP local)

define('DB_HOST', 'localhost');
define('DB_NAME', 'techlib');
define('DB_USER', 'root');      // usuario por defecto de XAMPP
define('DB_PASS', '');          // XAMPP no trae contraseña por defecto
define('DB_CHARSET', 'utf8mb4');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Fuerza prepared statements reales
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
} catch (PDOException $e) {
    // Nunca mostrar al usuario detalles internos
    error_log('Error de conexión DB: ' . $e->getMessage());
    http_response_code(500);
    die('Error interno del servidor. Por favor intente más tarde.');
}
