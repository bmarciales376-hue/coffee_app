<?php
// api/renew_session.php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (isAuthenticated()) {
    // Actualizar timestamp de sesión
    $_SESSION['login_time'] = time();
    
    // Actualizar en base de datos
    $db = getDB();
    $stmt = $db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Sesión renovada']);
} else {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
}
?>