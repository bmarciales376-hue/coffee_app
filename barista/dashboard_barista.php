<?php
// barista/dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('barista');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

function safeCount(PDO $db, string $sql, array $params = []): int {
    try { $s=$db->prepare($sql);$s->execute($params);return(int)$s->fetchColumn(); }
    catch(Exception $e){return 0;}
}

// Estadísticas operativas
$pendientes   = safeCount($db, "SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'");
$en_proceso   = safeCount($db, "SELECT COUNT(*) FROM pedidos WHERE estado = 'en_proceso'");
$completados  = safeCount($db, "SELECT COUNT(*) FROM pedidos WHERE estado = 'completado' AND DATE(updated_at) = CURDATE()");
$total_hoy    = safeCount($db, "SELECT COUNT(*) FROM pedidos WHERE DATE(created_at) = CURDATE()");

// Cola de pedidos pendientes/en proceso
try {
    $stmt = $db->query("
        SELECT p.id, p.estado, p.created_at,
               u.nombre, u.apellido,
               c.nombre AS cafe_nombre, c.metodo_preparacion
        FROM   pedidos p
        JOIN   usuarios u ON u.id = p.usuario_id
        JOIN   cafes    c ON c.id = p.cafe_id
        WHERE  p.estado IN ('pendiente','en_proceso')
        ORDER  BY p.created_at ASC
        LIMIT  10");
    $cola_pedidos = $stmt->fetchAll();
} catch(Exception $e) { $cola_pedidos = []; }

// Top 5 cafés del día
try {
    $stmt = $db->query("
        SELECT c.nombre, COUNT(*) AS pedidos
        FROM   pedidos p JOIN cafes c ON c.id = p.cafe_id
        WHERE  DATE(p.created_at) = CURDATE()
        GROUP  BY c.id, c.nombre
        ORDER  BY pedidos DESC LIMIT 5");
    $top_cafes = $stmt->fetchAll();
} catch(Exception $e) { $top_cafes = []; }

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Panel Barista ☕</h2>
            <small class="text-muted">Hola, <?= sanitize($_SESSION['user_name']) ?> — <?= date('l d \d\e F, H:i') ?></small>
        </div>
        <a href="../pages/profile.php" class="btn btn-outline-coffee btn-sm">⚙️ Mi Perfil</a>
    </div>

    <!-- KPIs del turno -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['icon'=>'⏳','label'=>'Pendientes',     'value'=>$pendientes,  'color'=>'warning'],
            ['icon'=>'🔄','label'=>'En proceso',     'value'=>$en_proceso,  'color'=>'info'],
            ['icon'=>'✅','label'=>'Completados hoy','value'=>$completados, 'color'=>'success'],
            ['icon'=>'📋','label'=>'Total hoy',      'value'=>$total_hoy,   'color'=>'secondary'],
        ];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-3">
            <div class="card card-coffee text-center py-3 border-<?= $k['color'] ?>">
                <div class="card-body p-2">
                    <div style="font-size:2rem;"><?= $k['icon'] ?></div>
                    <h2 class="text-<?= $k['color'] ?> my-1"><?= $k['value'] ?></h2>
                    <small class="text-muted"><?= $k['label'] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Cola de pedidos -->
        <div class="col-md-8">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">📋 Cola de Pedidos</h6>
                    <button class="btn btn-sm btn-light" onclick="location.reload()">🔄 Actualizar</button>
                </div>
                <div class="card-body p-0">
                    <?php if ($cola_pedidos): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th><th>Cliente</th><th>Café</th>
                                    <th>Método</th><th>Estado</th><th>Hora</th><th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($cola_pedidos as $p): ?>
                            <tr>
                                <td><code>#<?= $p['id'] ?></code></td>
                                <td><?= sanitize($p['nombre'] . ' ' . $p['apellido']) ?></td>
                                <td><strong><?= sanitize($p['cafe_nombre']) ?></strong></td>
                                <td class="small"><?= sanitize($p['metodo_preparacion'] ?? '—') ?></td>
                                <td>
                                    <?php if ($p['estado'] === 'pendiente'): ?>
                                        <span class="badge bg-warning text-dark">⏳ Pendiente</span>
                                    <?php else: ?>
                                        <span class="badge bg-info">🔄 En proceso</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('H:i', strtotime($p['created_at'])) ?></td>
                                <td>
                                    <?php if ($p['estado'] === 'pendiente'): ?>
                                    <form method="POST" action="../barista/actualizar_pedido.php" class="d-inline">
                                        <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="estado" value="en_proceso">
                                        <button class="btn btn-sm btn-info">▶ Iniciar</button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" action="../barista/actualizar_pedido.php" class="d-inline">
                                        <input type="hidden" name="pedido_id" value="<?= $p['id'] ?>">
                                        <input type="hidden" name="estado" value="completado">
                                        <button class="btn btn-sm btn-success">✔ Completar</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <div style="font-size:3rem;">✅</div>
                        <h5 class="mt-2">¡No hay pedidos pendientes!</h5>
                        <p class="small">La cola está vacía por ahora.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Panel lateral -->
        <div class="col-md-4">

            <!-- Top cafés del día -->
            <div class="card card-coffee mb-4">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🏆 Top Cafés Hoy</h6>
                </div>
                <div class="card-body">
                    <?php if ($top_cafes): ?>
                    <?php foreach ($top_cafes as $i => $c): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><?= $i+1 ?>. <?= sanitize($c['nombre']) ?></span>
                        <span class="badge bg-coffee"><?= $c['pedidos'] ?> pedidos</span>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small">Sin pedidos hoy aún</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Accesos rápidos -->
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">⚡ Accesos Rápidos</h6>
                </div>
                <div class="card-body d-grid gap-2">
                    <a href="../barista/pedidos.php"    class="btn btn-coffee">📦 Ver todos los pedidos</a>
                    <a href="../barista/preparacion.php" class="btn btn-outline-coffee">🔧 Guía de Preparación</a>
                    <a href="../pages/menu.php"         class="btn btn-outline-coffee">📋 Ver Menú</a>
                    <a href="../pages/profile.php"      class="btn btn-outline-coffee">👤 Mi Perfil</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>