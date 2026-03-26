<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAuth();
if ($_SESSION['user_role'] !== 'cliente') redirect('/pages/dashboard.php');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

$stmt = $db->prepare("SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$puntos   = (int)$user['puntos_gamificacion'];
$nivel    = $user['nivel'] ?? 'principiante';

// Cafés probados únicos
try {
    $stmt = $db->prepare("SELECT DISTINCT p.cafe_id FROM pedidos p WHERE p.usuario_id=? AND p.estado='completado'");
    $stmt->execute([$user_id]);
    $cafes_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(Exception $e){ $cafes_ids=[]; }

// Detalle de cafés probados con valoración
$cafes_probados = [];
if (!empty($cafes_ids)) {
    $placeholders = implode(',', array_fill(0, count($cafes_ids), '?'));
    try {
        $stmt = $db->prepare("
            SELECT c.id, c.nombre, c.variedad, c.proceso, c.altitud, c.perfil_sensorial, c.notas_cata,
                   f.nombre AS finca_nombre, f.municipio,
                   v.puntaje AS mi_rating,
                   MIN(p.created_at) AS primera_vez
            FROM cafes c
            JOIN fincas f ON f.id=c.finca_id
            LEFT JOIN valoraciones v ON v.cafe_id=c.id AND v.usuario_id=?
            LEFT JOIN pedidos p ON p.cafe_id=c.id AND p.usuario_id=? AND p.estado='completado'
            WHERE c.id IN ($placeholders)
            GROUP BY c.id");
        $stmt->execute(array_merge([$user_id, $user_id], $cafes_ids));
        $cafes_probados = $stmt->fetchAll();
    } catch(Exception $e){ $cafes_probados=[]; }
}

// Logros desbloqueados
$logros_def = [
    ['id'=>'primer_cafe',  'ico'=>'☕','nombre'=>'Primer Sorbo',       'desc'=>'Tu primer café completado',         'check'=>count($cafes_ids)>=1],
    ['id'=>'catador',      'ico'=>'🎯','nombre'=>'Catador Iniciado',   'desc'=>'Primera cata registrada',            'check'=>count(array_filter($cafes_probados,fn($c)=>!empty($c['mi_rating'])))>=1],
    ['id'=>'explorador',   'ico'=>'🗺️','nombre'=>'Explorador',         'desc'=>'Prueba 5 cafés diferentes',         'check'=>count($cafes_ids)>=5],
    ['id'=>'conocedor',    'ico'=>'🏅','nombre'=>'Conocedor',           'desc'=>'Prueba 10 cafés diferentes',        'check'=>count($cafes_ids)>=10],
    ['id'=>'varietal',     'ico'=>'🌺','nombre'=>'Fan del Geisha',     'desc'=>'Pide un café Geisha',               'check'=>!empty(array_filter($cafes_probados,fn($c)=>$c['variedad']==='Geisha'))],
    ['id'=>'procesos',     'ico'=>'⚙️','nombre'=>'Explorador de Procesos','desc'=>'Prueba Lavado, Honey y Natural', 'check'=>count(array_unique(array_column($cafes_probados,'proceso')))>=3],
    ['id'=>'altitud',      'ico'=>'⛰️','nombre'=>'Amante de Altura',  'desc'=>'Pide un café de 1900+ msnm',        'check'=>!empty(array_filter($cafes_probados,fn($c)=>$c['altitud']>=1900))],
    ['id'=>'critico',      'ico'=>'✍️','nombre'=>'Crítico de Café',   'desc'=>'Deja 3 valoraciones con comentario', 'check'=>false], // simplificado
];

$logros_conseguidos = count(array_filter($logros_def, fn($l)=>$l['check']));

$niveles_cfg = [
    'principiante' => ['🌱', 0,    999,  'Acabas de comenzar tu viaje cafetero'],
    'aficionado'   => ['☕', 1000, 2499, 'Ya tienes experiencia en el mundo del café'],
    'conocedor'    => ['🏅', 2500, 4999, 'Tu paladar distingue matices únicos'],
    'experto'      => ['⭐', 5000, 9999, 'Eres referencia en cata y origen'],
    'maestro'      => ['👑', 10000, PHP_INT_MAX, '¡Maestro catador reconocido!'],
];
$nivel_actual = $niveles_cfg[$nivel] ?? $niveles_cfg['principiante'];
$nivel_siguiente_nombre = array_keys($niveles_cfg)[array_search($nivel, array_keys($niveles_cfg))+1] ?? null;
$nivel_siguiente = $nivel_siguiente_nombre ? $niveles_cfg[$nivel_siguiente_nombre] : null;
$pts_para_sig   = $nivel_siguiente ? max(0, $nivel_siguiente[1] - $puntos) : 0;
$progreso       = $nivel_siguiente ? min(100, round((($puntos - $nivel_actual[1]) / ($nivel_siguiente[1] - $nivel_actual[1])) * 100)) : 100;

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">🎫 Pasaporte Cafetero Digital</h2>
            <small class="text-muted">Tu colección de experiencias con el café</small>
        </div>
        <a href="dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- Tarjeta de pasaporte principal -->
    <div class="card card-coffee mb-4" style="background:linear-gradient(135deg,#3D2914 0%,#6F4E37 50%,#A67B5B 100%);color:white;border:none;">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-md-2 text-center mb-3 mb-md-0">
                    <div class="rounded-circle bg-white text-coffee d-inline-flex align-items-center justify-content-center"
                         style="width:80px;height:80px;font-size:2rem;color:#6F4E37;">
                        <?= strtoupper(substr($user['nombre'],0,1)) ?>
                    </div>
                </div>
                <div class="col-md-6 mb-3 mb-md-0">
                    <div class="small opacity-75 text-uppercase letter-spacing-1">Pasaporte Cafetero</div>
                    <h3 class="mb-0 text-white"><?= sanitize($user['nombre'].' '.$user['apellido']) ?></h3>
                    <div class="mt-1 opacity-75 small">
                        📧 <?= sanitize($user['email']) ?> &nbsp;·&nbsp;
                        🗓 Miembro desde <?= date('Y', strtotime($user['created_at'])) ?>
                    </div>
                    <div class="mt-2">
                        <span class="badge bg-white text-dark fs-6 px-3 py-2">
                            <?= $nivel_actual[0] ?> <?= ucfirst($nivel) ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-2 text-center mb-3 mb-md-0">
                    <div class="fs-1 fw-bold"><?= $puntos ?></div>
                    <div class="small opacity-75">puntos</div>
                    <div class="small opacity-75 mt-1"><?= count($cafes_ids) ?> cafés probados</div>
                    <div class="small opacity-75"><?= $logros_conseguidos ?>/<?= count($logros_def) ?> logros</div>
                </div>
                <div class="col-md-2 text-center">
                    <div class="bg-white p-2 rounded d-inline-block">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=PASAPORTE_<?= $user_id ?>_<?= urlencode($user['nombre']) ?>"
                             alt="QR" style="width:110px;height:110px;">
                        <div class="small mt-1 text-muted" style="font-size:10px;">Escanear en cafetería</div>
                    </div>
                </div>
            </div>

            <!-- Barra de progreso de nivel -->
            <div class="mt-3">
                <div class="d-flex justify-content-between small opacity-75 mb-1">
                    <span><?= $nivel_actual[0] ?> <?= ucfirst($nivel) ?></span>
                    <?php if ($nivel_siguiente_nombre): ?>
                    <span><?= $nivel_siguiente[0] ?> <?= ucfirst($nivel_siguiente_nombre) ?> (<?= $pts_para_sig ?> pts faltantes)</span>
                    <?php else: ?>
                    <span>👑 Nivel máximo alcanzado</span>
                    <?php endif; ?>
                </div>
                <div class="progress" style="height:10px;background:rgba(255,255,255,0.3);">
                    <div class="progress-bar bg-warning" style="width:<?= $progreso ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- Logros -->
        <div class="col-md-5">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white d-flex justify-content-between">
                    <h6 class="mb-0">🏆 Logros</h6>
                    <span class="badge bg-white text-dark"><?= $logros_conseguidos ?>/<?= count($logros_def) ?></span>
                </div>
                <div class="card-body">
                <div class="row g-2">
                <?php foreach($logros_def as $logro): ?>
                <div class="col-6">
                    <div class="text-center p-2 rounded border <?= $logro['check']?'border-warning bg-warning bg-opacity-10':'border-light opacity-50' ?>">
                        <div style="font-size:1.8rem;"><?= $logro['ico'] ?></div>
                        <div class="small fw-bold"><?= $logro['nombre'] ?></div>
                        <div style="font-size:10px;" class="text-muted"><?= $logro['desc'] ?></div>
                        <?php if ($logro['check']): ?>
                        <span class="badge bg-warning text-dark mt-1" style="font-size:9px;">✓ Conseguido</span>
                        <?php else: ?>
                        <span class="badge bg-light text-muted mt-1" style="font-size:9px;">🔒 Pendiente</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                </div>
            </div>
        </div>

        <!-- Niveles -->
        <div class="col-md-7">
            <div class="card card-coffee mb-4">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">🎯 Camino al Maestro</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 overflow-auto pb-2">
                    <?php foreach($niveles_cfg as $n_key=>[$ico,$desde,$hasta,$desc]): 
                        $activo   = $nivel === $n_key;
                        $pasado   = $puntos > $hasta;
                    ?>
                    <div class="text-center flex-shrink-0" style="min-width:90px;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-1"
                             style="width:50px;height:50px;font-size:1.4rem;
                                    background:<?= $activo?'#6F4E37':($pasado?'#A67B5B':'#e9ecef') ?>;
                                    color:<?= ($activo||$pasado)?'white':'#aaa' ?>;">
                            <?= $ico ?>
                        </div>
                        <div class="small fw-bold <?= $activo?'text-coffee':'' ?>"><?= ucfirst($n_key) ?></div>
                        <div style="font-size:10px;" class="text-muted"><?= $desde ?>+ pts</div>
                        <?php if ($activo): ?>
                        <span class="badge bg-coffee mt-1" style="font-size:9px;">Actual</span>
                        <?php elseif ($pasado): ?>
                        <span class="badge bg-success mt-1" style="font-size:9px;">✓</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($n_key !== 'maestro'): ?>
                    <div class="text-muted" style="font-size:1.5rem;flex-shrink:0;">→</div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Cafés probados -->
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">☕ Cafés en Tu Pasaporte (<?= count($cafes_probados) ?>)</h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($cafes_probados)): ?>
                    <div class="text-center py-4 text-muted">
                        <div style="font-size:2.5rem;">🌱</div>
                        <p class="small mt-2">¡Prueba tu primer café para comenzar tu colección!</p>
                        <a href="menu.php" class="btn btn-coffee btn-sm">Ver el menú</a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Café</th><th>Variedad</th><th>Proceso</th><th>Origen</th><th>Mi cata</th><th>Fecha</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach($cafes_probados as $c): ?>
                            <tr>
                                <td class="fw-bold small"><?= sanitize($c['nombre']) ?></td>
                                <td><span class="badge bg-coffee small"><?= sanitize($c['variedad']??'') ?></span></td>
                                <td><span class="badge bg-secondary small"><?= sanitize($c['proceso']??'') ?></span></td>
                                <td class="small text-muted"><?= sanitize($c['finca_nombre']) ?>, <?= sanitize($c['municipio']) ?></td>
                                <td>
                                    <?php if ($c['mi_rating']): ?>
                                    <span class="badge bg-warning text-dark">⭐ <?= $c['mi_rating'] ?></span>
                                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('d/m/Y', strtotime($c['primera_vez'])) ?></td>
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