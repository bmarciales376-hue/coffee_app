<?php
// includes/header.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$flash = getFlashMessage();
$csrf_token = generateCSRFToken();

$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
$isAuth      = isAuthenticated();
$role        = $_SESSION['user_role'] ?? '';

// Construir links del menú según rol
$menuConfig = [
    'administrador' => [
        'sections' => [
            ['label' => 'Principal', 'links' => [
                ['href' => BASE_PATH.'/admin/dashboard_admin.php', 'icon' => 'fa-home',          'label' => 'Dashboard'],
                ['href' => BASE_PATH.'/admin/users.php',           'icon' => 'fa-users',         'label' => 'Usuarios'],
                ['href' => BASE_PATH.'/admin/cafes.php',           'icon' => 'fa-coffee',        'label' => 'Cafés'],
                ['href' => BASE_PATH.'/admin/fincas.php',          'icon' => 'fa-tractor',       'label' => 'Fincas'],
            ]],
            ['label' => 'Operaciones', 'links' => [
                ['href' => BASE_PATH.'/admin/pedidos.php',         'icon' => 'fa-shopping-cart', 'label' => 'Pedidos'],
                ['href' => BASE_PATH.'/admin/valoraciones.php',    'icon' => 'fa-star',          'label' => 'Valoraciones'],
                ['href' => BASE_PATH.'/admin/reportes.php',        'icon' => 'fa-chart-bar',     'label' => 'Reportes'],
            ]],
            ['label' => 'Configuración', 'links' => [
                ['href' => BASE_PATH.'/pages/profile.php',         'icon' => 'fa-cog',           'label' => 'Ajustes'],
            ]],
        ],
    ],
    'barista' => [
        'sections' => [
            ['label' => 'Mi turno', 'links' => [
                ['href' => BASE_PATH.'/barista/dashboard_barista.php', 'icon' => 'fa-home',       'label' => 'Dashboard'],
                ['href' => BASE_PATH.'/barista/pedidos.php',           'icon' => 'fa-list',       'label' => 'Todos los Pedidos'],
                ['href' => BASE_PATH.'/barista/preparacion.php',       'icon' => 'fa-tools',      'label' => 'Guía Preparación'],
            ]],
            ['label' => 'General', 'links' => [
                ['href' => BASE_PATH.'/pages/menu.php',               'icon' => 'fa-book-open',  'label' => 'Ver Menú'],
                ['href' => BASE_PATH.'/pages/profile.php',            'icon' => 'fa-user',       'label' => 'Mi Perfil'],
            ]],
        ],
    ],
    'caficultor' => [
        'sections' => [
            ['label' => 'Mi finca', 'links' => [
                ['href' => BASE_PATH.'/caficultor/dashboard_caficultor.php','icon'=>'fa-home',      'label' => 'Dashboard'],
                ['href' => BASE_PATH.'/caficultor/mis_cafes.php',           'icon'=>'fa-coffee',    'label' => 'Mis Cafés'],
                ['href' => BASE_PATH.'/caficultor/mi_finca.php',            'icon'=>'fa-tractor',   'label' => 'Mi Finca'],
            ]],
            ['label' => 'Análisis', 'links' => [
                ['href' => BASE_PATH.'/caficultor/estadisticas.php',        'icon'=>'fa-chart-line','label' => 'Estadísticas'],
                ['href' => BASE_PATH.'/pages/profile.php',                  'icon'=>'fa-user',      'label' => 'Mi Perfil'],
            ]],
        ],
    ],
    'cliente' => [
        'sections' => [
            ['label' => 'Explorar', 'links' => [
                ['href' => BASE_PATH.'/cliente/dashboard_cliente.php', 'icon' => 'fa-home',        'label' => 'Mi Panel'],
                ['href' => BASE_PATH.'/pages/menu.php',                'icon' => 'fa-book-open',   'label' => 'Menu'],
                ['href' => BASE_PATH.'/pages/recomendacion.php',       'icon' => 'fa-magic',       'label' => 'Recomendacion'],
            ]],
            ['label' => 'Mi cuenta', 'links' => [
                ['href' => BASE_PATH.'/pages/pasaporte.php',           'icon' => 'fa-id-card',     'label' => 'Mi Pasaporte'],
                ['href' => BASE_PATH.'/pages/historial.php',           'icon' => 'fa-history',     'label' => 'Historial'],
                ['href' => BASE_PATH.'/pages/profile.php',             'icon' => 'fa-user',        'label' => 'Mi Perfil'],
            ]],
        ],
    ],
    'catador' => [
        'sections' => [
            ['label' => 'Catas', 'links' => [
                ['href' => BASE_PATH.'/catador/dashboard_catador.php', 'icon' => 'fa-home',        'label' => 'Dashboard'],
                ['href' => BASE_PATH.'/pages/menu.php',                'icon' => 'fa-book-open',   'label' => 'Menu de Cafes'],
                ['href' => BASE_PATH.'/catador/mis_catas.php',         'icon' => 'fa-star',        'label' => 'Mis Catas'],
                ['href' => BASE_PATH.'/catador/nueva_cata.php',        'icon' => 'fa-plus-circle', 'label' => 'Nueva Cata'],
            ]],
            ['label' => 'Analisis', 'links' => [
                ['href' => BASE_PATH.'/catador/reportes_cata.php',     'icon' => 'fa-chart-bar',   'label' => 'Reportes'],
                ['href' => BASE_PATH.'/pages/profile.php',             'icon' => 'fa-user',        'label' => 'Mi Perfil'],
            ]],
        ],
    ],
];

