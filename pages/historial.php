<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAuth();
if ($_SESSION['user_role'] !== 'cliente') redirect('/cliente/dashboard_cliente.php');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];
$flash   = getFlashMessage();

// Guardar valoración
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $cafe_id  = intval($_POST['cafe_id']);
    $puntaje  = intval($_POST['puntaje']);
    $comentario = trim($_POST['comentario'] ?? '');
    if ($cafe_id && $puntaje >= 1 && $puntaje <= 10) {
        try {
            // Upsert valoración
            $chk = $db->prepare("SELECT id FROM valoraciones WHERE usuario_id=? AND cafe_id=?");
            $chk->execute([$user_id, $cafe_id]);
            if ($existing = $chk->fetch()) {
                $db->prepare("UPDATE valoraciones SET puntaje=?,comentario=? WHERE id=?")->execute([$puntaje,$comentario,$existing['id']]);
            } else {
                $db->prepare("INSERT INTO valoraciones (usuario_id,cafe_id,puntaje,comentario) VALUES (?,?,?,?)")->execute([$user_id,$cafe_id,$puntaje,$comentario]);
                // Sumar puntos de gamificación
                $db->prepare("UPDATE usuarios SET puntos_gamificacion=puntos_gamificacion+50 WHERE id=?")->execute([$user_id]);
            }
            logAudit('CLIENTE_VALORAR','valoraciones',$cafe_id);
            setFlashMessage('success','¡Valoración guardada! +50 puntos 🎉');
        } catch(Exception $e){ setFlashMessage('danger','Error al guardar valoración.'); }
    }
    redirect('/pages/historial.php');
}

