<?php
// caficultor/dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('caficultor');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

function safeCount(PDO $db, string $sql, array $params = []): int {
    try { $s=$db->prepare($sql);$s->execute($params);return(int)$s->fetchColumn(); }
    catch(Exception $e){return 0;}
}

// Mis cafés registrados (el caficultor tiene una finca vinculada)
try {
    $stmt = $db->prepare("
        SELECT f.id, f.nombre AS finca_nombre, f.municipio, f.vereda, f.altitud
        FROM   fincas f WHERE f.usuario_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $finca = $stmt->fetch();
} catch(Exception $e) { $finca = null; }

$finca_id = $finca['id'] ?? 0;

$total_cafes   = $finca_id ? safeCount($db, "SELECT COUNT(*) FROM cafes WHERE finca_id = ?", [$finca_id]) : 0;
$total_pedidos = $finca_id ? safeCount($db, "
    SELECT COUNT(*) FROM pedidos p
    JOIN cafes c ON c.id = p.cafe_id WHERE c.finca_id = ?", [$finca_id]) : 0;
$valoraciones  = $finca_id ? safeCount($db, "
    SELECT COUNT(*) FROM valoraciones v
    JOIN cafes c ON c.id = v.cafe_id WHERE c.finca_id = ?", [$finca_id]) : 0;

// Promedio de puntuación
try {
    $stmt = $db->prepare("
        SELECT ROUND(AVG(v.puntaje), 1) AS promedio
        FROM   valoraciones v JOIN cafes c ON c.id = v.cafe_id
        WHERE  c.finca_id = ?");
    $stmt->execute([$finca_id]);
    $promedio = $stmt->fetchColumn() ?: '—';
} catch(Exception $e) { $promedio = '—'; }

// Mis cafés con sus estadísticas
try {
    $stmt = $db->prepare("
        SELECT c.id, c.nombre, c.variedad, c.proceso, c.activo,
               COUNT(DISTINCT p.id) AS pedidos,
               ROUND(AVG(v.puntaje),1) AS rating
        FROM   cafes c
        LEFT JOIN pedidos     p ON p.cafe_id = c.id
        LEFT JOIN valoraciones v ON v.cafe_id = c.id
        WHERE  c.finca_id = ?
        GROUP  BY c.id
        ORDER  BY pedidos DESC");
    $stmt->execute([$finca_id]);
    $mis_cafes = $stmt->fetchAll();
} catch(Exception $e) { $mis_cafes = []; }

// Últimas valoraciones recibidas
try {
    $stmt = $db->prepare("
        SELECT v.puntaje, v.comentario, v.created_at,
               u.nombre, u.apellido, c.nombre AS cafe_nombre
        FROM   valoraciones v
        JOIN   usuarios u ON u.id = v.usuario_id
        JOIN   cafes    c ON c.id = v.cafe_id
        WHERE  c.finca_id = ?
        ORDER  BY v.created_at DESC LIMIT 5");
    $stmt->execute([$finca_id]);
    $ultimas_val = $stmt->fetchAll();
} catch(Exception $e) { $ultimas_val = []; }

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Panel Caficultor 🌱</h2>
            <small class="text-muted">
                Bienvenido, <?= sanitize($_SESSION['user_name']) ?>
                <?php if ($finca): ?>
                 — Finca <strong><?= sanitize($finca['finca_nombre']) ?></strong>,
                   <?= sanitize($finca['municipio']) ?>
                   <?php if($finca['altitud']): ?>
                     (<?= (int)$finca['altitud'] ?> msnm)
                   <?php endif; ?>
                <?php endif; ?>
            </small>
        </div>
        <a href="../pages/profile.php" class="btn btn-outline-coffee btn-sm">⚙️ Mi Perfil</a>
    </div>

    <!-- Sin finca registrada -->
    <?php if (!$finca): ?>
    <div class="alert alert-warning">
        ⚠️ Aún no tienes una finca registrada. Contacta al administrador para vincular tu finca al sistema.
    </div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['icon'=>'☕','label'=>'Mis cafés',          'value'=>$total_cafes,  'color'=>'#6F4E37'],
            ['icon'=>'📦','label'=>'Total pedidos',      'value'=>$total_pedidos,'color'=>'#A67B5B'],
            ['icon'=>'⭐','label'=>'Valoraciones',       'value'=>$valoraciones, 'color'=>'#C8963E'],
            ['icon'=>'📊','label'=>'Puntaje promedio',   'value'=>$promedio,     'color'=>'#3D2914'],
        ];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:2rem;"><?= $k['icon'] ?></div>
                    <h2 style="color:<?= $k['color'] ?>;margin:4px 0;"><?= $k['value'] ?></h2>
                    <small class="text-muted"><?= $k['label'] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Mis cafés -->
        <div class="col-md-7">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">☕ Mis Cafés Registrados</h6>
                    <a href="../caficultor/mis_cafes.php" class="text-white small">Ver todos →</a>
                </div>
                <div class="card-body p-0">
                    <?php if ($mis_cafes): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Café</th><th>Variedad</th><th>Proceso</th><th>Pedidos</th><th>Rating</th><th>Estado</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($mis_cafes as $c): ?>
                            <tr>
                                <td><strong><?= sanitize($c['nombre']) ?></strong></td>
                                <td class="small"><?= sanitize($c['variedad'] ?? '—') ?></td>
                                <td class="small"><?= sanitize($c['proceso']  ?? '—') ?></td>
                                <td><?= (int)$c['pedidos'] ?></td>
                                <td>
                                    <?php if($c['rating']): ?>
                                        <span class="badge bg-warning text-dark">⭐ <?= $c['rating'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">Sin ratings</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $c['activo'] ? 'success' : 'secondary' ?>">
                                        <?= $c['activo'] ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4 text-muted">
                        <div style="font-size:2.5rem;">🌱</div>
                        <p class="mt-2 small">No tienes cafés registrados aún</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Panel lateral -->
        <div class="col-md-5">

            <!-- Últimas valoraciones -->
            <div class="card card-coffee mb-4">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">💬 Últimas Valoraciones</h6>
                </div>
                <div class="card-body">
                    <?php if ($ultimas_val): ?>
                    <?php foreach ($ultimas_val as $v): ?>
                    <div class="border-bottom pb-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <strong class="small"><?= sanitize($v['cafe_nombre']) ?></strong>
                            <span class="badge bg-warning text-dark">⭐ <?= $v['puntaje'] ?></span>
                        </div>
                        <?php if ($v['comentario']): ?>
                        <p class="small text-muted mb-1">"<?= sanitize($v['comentario']) ?>"</p>
                        <?php endif; ?>
                        <small class="text-muted">
                            — <?= sanitize($v['nombre']) ?>,
                            <?= date('d/m/Y', strtotime($v['created_at'])) ?>
                        </small>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small">Aún no hay valoraciones</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info finca -->
            <?php if ($finca): ?>
            <div class="card card-coffee mb-4">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🗺️ Mi Finca</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><th>Nombre</th><td><?= sanitize($finca['finca_nombre']) ?></td></tr>
                        <tr><th>Municipio</th><td><?= sanitize($finca['municipio']) ?></td></tr>
                        <tr><th>Vereda</th><td><?= sanitize($finca['vereda'] ?? '—') ?></td></tr>
                        <tr><th>Altitud</th><td><?= $finca['altitud'] ? (int)$finca['altitud'].' msnm' : '—' ?></td></tr>
                    </table>
                    <a href="../caficultor/mi_finca.php" class="btn btn-outline-coffee btn-sm w-100 mt-2">
                        Editar información
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Accesos rápidos -->
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">⚡ Accesos Rápidos</h6>
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="../caficultor/mis_cafes.php"    class="btn btn-coffee">☕ Mis Cafés</a>
                    <a href="../caficultor/estadisticas.php" class="btn btn-outline-coffee">📊 Estadísticas</a>
                    <a href="../caficultor/mi_finca.php"     class="btn btn-outline-coffee">🌱 Mi Finca</a>
                    <a href="../pages/profile.php"           class="btn btn-outline-coffee">👤 Mi Perfil</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>