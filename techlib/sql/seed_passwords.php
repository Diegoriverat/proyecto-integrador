<?php
// sql/seed_passwords.php
// Ejecuta ESTE script una vez (php sql/seed_passwords.php) después de importar schema.sql
// para reemplazar los hashes placeholder por hashes bcrypt reales.

require_once __DIR__ . '/../includes/db.php';

$contrasenaDemo = 'Demo1234!';
$hash = password_hash($contrasenaDemo, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE usuario = ?");
$usuarios = ['admin', 'jperez', 'mlopez'];

foreach ($usuarios as $u) {
    $stmt->execute([$hash, $u]);
    echo "Hash actualizado para usuario: $u\n";
}

echo "\nLista. Todos los usuarios demo tienen ahora la contraseña: $contrasenaDemo\n";
