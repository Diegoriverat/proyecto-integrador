<?php
// public/index.php
require_once __DIR__ . '/../includes/auth.php';
iniciarSesionSegura();
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}
header('Location: login.php');
exit;
