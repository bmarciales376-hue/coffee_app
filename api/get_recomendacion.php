<?php
// api/get_recomendacion.php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/recomendacion_engine.php';

header('Content-Type: application/json');

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$engine = new RecommendationEngine($_SESSION['user_id']);
$recomendaciones = $engine->getRecommendations($data, 3);

echo json_encode([
    'success' => true,
    'recomendaciones' => $recomendaciones,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>