<?php
// pages/logout.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAuthenticated()) {
    // Invalidar sesión en BD
    $db = getDB();
    $stmt = $db->prepare("UPDATE sesiones SET activa = 0 WHERE usuario_id = ? AND token_sesion = ?");
    $stmt->execute([$_SESSION['user_id'], $_COOKIE['remember_token'] ?? '']);

    logAudit('LOGOUT', 'usuarios', $_SESSION['user_id']);
}

// Limpiar cookies
setcookie('remember_token', '', time() - 3600, '/');

// Destruir sesión
session_destroy();

redirect('/pages/login.php');
?>