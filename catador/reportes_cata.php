<?php
// catador/reportes_cata.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('catador');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

function scq2(PDO $db, $sql, $p = []) {
    try { $s=$db->prepare($sql);$s->execute($p);return $s->fetchAll(); }
    catch (Exception $e){ return []; }
}
function scv(PDO $db, $sql, $p = []) {
    try { $s=$db->prepare($sql);$s->execute($p);return $s->fetchColumn(); }
    catch (Exception $e){ return 0; }
}

// Mis puntajes por cafe
$mis_puntajes = scq2($db,"
    SELECT c.nombre, c.variedad, c.proceso, v.puntaje, v.created_at
    FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id
    WHERE v.usuario_id = ? ORDER BY v.puntaje DESC", [$user_id]);

// Comparativa: mi puntaje vs promedio global por cafe
$comparativa = scq2($db,"
    SELECT c.nombre, c.variedad,
           v_mio.puntaje AS mi_puntaje,
           ROUND(AVG(v_global.puntaje),1) AS promedio_global,
           COUNT(v_global.id) AS total_catadores
    FROM valoraciones v_mio
    JOIN cafes c ON c.id=v_mio.cafe_id
    JOIN valoraciones v_global ON v_global.cafe_id=v_mio.cafe_id
    WHERE v_mio.usuario_id = ?
    GROUP BY c.id, v_mio.puntaje
    ORDER BY mi_puntaje DESC", [$user_id]);

// Distribucion de mis puntajes por rango
$dist_rangos = [
    '9-10 (Excelente)'  => scv($db,"SELECT COUNT(*) FROM valoraciones WHERE usuario_id=? AND puntaje>=9",[$user_id]),
    '7-8 (Muy bueno)'   => scv($db,"SELECT COUNT(*) FROM valoraciones WHERE usuario_id=? AND puntaje BETWEEN 7 AND 8",[$user_id]),
    '5-6 (Bueno)'       => scv($db,"SELECT COUNT(*) FROM valoraciones WHERE usuario_id=? AND puntaje BETWEEN 5 AND 6",[$user_id]),
    '1-4 (Bajo)'        => scv($db,"SELECT COUNT(*) FROM valoraciones WHERE usuario_id=? AND puntaje<=4",[$user_id]),
];

// Puntajes por proceso
$por_proceso = scq2($db,"
    SELECT c.proceso, ROUND(AVG(v.puntaje),1) AS promedio, COUNT(*) AS total
    FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id
    WHERE v.usuario_id=?
    GROUP BY c.proceso ORDER BY promedio DESC", [$user_id]);

// Puntajes por variedad
$por_variedad = scq2($db,"
    SELECT c.variedad, ROUND(AVG(v.puntaje),1) AS promedio, COUNT(*) AS total
    FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id
    WHERE v.usuario_id=?
    GROUP BY c.variedad ORDER BY promedio DESC", [$user_id]);

$total_catas = count($mis_puntajes);
$prom_general = $total_catas
    ? round(array_sum(array_column($mis_puntajes,'puntaje'))/$total_catas, 1) : 0;

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">&#128202; Reportes de Cata</h2>
            <small class="text-muted">Analisis de mis <?= $total_catas ?> evaluaciones</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../catador/dashboard_catador.php" class="btn btn-outline-coffee btn-sm">Dashboard</a>
            <a href="../catador/nueva_cata.php" class="btn btn-coffee btn-sm">+ Nueva Cata</a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [['&#9733;','Total catas',$total_catas,'#6F4E37'],
                 ['&#128202;','Mi promedio',$prom_general.'/10','#C8963E'],
                 ['&#9989;','Excelentes (9-10)',$dist_rangos['9-10 (Excelente)'],'#3a9b65'],
                 ['&#9749;','Procesos evaluados',count($por_proceso),'#8B5E3C']];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;"><?= $k[0] ?></div>
                    <h3 style="color:<?= $k[3] ?>;margin:4px 0;"><?= $k[2] ?></h3>
                    <small class="text-muted"><?= $k[1] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Distribucion de puntajes -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">&#127942; Distribucion de mis Puntajes</h6>
                </div>
                <div class="card-body">
                    <?php if (!$total_catas): ?>
                    <p class="text-muted small text-center py-4">Sin datos aun</p>
                    <?php else: ?>
                    <?php
                    $colores = ['#3a9b65','#e8a020','#3a9ab5','#c94040'];
                    $i = 0;
                    foreach ($dist_rangos as $rango => $cantidad):
                        $pct = $total_catas ? round($cantidad / $total_catas * 100) : 0;
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= $rango ?></span>
                            <span class="fw-bold"><?= $cantidad ?> catas (<?= $pct ?>%)</span>
                        </div>
                        <div class="progress" style="height:12px;">
                            <div class="progress-bar" style="width:<?= $pct ?>%;background-color:<?= $colores[$i] ?>;"></div>
                        </div>
                    </div>
                    <?php $i++; endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Por proceso y variedad -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">&#9878; Promedio por Proceso y Variedad</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($por_proceso) && empty($por_variedad)): ?>
                    <p class="text-muted small text-center py-4">Sin datos aun</p>
                    <?php else: ?>

                    <div class="small fw-bold mb-2 text-muted">Por Proceso</div>
                    <?php foreach ($por_proceso as $pp): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small"><?= sanitize($pp['proceso'] ?? 'Sin proceso') ?></span>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress" style="width:80px;height:7px;">
                                <div class="progress-bar bg-coffee" style="width:<?= ($pp['promedio']/10)*100 ?>%"></div>
                            </div>
                            <span class="badge bg-warning" style="font-size:0.7rem;">
                                &#9733; <?= $pp['promedio'] ?>
                            </span>
                            <span class="text-muted" style="font-size:0.7rem;">(<?= $pp['total'] ?>)</span>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (!empty($por_variedad)): ?>
                    <div class="small fw-bold mb-2 mt-3 text-muted">Por Variedad</div>
                    <?php foreach ($por_variedad as $pv): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small"><?= sanitize($pv['variedad'] ?? 'Sin variedad') ?></span>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress" style="width:80px;height:7px;">
                                <div class="progress-bar bg-coffee" style="width:<?= ($pv['promedio']/10)*100 ?>%"></div>
                            </div>
                            <span class="badge bg-warning" style="font-size:0.7rem;">
                                &#9733; <?= $pv['promedio'] ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Comparativa mi puntaje vs global -->
        <div class="col-12">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">&#128270; Mi Puntaje vs Promedio Global</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($comparativa)): ?>
                    <p class="text-muted small p-3">Aun no hay comparativas disponibles.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Cafe</th><th>Variedad</th>
                                    <th>Mi puntaje</th><th>Promedio global</th>
                                    <th>Diferencia</th><th>Catadores</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($comparativa as $c):
                                $diff = round($c['mi_puntaje'] - $c['promedio_global'], 1);
                                $diff_color = $diff > 0 ? '#3a9b65' : ($diff < 0 ? '#c94040' : '#9a7060');
                                $diff_str   = $diff > 0 ? '+' . $diff : (string)$diff;
                            ?>
                            <tr>
                                <td class="fw-bold small"><?= sanitize($c['nombre']) ?></td>
                                <td>
                                    <span class="badge bg-coffee" style="font-size:0.68rem;">
                                        <?= sanitize($c['variedad'] ?? '') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-warning">&#9733; <?= $c['mi_puntaje'] ?>/10</span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">&#9733; <?= $c['promedio_global'] ?>/10</span>
                                </td>
                                <td>
                                    <strong style="color:<?= $diff_color ?>;">
                                        <?= $diff_str ?>
                                    </strong>
                                </td>
                                <td class="text-muted small"><?= $c['total_catadores'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>