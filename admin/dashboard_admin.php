<?php
// admin/dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db = getDB();

// ── Estadísticas generales ────────────────────────────────────
// Conteo seguro: si la tabla no existe aún devuelve 0
function safeCount(PDO $db, string $sql, array $params = []): int {
    try {
        $s = $db->prepare($sql);
        $s->execute($params);
        return (int)$s->fetchColumn();
    } catch (Exception $e) { return 0; }
}

$total_usuarios  = safeCount($db, "SELECT COUNT(*) FROM usuarios WHERE activo = 1");
$total_pedidos   = safeCount($db, "SELECT COUNT(*) FROM pedidos");
$pedidos_hoy     = safeCount($db, "SELECT COUNT(*) FROM pedidos WHERE DATE(created_at) = CURDATE()");
$total_cafes     = safeCount($db, "SELECT COUNT(*) FROM cafes");
$total_valorac   = safeCount($db, "SELECT COUNT(*) FROM valoraciones");

// Usuarios por rol
try {
    $stmt = $db->query("
        SELECT r.nombre, COUNT(u.id) AS total
        FROM   roles r
        LEFT JOIN usuarios u ON u.rol_id = r.id AND u.activo = 1
        GROUP BY r.id, r.nombre");
    $usuarios_por_rol = $stmt->fetchAll();
} catch (Exception $e) { $usuarios_por_rol = []; }

// Últimos 5 usuarios registrados
try {
    $stmt = $db->query("
        SELECT u.nombre, u.apellido, u.email, r.nombre AS rol, u.created_at
        FROM   usuarios u JOIN roles r ON r.id = u.rol_id
        ORDER  BY u.created_at DESC LIMIT 5");
    $ultimos_usuarios = $stmt->fetchAll();
} catch (Exception $e) { $ultimos_usuarios = []; }

// Últimas 5 sesiones activas
try {
    $stmt = $db->query("
        SELECT u.nombre, u.apellido, s.ip_address, s.fecha_inicio
        FROM   sesiones s JOIN usuarios u ON u.id = s.usuario_id
        WHERE  s.activa = 1
        ORDER  BY s.fecha_inicio DESC LIMIT 5");
    $sesiones_activas = $stmt->fetchAll();
} catch (Exception $e) { $sesiones_activas = []; }

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Panel de Administración</h2>
            <small class="text-muted">Bienvenido, <?= sanitize($_SESSION['user_name']) ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="../admin/users.php"    class="btn btn-coffee btn-sm">👥 Usuarios</a>
            <a href="../pages/profile.php"  class="btn btn-outline-coffee btn-sm">⚙️ Perfil</a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <?php
        $kpis = [
            ['icon'=>'👥', 'label'=>'Usuarios activos',  'value'=>$total_usuarios,  'color'=>'#6F4E37'],
            ['icon'=>'📦', 'label'=>'Total pedidos',      'value'=>$total_pedidos,   'color'=>'#A67B5B'],
            ['icon'=>'🛒', 'label'=>'Pedidos hoy',        'value'=>$pedidos_hoy,     'color'=>'#3D2914'],
            ['icon'=>'☕', 'label'=>'Cafés en menú',      'value'=>$total_cafes,     'color'=>'#8B5E3C'],
            ['icon'=>'⭐', 'label'=>'Valoraciones',       'value'=>$total_valorac,   'color'=>'#C8963E'],
        ];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-4 col-lg">
            <div class="card card-coffee text-center py-3">
                <div class="card-body p-2">
                    <div style="font-size:1.8rem;"><?= $k['icon'] ?></div>
                    <h3 style="color:<?= $k['color'] ?>;margin:4px 0;"><?= $k['value'] ?></h3>
                    <small class="text-muted"><?= $k['label'] ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">

        <!-- Usuarios por rol -->
        <div class="col-md-4">
            <div class="card card-coffee h-100">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">👥 Usuarios por Rol</h6>
                </div>
                <div class="card-body">
                    <?php if ($usuarios_por_rol): ?>
                    <?php foreach ($usuarios_por_rol as $r):
                        $colores = ['administrador'=>'danger','barista'=>'warning','caficultor'=>'success','cliente'=>'info'];
                        $c = $colores[$r['nombre']] ?? 'secondary';
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-<?= $c ?>"><?= ucfirst($r['nombre']) ?></span>
                        <div class="d-flex align-items-center gap-2" style="flex:1;margin-left:10px;">
                            <div class="progress flex-grow-1" style="height:8px;">
                                <div class="progress-bar bg-<?= $c ?>"
                                     style="width:<?= $total_usuarios ? ($r['total']/$total_usuarios)*100 : 0 ?>%"></div>
                            </div>
                            <strong><?= $r['total'] ?></strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted small">Sin datos aún</p>
                    <?php endif; ?>
                    <a href="../admin/users.php" class="btn btn-coffee btn-sm w-100 mt-2">Gestionar Usuarios</a>
                </div>
            </div>
        </div>

        <!-- Últimos registros -->
        <div class="col-md-8">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">🆕 Últimos Registros</h6>
                    <a href="../admin/users.php" class="text-white small">Ver todos →</a>
                </div>
                <div class="card-body p-0">
                    <?php if ($ultimos_usuarios): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre</th><th>Email</th><th>Rol</th><th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($ultimos_usuarios as $u):
                                $colores = ['administrador'=>'danger','barista'=>'warning','caficultor'=>'success','cliente'=>'info'];
                                $c = $colores[$u['rol']] ?? 'secondary';
                            ?>
                            <tr>
                                <td><?= sanitize($u['nombre'] . ' ' . $u['apellido']) ?></td>
                                <td class="text-muted small"><?= sanitize($u['email']) ?></td>
                                <td><span class="badge bg-<?= $c ?>"><?= ucfirst($u['rol']) ?></span></td>
                                <td class="text-muted small"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <p class="text-muted small p-3">Sin usuarios registrados aún</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sesiones activas -->
        <div class="col-12">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🔐 Sesiones Activas Recientes</h6>
                </div>
                <div class="card-body p-0">
                    <?php if ($sesiones_activas): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Usuario</th><th>IP</th><th>Inicio de sesión</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($sesiones_activas as $s): ?>
                            <tr>
                                <td><?= sanitize($s['nombre'] . ' ' . $s['apellido']) ?></td>
                                <td><code><?= sanitize($s['ip_address']) ?></code></td>
                                <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($s['fecha_inicio'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                        <p class="text-muted small p-3">No hay sesiones activas en este momento</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Accesos rápidos al sistema -->
        <div class="col-12">
            <div class="card card-coffee">
                <div class="card-body">
                    <h6 class="mb-3 fw-bold">⚡ Accesos Rápidos</h6>
                    <div class="row g-2">
                        <?php
                        $modulos = [
                            ['href'=>'../admin/users.php',          'icon'=>'👥','label'=>'Usuarios',       'style'=>'btn-coffee'],
                            ['href'=>'../admin/cafes.php',           'icon'=>'☕','label'=>'Cafés',          'style'=>'btn-outline-coffee'],
                            ['href'=>'../admin/pedidos.php',         'icon'=>'📦','label'=>'Pedidos',        'style'=>'btn-outline-coffee'],
                            ['href'=>'../admin/valoraciones.php',    'icon'=>'⭐','label'=>'Valoraciones',   'style'=>'btn-outline-coffee'],
                            ['href'=>'../admin/fincas.php',          'icon'=>'🌱','label'=>'Fincas',         'style'=>'btn-outline-coffee'],
                            ['href'=>'../admin/reportes.php',        'icon'=>'📊','label'=>'Reportes',       'style'=>'btn-outline-coffee'],
                        ];
                        foreach ($modulos as $m): ?>
                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= $m['href'] ?>" class="btn <?= $m['style'] ?> w-100">
                                <?= $m['icon'] ?> <?= $m['label'] ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>