// Historial de pedidos
try {
    $stmt = $db->prepare("
        SELECT p.id, p.estado, p.created_at,
               c.nombre AS cafe_nombre, c.variedad, c.proceso, c.precio, c.id AS cafe_id,
               f.nombre AS finca_nombre,
               v.puntaje AS mi_rating, v.comentario AS mi_comentario
        FROM pedidos p
        JOIN cafes c ON c.id=p.cafe_id
        JOIN fincas f ON f.id=c.finca_id
        LEFT JOIN valoraciones v ON v.cafe_id=c.id AND v.usuario_id=?
        WHERE p.usuario_id=?
        ORDER BY p.created_at DESC");
    $stmt->execute([$user_id,$user_id]);
    $pedidos = $stmt->fetchAll();
} catch(Exception $e){ $pedidos=[]; }

// Mis valoraciones (incluso sin pedido)
try {
    $stmt = $db->prepare("
        SELECT v.*, c.nombre AS cafe_nombre, f.nombre AS finca_nombre
        FROM valoraciones v
        JOIN cafes c ON c.id=v.cafe_id
        JOIN fincas f ON f.id=c.finca_id
        WHERE v.usuario_id=? ORDER BY v.created_at DESC");
    $stmt->execute([$user_id]);
    $valoraciones = $stmt->fetchAll();
} catch(Exception $e){ $valoraciones=[]; }

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">📜 Mi Historial</h2>
            <small class="text-muted">Todos tus pedidos y valoraciones</small>
        </div>
        <a href="dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- Resumen -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">☕</div>
                    <h3 class="text-coffee my-1"><?= count($pedidos) ?></h3>
                    <small class="text-muted">Pedidos totales</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">✅</div>
                    <h3 class="text-success my-1"><?= count(array_filter($pedidos,fn($p)=>$p['estado']==='completado')) ?></h3>
                    <small class="text-muted">Completados</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">⭐</div>
                    <h3 class="text-warning my-1"><?= count($valoraciones) ?></h3>
                    <small class="text-muted">Catas realizadas</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">💰</div>
                    <h3 class="text-coffee my-1">
                        $<?= number_format(array_sum(array_map(fn($p)=>$p['precio']??0, array_filter($pedidos,fn($p)=>$p['estado']==='completado')))) ?>
                    </h3>
                    <small class="text-muted">Gastado en café</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="histTabs">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPedidos">
                📦 Pedidos (<?= count($pedidos) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabValoraciones">
                ⭐ Mis Catas (<?= count($valoraciones) ?>)
            </button>
        </li>
    </ul>

    <div class="tab-content">

        <!-- TAB PEDIDOS -->
        <div class="tab-pane fade show active" id="tabPedidos">
            <?php if (empty($pedidos)): ?>
            <div class="text-center py-5 text-muted">
                <div style="font-size:3rem;">☕</div>
                <h5 class="mt-2">Aún no has hecho pedidos</h5>
                <a href="menu.php" class="btn btn-coffee mt-2">Ver el menú</a>
            </div>
            <?php else: ?>
            <div class="row g-3">
            <?php
            $badge_cfg = ['pendiente'=>'warning text-dark','en_proceso'=>'info','completado'=>'success','cancelado'=>'secondary'];
            foreach($pedidos as $p):
                $b = $badge_cfg[$p['estado']] ?? 'secondary';
            ?>
            <div class="col-md-6">
                <div class="card card-coffee h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <code>#<?= $p['id'] ?></code>
                            <span class="ms-2 small text-muted"><?= date('d/m/Y H:i',strtotime($p['created_at'])) ?></span>
                        </div>
                        <span class="badge bg-<?= $b ?>"><?= ucfirst(str_replace('_',' ',$p['estado'])) ?></span>
                    </div>
                    <div class="card-body">
                        <h6 class="mb-1"><?= sanitize($p['cafe_nombre']) ?></h6>
                        <p class="small text-muted mb-2">
                            🌿 <?= sanitize($p['finca_nombre']) ?>
                            <span class="ms-2 badge bg-coffee small"><?= sanitize($p['variedad']??'') ?></span>
                            <span class="badge bg-secondary small"><?= sanitize($p['proceso']??'') ?></span>
                        </p>
                        <p class="fw-bold text-coffee mb-2">$<?= number_format($p['precio']??0) ?></p>

                        <!-- Mi valoración actual -->
                        <?php if ($p['mi_rating']): ?>
                        <div class="alert alert-light py-2 px-3 mb-2">
                            <small>Tu cata: <strong class="text-warning">⭐ <?= $p['mi_rating'] ?>/10</strong>
                            <?= $p['mi_comentario'] ? ' — "'.$p['mi_comentario'].'"' : '' ?></small>
                        </div>
                        <?php endif; ?>

                        <!-- Botón valorar si completado -->
                        <?php if ($p['estado'] === 'completado'): ?>
                        <button class="btn btn-outline-warning btn-sm w-100"
                            onclick="abrirValorar(<?= $p['cafe_id'] ?>, '<?= addslashes(sanitize($p['cafe_nombre'])) ?>', <?= $p['mi_rating']??0 ?>, '<?= addslashes(sanitize($p['mi_comentario']??'')) ?>')">
                            <?= $p['mi_rating'] ? '✏️ Editar cata' : '⭐ Calificar café' ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB VALORACIONES -->
        <div class="tab-pane fade" id="tabValoraciones">
            <?php if (empty($valoraciones)): ?>
            <div class="text-center py-5 text-muted">
                <div style="font-size:3rem;">⭐</div>
                <h5 class="mt-2">Aún no has hecho catas</h5>
                <p class="small">Después de recibir un pedido, podrás calificar el café.</p>
            </div>
            <?php else: ?>
            <div class="row g-3">
            <?php foreach($valoraciones as $v): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-coffee h-100">
                    <div class="card-header d-flex justify-content-between">
                        <strong class="small"><?= sanitize($v['cafe_nombre']) ?></strong>
                        <span class="badge bg-warning text-dark">⭐ <?= $v['puntaje'] ?>/10</span>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-1">🌿 <?= sanitize($v['finca_nombre']) ?></p>
                        <?php if ($v['comentario']): ?>
                        <blockquote class="border-start border-3 ps-2 mb-2">
                            <p class="small mb-0">"<?= sanitize($v['comentario']) ?>"</p>
                        </blockquote>
                        <?php endif; ?>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-warning" style="width:<?= $v['puntaje']*10 ?>%"></div>
                        </div>
                        <small class="text-muted d-block mt-1"><?= date('d/m/Y',strtotime($v['created_at'])) ?></small>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-outline-coffee btn-sm w-100"
                            onclick="abrirValorar(<?= $v['cafe_id'] ?>, '<?= addslashes(sanitize($v['cafe_nombre'])) ?>', <?= $v['puntaje'] ?>, '<?= addslashes(sanitize($v['comentario']??'')) ?>')">
                            ✏️ Editar
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Valorar -->
<div class="modal fade" id="modalValorar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">⭐ Calificar: <span id="modalCafeNombre"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="cafe_id"    id="valorarCafeId">
                    <div class="mb-4 text-center">
                        <label class="form-label fw-bold d-block mb-2">Puntaje (1-10)</label>
                        <div class="d-flex justify-content-center align-items-center gap-3">
                            <input type="range" name="puntaje" id="puntajeSlider" min="1" max="10" value="8"
                                   class="form-range" style="width:200px"
                                   oninput="document.getElementById('puntajeVal').textContent=this.value">
                            <span id="puntajeVal" class="badge bg-warning text-dark fs-5">8</span>
                        </div>
                        <div class="mt-2" id="estrellasMostrar">⭐⭐⭐⭐</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Comentario (opcional)</label>
                        <textarea name="comentario" id="valorarComentario" class="form-control" rows="3"
                                  placeholder="¿Qué te pareció este café?"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-coffee">Guardar cata</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirValorar(cafeId, cafeNombre, rating, comentario) {
    document.getElementById('valorarCafeId').value   = cafeId;
    document.getElementById('modalCafeNombre').textContent = cafeNombre;
    document.getElementById('puntajeSlider').value   = rating || 8;
    document.getElementById('puntajeVal').textContent = rating || 8;
    document.getElementById('valorarComentario').value = comentario || '';
    actualizarEstrellas(rating || 8);
    new bootstrap.Modal(document.getElementById('modalValorar')).show();
}

document.getElementById('puntajeSlider').addEventListener('input', function() {
    actualizarEstrellas(this.value);
});

function actualizarEstrellas(v) {
    const map = {1:'☆☆☆☆☆',2:'⭐☆☆☆☆',3:'⭐☆☆☆☆',4:'⭐⭐☆☆☆',5:'⭐⭐☆☆☆',
                 6:'⭐⭐⭐☆☆',7:'⭐⭐⭐☆☆',8:'⭐⭐⭐⭐☆',9:'⭐⭐⭐⭐☆',10:'⭐⭐⭐⭐⭐'};
    document.getElementById('estrellasMostrar').textContent = map[v]||'⭐⭐⭐⭐';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>