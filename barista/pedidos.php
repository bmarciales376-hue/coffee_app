<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('barista');

$db    = getDB();
$flash = getFlashMessage();

// Acción rápida de cambio de estado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid    = intval($_POST['pedido_id'] ?? 0);
    $estado = $_POST['estado'] ?? '';
    $validos = ['pendiente','en_proceso','completado','cancelado'];
    if ($pid && in_array($estado, $validos)) {
        try {
            $db->prepare("UPDATE pedidos SET estado=?, updated_at=NOW() WHERE id=?")->execute([$estado,$pid]);
            logAudit('BARISTA_ACTUALIZAR','pedidos',$pid);
            setFlashMessage('success','Estado actualizado.');
        } catch(Exception $e){ setFlashMessage('danger','Error.'); }
    }
    redirect('/barista/pedidos.php');
}

// Filtros
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha  = $_GET['fecha']  ?? date('Y-m-d');

$where  = ["1=1"];
$params = [];
if ($filtro_estado) { $where[]="p.estado=?";           $params[]=$filtro_estado; }
if ($filtro_fecha)  { $where[]="DATE(p.created_at)=?"; $params[]=$filtro_fecha;  }

try {
    $stmt = $db->prepare("
        SELECT p.id, p.estado, p.created_at, p.updated_at,
               u.nombre, u.apellido,
               c.nombre AS cafe_nombre, c.variedad, c.proceso
        FROM pedidos p
        JOIN usuarios u ON u.id=p.usuario_id
        JOIN cafes    c ON c.id=p.cafe_id
        WHERE ".implode(' AND ',$where)."
        ORDER BY
            FIELD(p.estado,'pendiente','en_proceso','completado','cancelado'),
            p.created_at ASC");
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();
} catch(Exception $e){ $pedidos = []; }

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">📦 Todos los Pedidos</h2>
            <small class="text-muted"><?= count($pedidos) ?> pedidos · <?= $filtro_fecha ?: 'todos los días' ?></small>
        </div>
        <a href="../barista/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- Filtros -->
    <div class="card card-coffee mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos los estados</option>
                        <?php foreach(['pendiente','en_proceso','completado','cancelado'] as $e): ?>
                        <option <?= $filtro_estado===$e?'selected':'' ?>><?= $e ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= $filtro_fecha ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-coffee">Filtrar</button>
                    <a href="?" class="btn btn-outline-secondary">Hoy</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de pedidos tipo kanban simple -->
    <?php if (empty($pedidos)): ?>
    <div class="text-center py-5 text-muted">
        <div style="font-size:3rem;">✅</div>
        <h5 class="mt-2">Sin pedidos para este filtro</h5>
    </div>
    <?php else: ?>
    <div class="row g-3">
    <?php
    $badge_cfg = [
        'pendiente'  => ['bg-warning text-dark','⏳'],
        'en_proceso' => ['bg-info','🔄'],
        'completado' => ['bg-success','✅'],
        'cancelado'  => ['bg-secondary','❌'],
    ];
    foreach ($pedidos as $p):
        [$badge,$ico] = $badge_cfg[$p['estado']] ?? ['bg-secondary','📋'];
        $minutos = round((time() - strtotime($p['created_at'])) / 60);
        $urgente = ($p['estado'] === 'pendiente' && $minutos > 10);
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card card-coffee h-100 <?= $urgente ? 'border-danger border-2' : '' ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <code>#<?= $p['id'] ?></code>
                    <?php if ($urgente): ?>
                    <span class="badge bg-danger ms-1 small">¡Urgente!</span>
                    <?php endif; ?>
                </div>
                <span class="badge <?= $badge ?>"><?= $ico ?> <?= ucfirst(str_replace('_',' ',$p['estado'])) ?></span>
            </div>
            <div class="card-body">
                <h6 class="mb-1"><?= sanitize($p['cafe_nombre']) ?></h6>
                <div class="mb-2">
                    <span class="badge bg-coffee small"><?= sanitize($p['variedad'] ?? '') ?></span>
                    <span class="badge bg-secondary small"><?= sanitize($p['proceso'] ?? '') ?></span>
                </div>
                <p class="small text-muted mb-1">
                    👤 <?= sanitize($p['nombre'].' '.$p['apellido']) ?>
                </p>
                <p class="small text-muted mb-0">
                    ⏱️ Hace <?= $minutos ?> min
                    <span class="ms-2">📅 <?= date('H:i',strtotime($p['created_at'])) ?></span>
                </p>
            </div>
            <div class="card-footer">
                <form method="POST" class="d-flex gap-2">
                    <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                    <select name="estado" class="form-select form-select-sm flex-grow-1">
                        <?php foreach(array_keys($badge_cfg) as $e): ?>
                        <option value="<?= $e ?>" <?= $p['estado']===$e?'selected':'' ?>>
                            <?= ucfirst(str_replace('_',' ',$e)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-coffee btn-sm">✔</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<!-- Auto-refresh cada 60 segundos si hay pedidos pendientes -->
<script>
const hayPendientes = <?= !empty(array_filter($pedidos, fn($p)=>$p['estado']==='pendiente'||$p['estado']==='en_proceso')) ? 'true' : 'false' ?>;
if (hayPendientes) {
    setTimeout(() => location.reload(), 60000);
    const badge = document.createElement('span');
    badge.className = 'badge bg-info ms-2 small';
    badge.textContent = 'Auto-actualiza en 60s';
    document.querySelector('h2').appendChild(badge);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>