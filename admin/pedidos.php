<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db    = getDB();
$flash = getFlashMessage();

// ── ACCIÓN: cambiar estado ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $estados_validos = ['pendiente','en_proceso','completado','cancelado'];
    $nuevo_estado    = $_POST['estado'] ?? '';
    $pedido_id       = intval($_POST['pedido_id'] ?? 0);
    if ($pedido_id && in_array($nuevo_estado, $estados_validos)) {
        try {
            $db->prepare("UPDATE pedidos SET estado=? WHERE id=?")->execute([$nuevo_estado, $pedido_id]);
            logAudit('CAMBIAR_ESTADO_PEDIDO','pedidos',$pedido_id);
            setFlashMessage('success','Estado actualizado.');
        } catch (Exception $e) { setFlashMessage('danger','Error al actualizar.'); }
    }
    redirect('/admin/pedidos.php');
}

// ── FILTROS ──────────────────────────────────────────────────
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha  = $_GET['fecha']  ?? '';
$busqueda      = $_GET['q']      ?? '';

$where  = ["1=1"];
$params = [];
if ($filtro_estado) { $where[] = "p.estado = ?"; $params[] = $filtro_estado; }
if ($filtro_fecha)  { $where[] = "DATE(p.created_at) = ?"; $params[] = $filtro_fecha; }
if ($busqueda) {
    $where[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR c.nombre LIKE ?)";
    $params  = array_merge($params, ["%$busqueda%","%$busqueda%","%$busqueda%"]);
}

// ── DATOS ────────────────────────────────────────────────────
try {
    $stmt = $db->prepare("
        SELECT p.id, p.estado, p.created_at, p.updated_at,
               u.nombre, u.apellido, u.email,
               c.nombre AS cafe_nombre, c.precio,
               f.nombre AS finca_nombre
        FROM pedidos p
        JOIN usuarios u ON u.id = p.usuario_id
        JOIN cafes    c ON c.id = p.cafe_id
        JOIN fincas   f ON f.id = c.finca_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.created_at DESC LIMIT 100");
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();
} catch (Exception $e) { $pedidos = []; }

// Resumen por estado
function safeCount(PDO $db, $sql, $p=[]) {
    try { $s=$db->prepare($sql);$s->execute($p);return(int)$s->fetchColumn(); } catch(Exception $e){return 0;}
}
$cnt = [
    'pendiente'  => safeCount($db,"SELECT COUNT(*) FROM pedidos WHERE estado='pendiente'"),
    'en_proceso' => safeCount($db,"SELECT COUNT(*) FROM pedidos WHERE estado='en_proceso'"),
    'completado' => safeCount($db,"SELECT COUNT(*) FROM pedidos WHERE estado='completado'"),
    'cancelado'  => safeCount($db,"SELECT COUNT(*) FROM pedidos WHERE estado='cancelado'"),
];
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
            <h2 class="mb-0">📦 Gestión de Pedidos</h2>
            <small class="text-muted"><?= count($pedidos) ?> pedidos encontrados</small>
        </div>
        <a href="../admin/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- KPIs de estado -->
    <div class="row g-3 mb-4">
        <?php
        $kpi_cfg = [
            'pendiente'  => ['⏳','Pendientes',  'warning'],
            'en_proceso' => ['🔄','En proceso',  'info'],
            'completado' => ['✅','Completados', 'success'],
            'cancelado'  => ['❌','Cancelados',  'secondary'],
        ];
        foreach ($kpi_cfg as $k => [$icon,$label,$color]): ?>
        <div class="col-6 col-md-3">
            <a href="?estado=<?= $k ?>" class="text-decoration-none">
                <div class="card card-coffee text-center py-3 border-<?= $color ?> <?= $filtro_estado===$k?'bg-'.$color.' text-white':'' ?>">
                    <div class="card-body p-2">
                        <div style="font-size:1.8rem;"><?= $icon ?></div>
                        <h3 class="<?= $filtro_estado===$k?'text-white':'text-'.$color ?> my-1"><?= $cnt[$k] ?></h3>
                        <small><?= $label ?></small>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filtros -->
    <div class="card card-coffee mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Buscar cliente / café</label>
                    <input type="text" name="q" class="form-control" value="<?= sanitize($busqueda) ?>" placeholder="Nombre o café…">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach (array_keys($kpi_cfg) as $e): ?>
                        <option <?= $filtro_estado===$e?'selected':'' ?>><?= $e ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= sanitize($filtro_fecha) ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-coffee flex-grow-1">Filtrar</button>
                    <a href="?" class="btn btn-outline-secondary">✕</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card card-coffee">
        <div class="card-body p-0">
            <?php if (empty($pedidos)): ?>
            <div class="text-center py-5 text-muted">
                <div style="font-size:3rem;">📭</div>
                <h5 class="mt-2">No hay pedidos <?= $filtro_estado ? "con estado '$filtro_estado'" : '' ?></h5>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Cliente</th><th>Café</th><th>Finca</th>
                            <th>Precio</th><th>Estado</th><th>Fecha</th><th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $badges = ['pendiente'=>'warning text-dark','en_proceso'=>'info','completado'=>'success','cancelado'=>'secondary'];
                    foreach ($pedidos as $p):
                        $b = $badges[$p['estado']] ?? 'secondary';
                    ?>
                    <tr>
                        <td><code>#<?= $p['id'] ?></code></td>
                        <td>
                            <strong><?= sanitize($p['nombre'].' '.$p['apellido']) ?></strong><br>
                            <small class="text-muted"><?= sanitize($p['email']) ?></small>
                        </td>
                        <td><?= sanitize($p['cafe_nombre']) ?></td>
                        <td class="small text-muted"><?= sanitize($p['finca_nombre']) ?></td>
                        <td>$<?= number_format($p['precio']) ?></td>
                        <td><span class="badge bg-<?= $b ?>"><?= ucfirst(str_replace('_',' ',$p['estado'])) ?></span></td>
                        <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="pedido_id"  value="<?= $p['id'] ?>">
                                <select name="estado" class="form-select form-select-sm" style="width:130px">
                                    <?php foreach (array_keys($kpi_cfg) as $e): ?>
                                    <option value="<?= $e ?>" <?= $p['estado']===$e?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$e)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-coffee btn-sm">✔</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>