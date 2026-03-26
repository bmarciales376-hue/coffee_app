<?php
// catador/dashboard_catador.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('catador');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

function scq(PDO $db, $sql, $p = []) {
    try { $s = $db->prepare($sql); $s->execute($p); return (int)$s->fetchColumn(); }
    catch (Exception $e) { return 0; }
}

// KPIs del catador
$total_catas    = scq($db, "SELECT COUNT(*) FROM valoraciones WHERE usuario_id = ?", [$user_id]);
$catas_hoy      = scq($db, "SELECT COUNT(*) FROM valoraciones WHERE usuario_id = ? AND DATE(created_at) = CURDATE()", [$user_id]);
$cafes_catados  = scq($db, "SELECT COUNT(DISTINCT cafe_id) FROM valoraciones WHERE usuario_id = ?", [$user_id]);
$cafes_total    = scq($db, "SELECT COUNT(*) FROM cafes WHERE activo = 1");
$cafes_pendientes = max(0, $cafes_total - $cafes_catados);

// Promedio de puntajes del catador
try {
    $stmt = $db->prepare("SELECT ROUND(AVG(puntaje), 1) FROM valoraciones WHERE usuario_id = ?");
    $stmt->execute([$user_id]);
    $promedio_propio = $stmt->fetchColumn() ?: '—';
} catch (Exception $e) { $promedio_propio = '—'; }

