<?php
// pages/cliente_dashboard.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

if ($_SESSION['user_role'] !== 'cliente') redirect('/pages/dashboard.php');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];

// Datos del usuario
$stmt = $db->prepare("
    SELECT u.*, r.nombre AS rol_nombre
    FROM   usuarios u JOIN roles r ON r.id = u.rol_id
    WHERE  u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Estadísticas — tablas pueden estar vacías aún, usar try/catch por seguridad
try {
    $cafes   = $db->prepare("SELECT COUNT(*) AS t FROM pedidos     WHERE usuario_id = ?");
    $cafes->execute([$user_id]);
    $total_cafes = (int)$cafes->fetch()['t'];
} catch (Exception $e) { $total_cafes = 0; }

try {
    $catas   = $db->prepare("SELECT COUNT(*) AS t FROM valoraciones WHERE usuario_id = ?");
    $catas->execute([$user_id]);
    $total_catas = (int)$catas->fetch()['t'];
} catch (Exception $e) { $total_catas = 0; }

$prefs         = getUserCoffeePreferences($user_id);
$puntos        = (int)$user['puntos_gamificacion'];
$pts_siguiente = 1000 - ($puntos % 1000);
$progreso      = min(($puntos % 1000) / 10, 100); // % para la barra

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <!-- Bienvenida -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-0">Hola, <?= sanitize($user['nombre']) ?> 👋</h2>
            <small class="text-muted">Tu experiencia cafetera personalizada</small>
        </div>
        <span class="badge badge-level fs-6"><?= ucfirst($user['nivel']) ?></span>
    </div>

    <div class="row g-4">

        <!-- Tarjeta perfil -->
        <div class="col-md-4">
            <div class="card card-coffee h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-coffee text-white d-inline-flex align-items-center justify-content-center mb-3"
                         style="width:90px;height:90px;font-size:2.2rem;">
                        <?= strtoupper(substr($user['nombre'], 0, 1)) ?>
                    </div>
                    <h5><?= sanitize($user['nombre'] . ' ' . $user['apellido']) ?></h5>
                    <p class="text-muted mb-2"><?= sanitize($user['email']) ?></p>

                    <?php if (!empty($prefs['sabores'])): ?>
                    <div class="mb-3">
                        <small class="text-muted d-block mb-1">Sabores favoritos</small>
                        <?php foreach ($prefs['sabores'] as $s): ?>
                            <span class="preference-tag"><?= ucfirst($s) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($prefs['metodo_preparacion'])): ?>
                    <p class="small text-muted mb-3">
                        ☕ Método favorito: <strong><?= ucfirst($prefs['metodo_preparacion']) ?></strong>
                    </p>
                    <?php endif; ?>

                    <a href="profile.php" class="btn btn-outline-coffee btn-sm w-100">Editar Perfil</a>
                </div>
            </div>
        </div>

        <!-- Columna derecha -->
        <div class="col-md-8">

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="card card-coffee text-center py-3">
                        <div class="card-body">
                            <div style="font-size:2rem;">☕</div>
                            <h2 class="text-coffee my-1"><?= $total_cafes ?></h2>
                            <small class="text-muted">Cafés consumidos</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card card-coffee text-center py-3">
                        <div class="card-body">
                            <div style="font-size:2rem;">🎯</div>
                            <h2 class="text-coffee my-1"><?= $total_catas ?></h2>
                            <small class="text-muted">Catas realizadas</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones rápidas -->
            <div class="card card-coffee mb-4">
                <div class="card-body">
                    <h6 class="mb-3 fw-bold">Acciones rápidas</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="recomendacion.php" class="btn btn-coffee w-100">🎯 Recomendación</a>
                        </div>
                        <div class="col-6">
                            <a href="menu.php" class="btn btn-outline-coffee w-100">📋 Ver Menú</a>
                        </div>
                        <div class="col-6">
                            <a href="pasaporte.php" class="btn btn-outline-coffee w-100">🎫 Mi Pasaporte</a>
                        </div>
                        <div class="col-6">
                            <a href="historial.php" class="btn btn-outline-coffee w-100">📜 Mi Historial</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pasaporte / Gamificación -->
    <div class="card card-coffee mt-2">
        <div class="card-header bg-coffee text-white">
            <h5 class="mb-0">🎫 Pasaporte Cafetero Digital</h5>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <p class="mb-1"><strong>Nivel actual:</strong> <?= ucfirst($user['nivel']) ?></p>
                    <div class="progress mb-2" style="height:18px;">
                        <div class="progress-bar bg-coffee" style="width:<?= $progreso ?>%">
                            <?= $puntos % 1000 ?> / 1000 pts
                        </div>
                    </div>
                    <p class="text-muted small">Faltan <strong><?= $pts_siguiente ?></strong> puntos para el siguiente nivel</p>

                    <!-- Próximos niveles -->
                    <div class="d-flex gap-2 flex-wrap mt-3">
                        <?php
                        $niveles = ['principiante'=>'🌱','aficionado'=>'☕','conocedor'=>'🏅','experto'=>'⭐','maestro'=>'👑'];
                        foreach ($niveles as $n => $icon):
                            $activo = $user['nivel'] === $n ? 'bg-coffee text-white' : 'bg-light text-muted';
                        ?>
                        <span class="badge <?= $activo ?> p-2"><?= $icon ?> <?= ucfirst($n) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-4 text-center mt-3 mt-md-0">
                    <div class="p-3 border rounded bg-light">
                        <h6>Tu QR Personal</h6>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=CLIENTE_<?= $user_id ?>"
                             alt="QR" class="img-fluid">
                        <small class="d-block text-muted mt-1">Escanea en la cafetería</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>