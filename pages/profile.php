<?php
// pages/profile.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$db = getDB();
$user_id = $_SESSION['user_id'];
$success = false;
$errors = [];

// Obtener datos actuales
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Token inválido";
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $nombre = sanitize($_POST['nombre'] ?? '');
            $apellido = sanitize($_POST['apellido'] ?? '');
            $telefono = sanitize($_POST['telefono'] ?? '');
            
            // Actualizar preferencias
            $prefs = [
                'intensidad' => $_POST['intensidad'] ?? 'media',
                'sabores' => $_POST['sabores'] ?? [],
                'metodo_preparacion' => $_POST['metodo'] ?? 'espreso'
            ];

            $stmt = $db->prepare("
                UPDATE usuarios 
                SET nombre = ?, apellido = ?, telefono = ?, preferencias_cafe = ? 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$nombre, $apellido, $telefono, json_encode($prefs), $user_id])) {
                $_SESSION['user_name'] = $nombre . ' ' . $apellido;
                logAudit('UPDATE_PROFILE', 'usuarios', $user_id);
                $success = true;
                setFlashMessage('success', 'Perfil actualizado correctamente');
                redirect('/pages/profile.php');
            }
        }

        if ($action === 'change_password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!password_verify($current, $user['password_hash'])) {
                $errors[] = "Contraseña actual incorrecta";
            } elseif (strlen($new) < 8) {
                $errors[] = "Nueva contraseña debe tener mínimo 8 caracteres";
            } elseif ($new !== $confirm) {
                $errors[] = "Las contraseñas no coinciden";
            } else {
                $new_hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
                if ($stmt->execute([$new_hash, $user_id])) {
                    logAudit('CHANGE_PASSWORD', 'usuarios', $user_id);
                    $success = true;
                    setFlashMessage('success', 'Contraseña actualizada');
                    redirect('/pages/profile.php');
                }
            }
        }
    }
}

$prefs = getUserCoffeePreferences($user_id);
$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-4">Mi Perfil</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <div><?= $error ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card card-coffee mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Información Personal</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre</label>
                                <input type="text" name="nombre" class="form-control" 
                                       value="<?= sanitize($user['nombre']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido</label>
                                <input type="text" name="apellido" class="form-control" 
                                       value="<?= sanitize($user['apellido']) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control" 
                                   value="<?= sanitize($user['telefono'] ?? '') ?>">
                        </div>

                        <hr>
                        <h6>Preferencias de Café</h6>
                        
                        <div class="mb-3">
                            <label class="form-label">Intensidad</label>
                            <select name="intensidad" class="form-select">
                                <?php $intensidades = ['suave', 'media', 'fuerte', 'muy_fuerte']; ?>
                                <?php foreach ($intensidades as $int): ?>
                                    <option value="<?= $int ?>" <?= ($prefs['intensidad'] ?? '') === $int ? 'selected' : '' ?>>
                                        <?= ucfirst($int) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Sabores preferidos</label>
                            <div class="row">
                                <?php $sabores = ['chocolate', 'frutal', 'floral', 'especias', 'citrico', 'avellana']; ?>
                                <?php foreach ($sabores as $sabor): ?>
                                <div class="col-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="sabores[]" 
                                               value="<?= $sabor ?>" 
                                               <?= in_array($sabor, $prefs['sabores'] ?? []) ? 'checked' : '' ?>>
                                        <label class="form-check-label"><?= ucfirst($sabor) ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Método favorito</label>
                            <select name="metodo" class="form-select">
                                <?php $metodos = ['espreso', 'prensa', 'v60', 'chemex', 'aeropress', 'cold_brew']; ?>
                                <?php foreach ($metodos as $met): ?>
                                    <option value="<?= $met ?>" <?= ($prefs['metodo_preparacion'] ?? '') === $met ? 'selected' : '' ?>>
                                        <?= ucfirst($met) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-coffee">Guardar Cambios</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-coffee">
                <div class="card-header">
                    <h5 class="mb-0">Seguridad</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label class="form-label">Contraseña Actual</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirmar Nueva</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-outline-coffee w-100">Cambiar Contraseña</button>
                    </form>
                </div>
            </div>

            <div class="card card-coffee mt-3">
                <div class="card-body text-center">
                    <h6>Estadísticas de Cuenta</h6>
                    <p class="mb-1"><small>Miembro desde:</small></p>
                    <p><?= date('d/m/Y', strtotime($user['created_at'])) ?></p>
                    <p class="mb-1"><small>Último acceso:</small></p>
                    <p><?= $user['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($user['ultimo_acceso'])) : 'N/A' ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>