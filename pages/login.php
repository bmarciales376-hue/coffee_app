<?php
// pages/login.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAuthenticated()) {
    redirect('/pages/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de seguridad inválido";
    } else {
        $email    = sanitize($_POST['email']    ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($email) || empty($password)) {
            $error = "Por favor complete todos los campos";
        } else {
            $db = getDB();

            $stmt = $db->prepare("
                SELECT u.*, r.nombre AS rol_nombre
                FROM   usuarios u
                JOIN   roles r ON u.rol_id = r.id
                WHERE  u.email = ? AND u.activo = 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $stmt = $db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);

                $_SESSION['user_id']      = $user['id'];
                $_SESSION['user_email']   = $user['email'];
                $_SESSION['user_name']    = $user['nombre'] . ' ' . $user['apellido'];
                $_SESSION['user_role']    = $user['rol_nombre'];
                $_SESSION['user_role_id'] = $user['rol_id'];
                $_SESSION['login_time']   = time();

                $token  = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
                $stmt   = $db->prepare("
                    INSERT INTO sesiones (usuario_id, token_sesion, ip_address, user_agent, fecha_expiracion)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$user['id'], $token, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '', $expiry]);

                if ($remember) {
                    setcookie('remember_token', $token, time() + 30*24*60*60, '/', '', true, true);
                }

                logAudit('LOGIN', 'usuarios', $user['id']);

                $redirect = $_SESSION['redirect_after_login'] ?? '/pages/dashboard.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirect);
            } else {
                $error = "Credenciales incorrectas";
                logAudit('LOGIN_FAILED', 'usuarios', null, ['email' => $email]);
            }
        }
    }
}
$csrf_token = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Coffee Experience</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/style.css">
</head>
<body>

<!-- Mini navbar pública -->
<nav style="background:var(--color-dark);padding:13px 0;position:sticky;top:0;z-index:999;">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="<?= BASE_PATH ?>/index.php"
           style="font-family:'Playfair Display',serif;color:#fff;text-decoration:none;font-size:1.2rem;display:flex;align-items:center;gap:9px;">
            <span style="width:30px;height:30px;background:var(--color-primary);border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:1rem;">☕</span>
            Coffee Experience
        </a>
        <a href="<?= BASE_PATH ?>/pages/register.php"
           style="color:rgba(255,255,255,.65);font-size:.85rem;text-decoration:none;">
            ¿No tienes cuenta? <strong style="color:var(--color-secondary);">Regístrate</strong>
        </a>
    </div>
</nav>

<!-- Login wrapper -->
<div class="login-wrapper">
    <div class="login-card">

        <!-- Icon + title -->
        <div class="login-icon">
            <i class="fas fa-coffee"></i>
        </div>
        <h2 class="login-title">Bienvenido</h2>
        <p class="login-sub">Ingresa a tu experiencia cafetera</p>

        <!-- Error alert -->
        <?php if ($error): ?>
        <div class="alert alert-danger mb-3" role="alert">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div class="mb-3">
                <label class="form-label" for="email">
                    <i class="fas fa-envelope" style="color:var(--color-primary);margin-right:6px;"></i>
                    Correo Electrónico
                </label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="tu@correo.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">
                    <i class="fas fa-lock" style="color:var(--color-primary);margin-right:6px;"></i>
                    Contraseña
                </label>
                <div style="position:relative;">
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="••••••••" required style="padding-right:42px;">
                    <button type="button" onclick="togglePass()"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#aaa;font-size:.9rem;"
                            tabindex="-1">
                        <i class="fas fa-eye" id="passEye"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label" for="remember"
                           style="font-size:.85rem;color:#666;font-weight:400;">
                        Recordarme
                    </label>
                </div>
                <a href="<?= BASE_PATH ?>/pages/recover.php"
                   style="font-size:.82rem;color:var(--color-primary);text-decoration:none;">
                    ¿Olvidaste tu contraseña?
                </a>
            </div>

            <button type="submit" class="btn btn-coffee w-100" style="padding:12px;font-size:.95rem;border-radius:var(--radius);">
                <i class="fas fa-sign-in-alt"></i>
                Iniciar Sesión
            </button>
        </form>

        <p style="text-align:center;margin-top:20px;font-size:.85rem;color:#888;">
            ¿No tienes cuenta?
            <a href="<?= BASE_PATH ?>/pages/register.php"
               style="color:var(--color-primary);font-weight:700;text-decoration:none;">
                Regístrate gratis
            </a>
        </p>

        <!-- Demo credentials -->
        <div class="demo-box">
            <div class="demo-box-title">🔑 Credenciales de prueba · pass: <code>password</code></div>
            <?php
            $creds = [
                ['🛡️ Admin',     'admin@coffee.com'],
                ['🌱 Caficultor', 'caficultor@coffee.com'],
                ['☕ Barista',    'barista@coffee.com'],
                ['👤 Cliente',   'cliente@coffee.com'],
            ];
            foreach ($creds as $c): ?>
            <div class="demo-row">
                <span class="demo-role"><?= $c[0] ?></span>
                <span class="demo-email"><?= $c[1] ?></span>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- Footer mínimo -->
<footer style="background:var(--color-dark);padding:20px 0;margin-top:0;">
    <div class="container text-center">
        <p style="color:rgba(255,255,255,.3);font-size:.75rem;margin:0;">
            &copy; <?= date('Y') ?> Coffee Experience Assistant &mdash; Universidad de Cundinamarca
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePass() {
    const p = document.getElementById('password');
    const e = document.getElementById('passEye');
    if (p.type === 'password') {
        p.type = 'text';
        e.className = 'fas fa-eye-slash';
    } else {
        p.type = 'password';
        e.className = 'fas fa-eye';
    }
}
</script>
</body>
</html>