$rolLabels = [
    'administrador' => 'Administrador',
    'barista'       => 'Barista',
    'caficultor'    => 'Caficultor',
    'cliente'       => 'Cliente',
    'catador'       => 'Catador',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee Experience Assistant</title>
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- App CSS -->
    <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/style.css">
</head>
<body>

<?php if ($isAuth && isset($menuConfig[$role])): ?>
    <?php
    $config   = $menuConfig[$role];
    $userName = $_SESSION['user_name'] ?? 'Usuario';
    $initial  = strtoupper(substr($userName, 0, 1));
    ?>
    <!-- ════════════════════════════════════════════
         SIDEBAR LAYOUT
         ════════════════════════════════════════════ -->
    <div class="admin-layout">
        <aside class="sidebar" id="sidebar">
            <!-- Brand -->
            <div class="sidebar-header">
                <h2>
                    <span class="sidebar-logo">☕</span>
                    Coffee Experience
                </h2>
                <p>Panel <?= $rolLabels[$role] ?? '' ?></p>
            </div>

            <!-- Nav sections -->
            <nav style="flex:1;">
                <?php foreach ($config['sections'] as $section): ?>
                <div class="nav-section"><?= $section['label'] ?></div>
                <ul class="nav-menu">
                    <?php foreach ($section['links'] as $link):
                        $isActive = (strpos($_SERVER['PHP_SELF'], basename(parse_url($link['href'], PHP_URL_PATH))) !== false);
                    ?>
                    <li>
                        <a href="<?= $link['href'] ?>" <?= $isActive ? 'class="active"' : '' ?>>
                            <i class="fas <?= $link['icon'] ?>"></i>
                            <span><?= $link['label'] ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endforeach; ?>
            </nav>

            <!-- User footer -->
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar"><?= $initial ?></div>
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($userName) ?></div>
                        <div class="user-role"><?= $rolLabels[$role] ?? '' ?></div>
                    </div>
                    <a href="<?= BASE_PATH ?>/pages/logout.php" class="logout-btn" title="Cerrar sesión">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main content wrapper -->
        <main class="main-content">

<?php else: ?>
    <!-- ════════════════════════════════════════════
         NAVBAR PÚBLICA (sin autenticación)
         ════════════════════════════════════════════ -->
    <nav class="navbar navbar-expand-lg" style="background:var(--color-dark);padding:14px 0;position:sticky;top:0;z-index:1000;box-shadow:0 2px 12px rgba(0,0,0,.2);">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_PATH ?>/index.php"
               style="font-family:'Playfair Display',serif;color:#fff;font-size:1.25rem;display:flex;align-items:center;gap:9px;">
                <span style="width:32px;height:32px;background:var(--color-primary);border-radius:7px;display:flex;align-items:center;justify-content:center;">☕</span>
                Coffee Experience
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="pubNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_PATH ?>/pages/login.php"
                           style="color:rgba(255,255,255,.75);font-size:.88rem;padding:8px 14px;">
                            Iniciar Sesión
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-coffee btn-sm ms-1" href="<?= BASE_PATH ?>/pages/register.php">
                            Comenzar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
<?php endif; ?>

<?php if ($flash): ?>
<div class="<?= $isAuth ? '' : 'container' ?> mt-3" style="<?= $isAuth ? 'padding:0 32px;' : '' ?>">
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
        <span><?= $flash['message'] ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>