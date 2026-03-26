<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db = getDB();

function safeQuery(PDO $db, $sql, $params = []) {
    try { $s=$db->prepare($sql);$s->execute($params);return $s->fetchAll(); }
    catch(Exception $e){ return []; }
}
function safeVal(PDO $db, $sql, $params = []) {
    try { $s=$db->prepare($sql);$s->execute($params);return $s->fetchColumn(); }
    catch(Exception $e){ return 0; }
}

// ── DATOS PARA GRÁFICOS ──────────────────────────────────────

// Pedidos últimos 7 días
$pedidos_dias = safeQuery($db,"
    SELECT DATE(created_at) AS dia, COUNT(*) AS total
    FROM pedidos WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY dia ORDER BY dia");

// Ventas por café (top 10)
$top_cafes = safeQuery($db,"
    SELECT c.nombre, COUNT(p.id) AS pedidos, SUM(c.precio) AS ingresos
    FROM pedidos p JOIN cafes c ON c.id=p.cafe_id
    GROUP BY c.id, c.nombre ORDER BY pedidos DESC LIMIT 10");

// Distribución de procesos
$procesos_dist = safeQuery($db,"
    SELECT proceso, COUNT(*) AS total FROM cafes WHERE activo=1 GROUP BY proceso");

// Usuarios nuevos por mes (últimos 6 meses)
$usuarios_mes = safeQuery($db,"
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS mes, COUNT(*) AS total
    FROM usuarios WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY mes ORDER BY mes");

// Valoraciones promedio por café (top 8)
$ratings_cafes = safeQuery($db,"
    SELECT c.nombre, ROUND(AVG(v.puntaje),1) AS promedio, COUNT(v.id) AS total
    FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id
    GROUP BY c.id HAVING total >= 1 ORDER BY promedio DESC LIMIT 8");

// KPIs globales
$kpi_ingresos   = safeVal($db,"SELECT COALESCE(SUM(c.precio),0) FROM pedidos p JOIN cafes c ON c.id=p.cafe_id WHERE p.estado='completado'");
$kpi_mes        = safeVal($db,"SELECT COUNT(*) FROM pedidos WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())");
$kpi_rating_avg = safeVal($db,"SELECT ROUND(AVG(puntaje),1) FROM valoraciones") ?: 0;
$kpi_clientes   = safeVal($db,"SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre='cliente' AND u.activo=1");

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">📊 Reportes y Analytics</h2>
            <small class="text-muted">Datos hasta <?= date('d/m/Y H:i') ?></small>
        </div>
        <a href="../admin/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- KPIs globales -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['💰','Ingresos totales','$'.number_format($kpi_ingresos),'#3D2914'],
            ['📦','Pedidos este mes', $kpi_mes,                       '#6F4E37'],
            ['⭐','Rating promedio',  $kpi_rating_avg.'/10',          '#C8963E'],
            ['👤','Clientes activos', $kpi_clientes,                  '#A67B5B'],
        ];
        foreach ($kpis as [$ico,$lab,$val,$col]): ?>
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

        <!-- Pedidos últimos 7 días -->
        <div class="col-md-8">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">📈 Pedidos — Últimos 7 días</h6>
                </div>
                <div class="card-body">
                    <canvas id="chartDias" height="120"></canvas>
                </div>
            </div>
        </div>

        <!-- Distribución procesos -->
        <div class="col-md-4">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🥧 Cafés por Proceso</h6>
                </div>
                <div class="card-body">
                    <canvas id="chartProcesos" height="200"></canvas>
                </div>
            </div>
        </div>

        <!-- Top cafés más pedidos -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🏆 Top Cafés Más Pedidos</h6>
                </div>
                <div class="card-body">
                    <canvas id="chartTopCafes" height="180"></canvas>
                </div>
            </div>
        </div>

        <!-- Valoraciones promedio por café -->
        <div class="col-md-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">⭐ Ratings Promedio por Café</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($ratings_cafes)): ?>
                    <div class="text-center py-4 text-muted">
                        <div style="font-size:2rem;">📭</div>
                        <p class="small mt-2">Sin valoraciones registradas aún</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($ratings_cafes as $r): ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= sanitize(substr($r['nombre'],0,28)) ?></span>
                            <strong>⭐ <?= $r['promedio'] ?> <span class="text-muted">(<?= $r['total'] ?>)</span></strong>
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

        <!-- Usuarios nuevos por mes -->
        <div class="col-12">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">👥 Nuevos Usuarios — Últimos 6 meses</h6>
                </div>
                <div class="card-body">
                    <canvas id="chartUsuarios" height="80"></canvas>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const COFFEE = '#6F4E37';
const LIGHT  = 'rgba(111,78,55,0.15)';

// Pedidos por día
new Chart(document.getElementById('chartDias'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($pedidos_dias,'dia')) ?>,
        datasets: [{
            label: 'Pedidos',
            data:  <?= json_encode(array_column($pedidos_dias,'total')) ?>,
            borderColor: COFFEE, backgroundColor: LIGHT,
            tension: 0.4, fill: true, pointRadius: 5
        }]
    },
    options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,ticks:{stepSize:1}}} }
});

// Procesos
new Chart(document.getElementById('chartProcesos'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($procesos_dist,'proceso')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($procesos_dist,'total')) ?>,
            backgroundColor: ['#6F4E37','#A67B5B','#C8963E','#3D2914','#8B5E3C']
        }]
    },
    options: { plugins:{legend:{position:'bottom'}} }
});

// Top cafés
new Chart(document.getElementById('chartTopCafes'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($top_cafes,'nombre')) ?>,
        datasets: [{
            label: 'Pedidos',
            data: <?= json_encode(array_column($top_cafes,'pedidos')) ?>,
            backgroundColor: COFFEE
        }]
    },
    options: {
        indexAxis: 'y',
        plugins:{legend:{display:false}},
        scales:{x:{beginAtZero:true,ticks:{stepSize:1}}}
    }
});

// Usuarios por mes
new Chart(document.getElementById('chartUsuarios'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($usuarios_mes,'mes')) ?>,
        datasets: [{
            label: 'Nuevos usuarios',
            data: <?= json_encode(array_column($usuarios_mes,'total')) ?>,
            backgroundColor: '#A67B5B'
        }]
    },
    options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true,ticks:{stepSize:1}}} }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>