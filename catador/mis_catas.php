<?php
// catador/mis_catas.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('catador');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];
$flash   = getFlashMessage();

// Eliminar cata
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    if ($_POST['accion'] === 'eliminar') {
        $vid = intval($_POST['val_id']);
        try {
            // Solo puede eliminar sus propias catas
            $stmt = $db->prepare("DELETE FROM valoraciones WHERE id = ? AND usuario_id = ?");
            $stmt->execute([$vid, $user_id]);
            logAudit('CATADOR_ELIMINAR_CATA', 'valoraciones', $vid);
            setFlashMessage('success', 'Cata eliminada.');
        } catch (Exception $e) { setFlashMessage('danger', 'Error al eliminar.'); }
    }
    redirect('/catador/mis_catas.php');
}

// Filtros
$filtro_cafe = $_GET['cafe'] ?? '';
$filtro_pts  = $_GET['pts']  ?? '';
$busqueda    = $_GET['q']    ?? '';

$where  = ["v.usuario_id = ?"];
$params = [$user_id];

if ($filtro_cafe) { $where[] = "v.cafe_id = ?"; $params[] = $filtro_cafe; }
if ($filtro_pts)  { $where[] = "v.puntaje = ?"; $params[] = $filtro_pts; }
if ($busqueda) {
    $where[] = "(c.nombre LIKE ? OR c.variedad LIKE ? OR v.comentario LIKE ?)";
    $params[] = "%$busqueda%"; $params[] = "%$busqueda%"; $params[] = "%$busqueda%";
}

try {
    $stmt = $db->prepare("
        SELECT v.id, v.puntaje, v.comentario, v.created_at,
               c.id AS cafe_id, c.nombre AS cafe_nombre, c.variedad, c.proceso, c.altitud,
               f.nombre AS finca_nombre, f.municipio
        FROM   valoraciones v
        JOIN   cafes    c ON c.id  = v.cafe_id
        JOIN   fincas   f ON f.id  = c.finca_id
        WHERE  " . implode(' AND ', $where) . "
        ORDER  BY v.created_at DESC");
    $stmt->execute($params);
    $catas = $stmt->fetchAll();
} catch (Exception $e) { $catas = []; }

// Para el filtro de cafes
try {
    $cafes_list = $db->query("SELECT id, nombre FROM cafes WHERE activo=1 ORDER BY nombre")->fetchAll();
} catch (Exception $e) { $cafes_list = []; }

// Stats rapidas
$total = count($catas);
$prom  = $total ? round(array_sum(array_column($catas, 'puntaje')) / $total, 1) : 0;

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">&#9733; Mis Catas</h2>
            <small class="text-muted"><?= $total ?> catas registradas &bull; Promedio <?= $prom ?>/10</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../catador/dashboard_catador.php" class="btn btn-outline-coffee btn-sm">Dashboard</a>
            <a href="../catador/nueva_cata.php" class="btn btn-coffee btn-sm">+ Nueva Cata</a>
        </div>
    </div>

    <!-- KPIs rapidos -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">&#9733;</div>
                    <h3 style="color:#6F4E37;margin:4px 0;"><?= $total ?></h3>
                    <small class="text-muted">Total catas</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">&#128202;</div>
                    <h3 style="color:#C8963E;margin:4px 0;"><?= $prom ?></h3>
                    <small class="text-muted">Promedio</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">&#127942;</div>
                    <h3 style="color:#3a9b65;margin:4px 0;">
                        <?= count(array_filter($catas, function($c){ return $c['puntaje'] >= 9; })) ?>
                    </h3>
                    <small class="text-muted">Puntaje 9-10</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;">&#128221;</div>
                    <h3 style="color:#8B5E3C;margin:4px 0;">
                        <?= count(array_filter($catas, function($c){ return !empty($c['comentario']); })) ?>
                    </h3>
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
                    <label class="form-label small">Buscar</label>
                    <input type="text" name="q" class="form-control"
                           value="<?= sanitize($busqueda) ?>" placeholder="Cafe, variedad, comentario...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Cafe</label>
                    <select name="cafe" class="form-select">
                        <option value="">Todos</option>
                        <?php foreach ($cafes_list as $ca): ?>
                        <option value="<?= $ca['id'] ?>" <?= $filtro_cafe == $ca['id'] ? 'selected' : '' ?>>
                            <?= sanitize($ca['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Puntaje</label>
                    <select name="pts" class="form-select">
                        <option value="">Todos</option>
                        <?php for ($i = 10; $i >= 1; $i--): ?>
                        <option <?= $filtro_pts == $i ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-coffee flex-grow-1">Filtrar</button>
                    <a href="mis_catas.php" class="btn btn-outline-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de catas -->
    <?php if (empty($catas)): ?>
    <div class="text-center py-5 text-muted">
        <div style="font-size:3rem;">&#9734;</div>
        <h5 class="mt-2">No hay catas con estos filtros</h5>
        <a href="../catador/nueva_cata.php" class="btn btn-coffee mt-3">+ Registrar primera cata</a>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($catas as $v):
            $color_badge = $v['puntaje'] >= 9 ? 'bg-success' : ($v['puntaje'] >= 7 ? 'bg-warning' : ($v['puntaje'] >= 5 ? 'bg-info' : 'bg-danger'));
            $estrellas   = str_repeat('&#9733;', (int)round($v['puntaje'] / 2)) . str_repeat('&#9734;', 5 - (int)round($v['puntaje'] / 2));
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="card card-coffee h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="small"><?= sanitize($v['cafe_nombre']) ?></strong>
                        <div class="small text-muted"><?= sanitize($v['finca_nombre']) ?>, <?= sanitize($v['municipio']) ?></div>
                    </div>
                    <span class="badge <?= $color_badge ?>" style="font-size:1rem;padding:6px 10px;">
                        <?= $v['puntaje'] ?>
                    </span>
                </div>
                <div class="card-body">
                    <!-- Estrellas visuales -->
                    <div class="mb-2" style="color:#e8a020;font-size:1.1rem;"><?= $estrellas ?></div>

                    <!-- Tags -->
                    <div class="mb-2">
                        <span class="badge bg-coffee" style="font-size:0.68rem;"><?= sanitize($v['variedad'] ?? '') ?></span>
                        <span class="badge bg-secondary" style="font-size:0.68rem;"><?= sanitize($v['proceso'] ?? '') ?></span>
                        <span class="badge bg-light" style="font-size:0.68rem;color:#6F4E37;"><?= $v['altitud'] ?? '—' ?> m</span>
                    </div>

                    <!-- Comentario -->
                    <?php if ($v['comentario']): ?>
                    <div class="border-start border-3 ps-2 mb-2" style="border-color:#8B5E3C!important;">
                        <p class="small mb-0" style="font-style:italic;color:#6a4a30;">
                            "<?= sanitize(substr($v['comentario'], 0, 120)) ?><?= strlen($v['comentario']) > 120 ? '...' : '' ?>"
                        </p>
                    </div>
                    <?php endif; ?>

                    <small class="text-muted">&#128197; <?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></small>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="../catador/nueva_cata.php?editar=<?= $v['id'] ?>"
                       class="btn btn-outline-coffee btn-sm flex-grow-1">
                        &#9998; Editar
                    </a>
                    <form method="POST" class="d-inline"
                          onsubmit="return confirm('Eliminar esta cata permanentemente?');">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        <input type="hidden" name="accion"     value="eliminar">
                        <input type="hidden" name="val_id"     value="<?= $v['id'] ?>">
                        <button class="btn btn-outline-danger btn-sm">&#128465;</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>