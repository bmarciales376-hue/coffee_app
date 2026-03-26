<?php
// index.php
require_once __DIR__ . '/includes/functions.php';

if (isAuthenticated()) {
    redirect('/pages/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee Experience Assistant — Fusagasugá</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/style.css">
</head>
<body>

<!-- ════════════════════════════════════════════
     HERO
     ════════════════════════════════════════════ -->
<div class="hero-wrap">

    <!-- Navbar sobre el hero -->
    <div class="hero-navbar" style="position:relative;z-index:10;">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="<?= BASE_PATH ?>/" class="hero-brand">
                <span style="width:34px;height:34px;background:var(--color-primary);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1rem;">☕</span>
                Coffee Experience
            </a>
            <div class="d-flex gap-2">
                <a href="<?= BASE_PATH ?>/pages/login.php"
                   style="color:rgba(255,255,255,.75);font-size:.88rem;padding:9px 18px;border:1px solid rgba(255,255,255,.2);border-radius:var(--radius);text-decoration:none;transition:all .2s;"
                   onmouseover="this.style.background='rgba(255,255,255,.08)'"
                   onmouseout="this.style.background='transparent'">
                    Iniciar Sesión
                </a>
                <a href="<?= BASE_PATH ?>/pages/register.php" class="btn btn-coffee btn-sm">
                    Comenzar →
                </a>
            </div>
        </div>
    </div>

    <!-- Hero content -->
    <div class="hero-content" style="position:relative;z-index:2;">
        <div class="container">
            <div class="row align-items-center g-5">

                <!-- Left: text -->
                <div class="col-lg-6">
                    <span style="display:inline-flex;align-items:center;gap:8px;background:rgba(212,165,116,.15);border:1px solid rgba(212,165,116,.3);border-radius:20px;padding:5px 15px;color:var(--color-secondary);font-size:.75rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:22px;">
                        <span style="width:6px;height:6px;background:var(--color-secondary);border-radius:50%;animation:pulse 2s infinite;"></span>
                        Fusagasugá · Sumapaz · Colombia
                    </span>
                    <h1 class="hero-title">
                        Descubre el<br><em>Origen</em> de<br>tu Café
                    </h1>
                    <p class="hero-desc">
                        Conecta con el café de especialidad de la región. Trazabilidad completa
                        desde la finca hasta tu taza, recomendaciones personalizadas y una
                        experiencia única en cada visita.
                    </p>
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="<?= BASE_PATH ?>/pages/register.php" class="btn btn-coffee"
                           style="padding:12px 32px;font-size:.92rem;">
                            <i class="fas fa-coffee"></i> Comenzar gratis
                        </a>
                        <a href="#como-funciona"
                           style="color:rgba(255,255,255,.75);font-size:.9rem;padding:12px 28px;border:1px solid rgba(255,255,255,.2);border-radius:var(--radius);text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .2s;"
                           onmouseover="this.style.background='rgba(255,255,255,.07)'"
                           onmouseout="this.style.background='transparent'">
                            Cómo funciona <i class="fas fa-arrow-down"></i>
                        </a>
                    </div>

                    <!-- Mini stats -->
                    <div class="d-flex gap-3 mt-4 flex-wrap">
                        <?php
                        $mini = [['🌡️','1.800 msnm','Altitud'], ['☕','Arábica','Variedad'], ['🌍','Colombia','Origen']];
                        foreach ($mini as $m): ?>
                        <div style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:12px 18px;text-align:center;">
                            <div style="font-size:1.2rem;"><?= $m[0] ?></div>
                            <div style="color:var(--color-secondary);font-family:'Playfair Display',serif;font-size:1rem;font-weight:700;line-height:1.2;"><?= $m[1] ?></div>
                            <div style="color:rgba(255,255,255,.45);font-size:.68rem;text-transform:uppercase;letter-spacing:1px;"><?= $m[2] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Right: feature cards -->
                <div class="col-lg-6">
                    <div class="feature-cards">
                        <?php
                        $features = [
                            ['fas fa-magic',      'Recomendación IA',   'Café perfecto según tu perfil de sabores e intensidad.'],
                            ['fas fa-search',     'Trazabilidad Total', 'Conoce la finca, el caficultor y el proceso de cada taza.'],
                            ['fas fa-passport',   'Pasaporte Cafetero', 'Acumula experiencias y sube de nivel con cada visita.'],
                            ['fas fa-chart-bar',  'Panel por Roles',    'Vistas para admin, barista, caficultor y cliente.'],
                        ];
                        foreach ($features as $f): ?>
                        <div class="feature-card">
                            <span class="feature-card-icon"><i class="fas <?= explode(' ',$f[0])[1] ?>"></i></span>
                            <div class="feature-card-title"><?= $f[1] ?></div>
                            <div class="feature-card-text"><?= $f[2] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════
     CÓMO FUNCIONA
     ════════════════════════════════════════════ -->
<section id="como-funciona" class="steps-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Proceso</span>
            <h2 class="section-title">
                Simple, intuitivo y <em style="font-style:italic;color:var(--color-primary);">cafetero</em>
            </h2>
        </div>
        <div class="row g-4">
            <?php
            $steps = [
                ['fas fa-user-plus',  'Regístrate',       'Crea tu cuenta y configura tus preferencias: intensidad, sabores y método favorito.'],
                ['fas fa-search',     'Explora el Menú',  'Descubre cafés de especialidad con trazabilidad completa desde la finca de origen.'],
                ['fas fa-star',       'Cata y Valora',    'Califica experiencias, deja comentarios y acumula puntos en tu Pasaporte Cafetero.'],
                ['fas fa-trophy',     'Sube de Nivel',    'Avanza de Principiante a Maestro mientras construyes tu historia de sabores.'],
            ];
            foreach ($steps as $i => $s): ?>
            <div class="col-md-6 col-lg-3">
                <div class="step-card">
                    <div class="step-num"><?= $i + 1 ?></div>
                    <span class="step-icon"><i class="fas <?= explode(' ',$s[0])[1] ?>" style="color:var(--color-primary);"></i></span>
                    <h5 class="step-title"><?= $s[1] ?></h5>
                    <p class="step-text"><?= $s[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════
     ROLES
     ════════════════════════════════════════════ -->
<section class="roles-section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Ecosistema</span>
            <h2 class="section-title">
                Una plataforma, <em style="font-style:italic;color:var(--color-secondary);">cuatro roles</em>
            </h2>
            <p style="color:rgba(255,255,255,.45);max-width:500px;margin:10px auto 0;font-size:.9rem;">
                Cada actor del ecosistema cafetero tiene su propio espacio y herramientas.
            </p>
        </div>
        <div class="row g-4 justify-content-center">
            <?php
            $roles = [
                ['🛡️', 'Administrador', 'Gestiona usuarios, menú, pedidos y analíticas completas del sistema.'],
                ['🌱', 'Caficultor',    'Registra su finca, sube sus cafés y recibe valoraciones de clientes.'],
                ['☕', 'Barista',       'Visualiza la cola de pedidos y los actualiza en tiempo real.'],
                ['👤', 'Cliente',       'Explora el menú, recibe recomendaciones y construye su pasaporte.'],
            ];
            foreach ($roles as $r): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="role-card">
                    <span class="role-emoji"><?= $r[0] ?></span>
                    <h5 class="role-name"><?= $r[1] ?></h5>
                    <p class="role-desc"><?= $r[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- ════════════════════════════════════════════
     CTA
     ════════════════════════════════════════════ -->
<section class="cta-section">
    <div class="container">
        <h2 class="cta-title">
            ¿Listo para tu primera<br><em>taza de especialidad?</em>
        </h2>
        <p class="cta-sub">
            Únete a la comunidad cafetera de Fusagasugá y descubre los sabores del Sumapaz.
        </p>
        <div class="d-flex justify-content-center gap-3 flex-wrap mb-5">
            <a href="<?= BASE_PATH ?>/pages/register.php" class="btn btn-coffee" style="padding:13px 38px;font-size:.95rem;">
                <i class="fas fa-coffee"></i> Crear cuenta gratis
            </a>
            <a href="<?= BASE_PATH ?>/pages/login.php" class="btn btn-outline" style="padding:13px 38px;font-size:.95rem;">
                Ya tengo cuenta
            </a>
        </div>

        <!-- Demo credentials -->
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div style="background:#fff;border:1px solid #ebebeb;border-radius:var(--radius-lg);padding:22px;">
                    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:#bbb;margin-bottom:14px;">
                        🔑 Credenciales de prueba · contraseña: <code>password</code>
                    </div>
                    <?php
                    $creds = [
                        ['🛡️ Admin',     'admin@coffee.com'],
                        ['🌱 Caficultor', 'caficultor@coffee.com'],
                        ['☕ Barista',    'barista@coffee.com'],
                        ['👤 Cliente',   'cliente@coffee.com'],
                    ];
                    foreach ($creds as $c): ?>
                    <div style="display:flex;gap:10px;padding:5px 0;border-bottom:1px solid #f5f5f5;font-size:.82rem;">
                        <span style="font-weight:700;color:var(--color-primary);min-width:88px;"><?= $c[0] ?></span>
                        <span style="color:#777;font-family:monospace;"><?= $c[1] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Footer -->
<footer style="background:var(--color-dark);padding:24px 0;">
    <div class="container text-center">
        <p style="color:rgba(255,255,255,.3);font-size:.76rem;margin:0;">
            &copy; <?= date('Y') ?> Coffee Experience Assistant &mdash;
            Universidad de Cundinamarca · Ingeniería Electrónica ·
            <span style="color:var(--color-secondary);">Hecho con ☕</span>
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Animate sections on scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            e.target.style.opacity = '1';
            e.target.style.transform = 'translateY(0)';
        }
    });
}, { threshold: .12 });

document.querySelectorAll('.step-card, .role-card, .feature-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity .55s ease, transform .55s ease';
    observer.observe(el);
});
</script>

<style>
@keyframes pulse {
    0%,100% { transform: scale(1); opacity: 1; }
    50%      { transform: scale(1.5); opacity: .5; }
}
</style>
</body>
</html>