<?php
// barista/actualizar_pedido.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('barista');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/barista/dashboard.php');
}

$db        = getDB();
$pedido_id = intval($_POST['pedido_id'] ?? 0);
$estado    = $_POST['estado'] ?? '';
$estados_validos = ['pendiente','en_proceso','completado','cancelado'];

if ($pedido_id && in_array($estado, $estados_validos)) {
    try {
        $stmt = $db->prepare("UPDATE pedidos SET estado=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$estado, $pedido_id]);
        logAudit('BARISTA_ACTUALIZAR_PEDIDO','pedidos',$pedido_id,null,['estado'=>$estado]);
        setFlashMessage('success','Pedido #'.$pedido_id.' actualizado a: '.ucfirst(str_replace('_',' ',$estado)));
    } catch (Exception $e) {
        setFlashMessage('danger','Error al actualizar pedido.');
    }
} else {
    setFlashMessage('danger','Datos inválidos.');
}

redirect('/barista/dashboard.php');