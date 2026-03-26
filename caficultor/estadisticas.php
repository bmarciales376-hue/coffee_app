<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('caficultor');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $db->prepare("SELECT id, nombre, municipio FROM fincas WHERE usuario_id=? LIMIT 1");
    $stmt->execute([$user_id]);
    $finca = $stmt->fetch();
} catch(Exception $e){ $finca=null; }

$finca_id = $finca['id'] ?? 0;

function safe(PDO $db,$sql,$p=[]){ try{$s=$db->prepare($sql);$s->execute($p);return $s->fetchAll();}catch(Exception $e){return[];} }
function safeVal(PDO $db,$sql,$p=[]){ try{$s=$db->prepare($sql);$s->execute($p);return $s->fetchColumn();}catch(Exception $e){return 0;} }

// Pedidos por café
$pedidos_cafe = safe($db,"
    SELECT c.nombre, COUNT(p.id) AS total
    FROM cafes c LEFT JOIN pedidos p ON p.cafe_id=c.id
    WHERE c.finca_id=? GROUP BY c.id ORDER BY total DESC", [$finca_id]);

// Rating por café
$rating_cafe = safe($db,"
    SELECT c.nombre, ROUND(AVG(v.puntaje),1) AS promedio, COUNT(v.id) AS num
    FROM cafes c LEFT JOIN valoraciones v ON v.cafe_id=c.id
    WHERE c.finca_id=? GROUP BY c.id HAVING promedio IS NOT NULL ORDER BY promedio DESC", [$finca_id]);

// Pedidos por mes (últimos 6)
$pedidos_mes = safe($db,"
    SELECT DATE_FORMAT(p.created_at,'%Y-%m') AS mes, COUNT(*) AS total
    FROM pedidos p JOIN cafes c ON c.id=p.cafe_id
    WHERE c.finca_id=? AND p.created_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH)
    GROUP BY mes ORDER BY mes", [$finca_id]);

// Distribución proceso
$dist_proceso = safe($db,"SELECT proceso, COUNT(*) AS total FROM cafes WHERE finca_id=? AND activo=1 GROUP BY proceso", [$finca_id]);

// Valoraciones recientes (todas)
$val_recientes = safe($db,"
    SELECT v.puntaje, v.comentario, v.created_at, u.nombre, c.nombre AS cafe_nombre
    FROM valoraciones v JOIN usuarios u ON u.id=v.usuario_id JOIN cafes c ON c.id=v.cafe_id
    WHERE c.finca_id=? ORDER BY v.created_at DESC LIMIT 10", [$finca_id]);

// KPIs
$total_pedidos = safeVal($db,"SELECT COUNT(*) FROM pedidos p JOIN cafes c ON c.id=p.cafe_id WHERE c.finca_id=?",[$finca_id]);
$ingresos      = safeVal($db,"SELECT COALESCE(SUM(c.precio),0) FROM pedidos p JOIN cafes c ON c.id=p.cafe_id WHERE c.finca_id=? AND p.estado='completado'",[$finca_id]);
$rating_gral   = safeVal($db,"SELECT ROUND(AVG(v.puntaje),1) FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id WHERE c.finca_id=?",[$finca_id]) ?: '—';
$total_cafes   = safeVal($db,"SELECT COUNT(*) FROM cafes WHERE finca_id=? AND activo=1",[$finca_id]);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">📊 Mis Estadísticas</h2>
            <small class="text-muted"><?= $finca ? sanitize($finca['nombre']).' · '.sanitize($finca['municipio']) : 'Sin finca asignada' ?></small>
        </div>
        <a href="../caficultor/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <?php if (!$finca_id): ?>
    <div class="alert alert-warning">⚠️ No tienes finca registrada. Contacta al administrador.</div>
    <?php else: ?>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['☕','Cafés activos',     $total_cafes,   '#6F4E37'],
            ['📦','Total pedidos',     $total_pedidos, '#A67B5B'],
            ['💰','Ingresos aprox.',   '$'.number_format($ingresos), '#3D2914'],
            ['⭐','Rating promedio',   $rating_gral,   '#C8963E'],
        ];
        foreach($kpis as [$ico,$lab,$val,$col]): ?>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;"><?= $ico ?></div>
                    <h3 style="color:<?= $col ?>;margin:4px 0;"><?= $val ?></h3>
                    <small class="text-muted"><?= $lab ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Pedidos por café -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">📦 Pedidos por Café</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($pedidos_cafe)): ?>
                    <p class="text-muted small text-center py-4">Sin pedidos aún</p>
                    <?php else: ?>
                    <canvas id="chartPedidosCafe" height="200"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Distribución de procesos -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🥧 Mis Cafés por Proceso</h6>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <?php if (empty($dist_proceso)): ?>
                    <p class="text-muted small">Sin datos</p>
                    <?php else: ?>
                    <canvas id="chartProcesos" height="200"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pedidos por mes -->
        <div class="col-md-7">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">📈 Pedidos por Mes (últimos 6)</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($pedidos_mes)): ?>
                    <p class="text-muted small text-center py-4">Sin pedidos registrados</p>
                    <?php else: ?>
                    <canvas id="chartMes" height="150"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Rating por café -->
        <div class="col-md-5">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">⭐ Rating por Café</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($rating_cafe)): ?>
                    <p class="text-muted small text-center py-4">Sin valoraciones aún</p>
                    <?php else: ?>
                    <?php foreach($rating_cafe as $r): ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= sanitize(substr($r['nombre'],0,24)) ?></span>
                            <strong>⭐ <?= $r['promedio'] ?> <span class="text-muted">(<?= $r['num'] ?>)</span></strong>
                        </div>
                        <div class="progress" style="height:8px;">
                            <div class="progress-bar bg-warning" style="width:<?= ($r['promedio']/10)*100 ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Valoraciones recientes -->
        <div class="col-12">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">💬 Valoraciones Recientes</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($val_recientes)): ?>
                    <p class="text-muted small p-3">Aún no hay valoraciones de tus cafés.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Café</th><th>Cliente</th><th>Puntaje</th><th>Comentario</th><th>Fecha</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach($val_recientes as $v): ?>
                            <tr>
                                <td class="small fw-bold"><?= sanitize($v['cafe_nombre']) ?></td>
                                <td class="small"><?= sanitize($v['nombre']) ?></td>
                                <td><span class="badge bg-warning text-dark">⭐ <?= $v['puntaje'] ?></span></td>
                                <td class="small text-muted"><?= $v['comentario']?sanitize(substr($v['comentario'],0,60)).'…':'—' ?></td>
                                <td class="small text-muted"><?= date('d/m/Y',strtotime($v['created_at'])) ?></td>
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
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const CAFE_COLOR = '#6F4E37';

<?php if (!empty($pedidos_cafe)): ?>
new Chart(document.getElementById('chartPedidosCafe'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($pedidos_cafe,'nombre')) ?>,
        datasets: [{ label: 'Pedidos', data: <?= json_encode(array_column($pedidos_cafe,'total')) ?>, backgroundColor: CAFE_COLOR }]
    },
    options: { indexAxis:'y', plugins:{legend:{display:false}}, scales:{x:{beginAtZero:true,ticks:{stepSize:1}}} }
});
<?php endif; ?>

<?php if (!empty($dist_proceso)): ?>
new Chart(document.getElementById('chartProcesos'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($dist_proceso,'proceso')) ?>,
        datasets: [{ data: <?= json_encode(array_column($dist_proceso,'total')) ?>, backgroundColor: ['#6F4E37','#A67B5B','#C8963E','#3D2914'] }]
    },
    options: { plugins:{legend:{position:'bottom'}} }
});
<?php endif; ?>

<?php if (!empty($pedidos_mes)): ?>
new Chart(document.getElementById('chartMes'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($pedidos_mes,'mes')) ?>,
        datasets: [{ label:'Pedidos', data: <?= json_encode(array_column($pedidos_mes,'total')) ?>, borderColor: CAFE_COLOR, backgroundColor:'rgba(111,78,55,0.15)', tension:0.4, fill:true }]
    },
    options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>