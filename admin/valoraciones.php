<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db    = getDB();
$flash = getFlashMessage();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    if ($_POST['accion'] === 'eliminar') {
        try {
            $db->prepare("DELETE FROM valoraciones WHERE id=?")->execute([$_POST['val_id']]);
            logAudit('ELIMINAR_VALORACION','valoraciones',$_POST['val_id']);
            setFlashMessage('success','Valoración eliminada.');
        } catch(Exception $e){ setFlashMessage('danger','Error.'); }
    }
    redirect('/admin/valoraciones.php');
}

$filtro_cafe = $_GET['cafe'] ?? '';
$filtro_pts  = $_GET['pts']  ?? '';
$where  = ["1=1"];
$params = [];
if ($filtro_cafe) { $where[]="v.cafe_id=?"; $params[]=$filtro_cafe; }
if ($filtro_pts)  { $where[]="v.puntaje=?"; $params[]=$filtro_pts;  }

try {
    $stmt = $db->prepare("
        SELECT v.*, u.nombre, u.apellido, c.nombre AS cafe_nombre, f.nombre AS finca_nombre
        FROM valoraciones v
        JOIN usuarios u ON u.id=v.usuario_id
        JOIN cafes c ON c.id=v.cafe_id
        JOIN fincas f ON f.id=c.finca_id
        WHERE ".implode(' AND ',$where)."
        ORDER BY v.created_at DESC LIMIT 100");
    $stmt->execute($params);
    $valoraciones = $stmt->fetchAll();
} catch(Exception $e){ $valoraciones = []; }

$cafes_list = $db->query("SELECT id, nombre FROM cafes WHERE activo=1 ORDER BY nombre")->fetchAll();

$total   = count($valoraciones);
$prom    = $total ? round(array_sum(array_column($valoraciones,'puntaje'))/$total,1) : 0;
$stars5  = count(array_filter($valoraciones,fn($v)=>$v['puntaje']>=9));
$csrf    = generateCSRFToken();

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
            <h2 class="mb-0">⭐ Valoraciones y Catas</h2>
            <small class="text-muted"><?= $total ?> reseñas · Promedio <?= $prom ?>/10</small>
        </div>
        <a href="../admin/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- Resumen rápido -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">⭐</div>
                    <h3 class="text-warning my-1"><?= $total ?></h3>
                    <small class="text-muted">Total valoraciones</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">📊</div>
                    <h3 style="color:#6F4E37" class="my-1"><?= $prom ?>/10</h3>
                    <small class="text-muted">Promedio general</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">🏆</div>
                    <h3 class="text-success my-1"><?= $stars5 ?></h3>
                    <small class="text-muted">Puntuación 9–10</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">💬</div>
                    <h3 class="text-info my-1"><?= count(array_filter($valoraciones,fn($v)=>!empty($v['comentario']))) ?></h3>
                    <small class="text-muted">Con comentario</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card card-coffee mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Café</label>
                    <select name="cafe" class="form-select">
                        <option value="">Todos los cafés</option>
                        <?php foreach ($cafes_list as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filtro_cafe==$c['id']?'selected':'' ?>>
                            <?= sanitize($c['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Puntaje exacto</label>
                    <select name="pts" class="form-select">
                        <option value="">Todos</option>
                        <?php for($i=10;$i>=1;$i--): ?>
                        <option <?= $filtro_pts==$i?'selected':'' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-coffee">Filtrar</button>
                    <a href="?" class="btn btn-outline-secondary">✕</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de valoraciones -->
    <div class="row g-3">
    <?php foreach ($valoraciones as $v):
        $estrellas = str_repeat('⭐', (int)round($v['puntaje']/2));
        $colorBg   = $v['puntaje'] >= 8 ? 'border-success' : ($v['puntaje'] >= 5 ? '' : 'border-danger');
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card card-coffee h-100 <?= $colorBg ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold small"><?= sanitize($v['cafe_nombre']) ?></span>
                <span class="badge bg-warning text-dark"><?= $v['puntaje'] ?>/10</span>
            </div>
            <div class="card-body">
                <div class="mb-2" style="font-size:0.9rem;"><?= $estrellas ?></div>
                <?php if ($v['comentario']): ?>
                <blockquote class="blockquote-sm border-start border-3 ps-2 mb-2">
                    <p class="small mb-0 text-muted">"<?= sanitize($v['comentario']) ?>"</p>
                </blockquote>
                <?php endif; ?>
                <small class="text-muted">
                    👤 <?= sanitize($v['nombre'].' '.$v['apellido']) ?><br>
                    🌿 <?= sanitize($v['finca_nombre']) ?><br>
                    📅 <?= date('d/m/Y', strtotime($v['created_at'])) ?>
                </small>
            </div>
            <div class="card-footer">
                <form method="POST" onsubmit="return confirm('¿Eliminar esta valoración?')">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="accion"     value="eliminar">
                    <input type="hidden" name="val_id"     value="<?= $v['id'] ?>">
                    <button class="btn btn-outline-danger btn-sm w-100">🗑️ Eliminar</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($valoraciones)): ?>
    <div class="col-12 text-center py-5 text-muted">
        <div style="font-size:3rem;">📭</div>
        <h5 class="mt-2">No hay valoraciones con estos filtros</h5>
    </div>
    <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>