// Mis ultimas 5 catas
try {
    $stmt = $db->prepare("
        SELECT v.id, v.puntaje, v.comentario, v.created_at,
               c.nombre AS cafe_nombre, c.variedad, c.proceso, c.altitud,
               f.nombre AS finca_nombre, f.municipio
        FROM   valoraciones v
        JOIN   cafes    c ON c.id  = v.cafe_id
        JOIN   fincas   f ON f.id  = c.finca_id
        WHERE  v.usuario_id = ?
        ORDER  BY v.created_at DESC
        LIMIT  5");
    $stmt->execute([$user_id]);
    $ultimas_catas = $stmt->fetchAll();
} catch (Exception $e) { $ultimas_catas = []; }

// Cafes sin catar (pendientes para el catador)
try {
    $stmt = $db->prepare("
        SELECT c.id, c.nombre, c.variedad, c.proceso, c.altitud, c.perfil_sensorial,
               f.nombre AS finca_nombre, f.municipio
        FROM   cafes c
        JOIN   fincas f ON f.id = c.finca_id
        WHERE  c.activo = 1
          AND  c.id NOT IN (
              SELECT cafe_id FROM valoraciones WHERE usuario_id = ?
          )
        ORDER  BY c.created_at DESC
        LIMIT  6");
    $stmt->execute([$user_id]);
    $cafes_sin_catar = $stmt->fetchAll();
} catch (Exception $e) { $cafes_sin_catar = []; }

// Top 5 cafes mejor calificados (promedio global de catadores)
try {
    $stmt = $db->query("
        SELECT c.nombre, c.variedad, c.proceso,
               ROUND(AVG(v.puntaje), 1) AS promedio,
               COUNT(v.id) AS num_catas
        FROM   valoraciones v
        JOIN   cafes c ON c.id = v.cafe_id
        GROUP  BY c.id
        HAVING num_catas >= 1
        ORDER  BY promedio DESC
        LIMIT  5");
    $top_cafes = $stmt->fetchAll();
} catch (Exception $e) { $top_cafes = []; }

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Panel Catador &#9749;</h2>
            <small class="text-muted">Bienvenido, <?= sanitize($_SESSION['user_name']) ?> &mdash; Experto en cata sensorial</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../catador/nueva_cata.php" class="btn btn-coffee btn-sm">+ Nueva Cata</a>
            <a href="../pages/profile.php" class="btn btn-outline-coffee btn-sm">Mi Perfil</a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['&#9749;', 'Catas realizadas',   $total_catas,      '#6F4E37'],
            ['&#9733;', 'Puntaje promedio',    $promedio_propio,  '#C8963E'],
            ['&#128215;', 'Cafes catados',     $cafes_catados,    '#8B5E3C'],
            ['&#128203;', 'Pendientes de cata', $cafes_pendientes, '#3D2914'],
        ];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.9rem;"><?= $k[0] ?></div>
                    <h2 style="color:<?= $k[3] ?>;margin:4px 0;"><?= $k[2] ?></h2>
                    <small class="text-muted"><?= $k[1] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Cafes pendientes de catar -->
        <div class="col-md-8">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">&#128203; Cafes Pendientes de Cata</h6>
                    <a href="../catador/nueva_cata.php" class="btn btn-sm btn-light">+ Nueva cata</a>
                </div>
                <div class="card-body">
                    <?php if (empty($cafes_sin_catar)): ?>
                    <div class="text-center py-4 text-muted">
                        <div style="font-size:3rem;">&#9989;</div>
                        <h5 class="mt-2">Todos los cafes han sido catados</h5>
                        <p class="small">Excelente trabajo. No hay cafes pendientes.</p>
                    </div>
                    <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($cafes_sin_catar as $cafe):
                            $ps = json_decode($cafe['perfil_sensorial'] ?? '{}', true) ?: [];
                        ?>
                        <div class="col-md-6">
                            <div class="card card-coffee h-100" style="border-left: 3px solid #8B5E3C;">
                                <div class="card-body py-3 px-3">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <strong class="small"><?= sanitize($cafe['nombre']) ?></strong>
                                        <span class="badge bg-warning" style="font-size:0.68rem;">Sin catar</span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-coffee" style="font-size:0.68rem;"><?= sanitize($cafe['variedad'] ?? '') ?></span>
                                        <span class="badge bg-secondary" style="font-size:0.68rem;"><?= sanitize($cafe['proceso'] ?? '') ?></span>
                                        <span class="badge bg-light" style="font-size:0.68rem;color:#6F4E37;"><?= $cafe['altitud'] ?> m</span>
                                    </div>
                                    <p class="small text-muted mb-2">
                                        &#127807; <?= sanitize($cafe['finca_nombre']) ?>, <?= sanitize($cafe['municipio']) ?>
                                    </p>
                                    <!-- Mini barras sensoriales -->
                                    <?php if (!empty($ps)): ?>
                                    <div class="row g-1 mb-2">
                                        <?php foreach (['acidez','cuerpo','dulzor','amargor'] as $attr): ?>
                                        <div class="col-6">
                                            <div class="d-flex align-items-center gap-1">
                                                <small class="text-muted" style="width:44px;font-size:0.67rem;"><?= ucfirst($attr) ?></small>
                                                <div class="progress flex-grow-1" style="height:5px;">
                                                    <div class="progress-bar bg-coffee" style="width:<?= (($ps[$attr] ?? 5) * 10) ?>%"></div>
                                                </div>
                                                <small style="font-size:0.67rem;width:14px;"><?= $ps[$attr] ?? '—' ?></small>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                    <a href="../catador/nueva_cata.php?cafe_id=<?= $cafe['id'] ?>"
                                       class="btn btn-coffee btn-sm w-100">&#9733; Catar este cafe</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Panel lateral -->
        <div class="col-md-4">

            <!-- Mis ultimas catas -->
            <div class="card card-coffee mb-4">
                <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">&#9733; Mis Ultimas Catas</h6>
                    <a href="../catador/mis_catas.php" class="text-white small">Ver todas</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($ultimas_catas)): ?>
                    <p class="text-muted small p-3">Aun no has realizado ninguna cata.</p>
                    <?php else: ?>
                    <?php foreach ($ultimas_catas as $cata): ?>
                    <div class="px-3 py-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="small"><?= sanitize($cata['cafe_nombre']) ?></strong>
                            <span class="badge bg-warning"><?= $cata['puntaje'] ?>/10</span>
                        </div>
                        <small class="text-muted">
                            <?= sanitize($cata['variedad'] ?? '') ?> &bull; <?= sanitize($cata['proceso'] ?? '') ?><br>
                            <?= date('d/m/Y', strtotime($cata['created_at'])) ?>
                        </small>
                        <?php if ($cata['comentario']): ?>
                        <p class="small text-muted mb-0 mt-1" style="font-style:italic;">"<?= sanitize(substr($cata['comentario'], 0, 60)) ?>..."</p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top cafes globales -->
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">&#127942; Top Cafes por Rating</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($top_cafes)): ?>
                    <p class="text-muted small">Sin datos aun.</p>
                    <?php else: ?>
                    <?php foreach ($top_cafes as $i => $tc): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <span class="fw-bold" style="color:#6F4E37;"><?= $i+1 ?>.</span>
                            <span class="small ms-1"><?= sanitize($tc['nombre']) ?></span>
                            <span class="badge bg-coffee ms-1" style="font-size:0.65rem;"><?= sanitize($tc['variedad'] ?? '') ?></span>
                        </div>
                        <span class="badge bg-warning">&#9733; <?= $tc['promedio'] ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>