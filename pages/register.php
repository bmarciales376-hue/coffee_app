<?php
// pages/register.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isAuthenticated()) {
    redirect('/pages/dashboard.php');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Token de seguridad inválido";
    } else {
        $nombre = sanitize($_POST['nombre'] ?? '');
        $apellido = sanitize($_POST['apellido'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $telefono = sanitize($_POST['telefono'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;

        // Validaciones
        if (strlen($nombre) < 2) $errors[] = "Nombre debe tener al menos 2 caracteres";
        if (strlen($apellido) < 2) $errors[] = "Apellido debe tener al menos 2 caracteres";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email inválido";
        if (strlen($password) < 8) $errors[] = "Contraseña debe tener al menos 8 caracteres";
        if ($password !== $password_confirm) $errors[] = "Las contraseñas no coinciden";

        if (empty($errors)) {
            $db = getDB();
            
            // Verificar email único
            $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "Este email ya está registrado";
            } else {
                // Crear usuario (rol cliente por defecto)
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $token_verificacion = bin2hex(random_bytes(32));
                
                // Obtener ID del rol cliente
                $stmt = $db->prepare("SELECT id FROM roles WHERE nombre = 'cliente'");
                $stmt->execute();
                $rol_cliente = $stmt->fetch()['id'];

                $stmt = $db->prepare("
                    INSERT INTO usuarios 
                    (rol_id, email, password_hash, nombre, apellido, telefono, fecha_nacimiento, token_verificacion) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                try {
                    $stmt->execute([
                        $rol_cliente, $email, $password_hash, $nombre, 
                        $apellido, $telefono, $fecha_nacimiento, $token_verificacion
                    ]);
                    
                    $user_id = $db->lastInsertId();
                    
                    // Guardar preferencias iniciales si existen
                    if (!empty($_POST['preferencias'])) {
                        $prefs = [
                            'intensidad' => $_POST['intensidad'] ?? 'media',
                            'sabores' => $_POST['sabores'] ?? [],
                            'metodo_preparacion' => $_POST['metodo'] ?? 'espreso'
                        ];
                        updateCoffeePreferences($user_id, $prefs);
                    }

                    logAudit('REGISTER', 'usuarios', $user_id);
                    
                    // Enviar email de verificación (simulado)
                    // mail($email, "Verifica tu cuenta", "Token: $token_verificacion");
                    
                    $success = true;
                    setFlashMessage('success', 'Registro exitoso. Por favor inicia sesión.');
                    redirect('/pages/login.php');
                    
                } catch (PDOException $e) {
                    $errors[] = "Error al crear cuenta. Intente nuevamente.";
                    error_log("Error registro: " . $e->getMessage());
                }
            }
        }
    }
}
$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card card-coffee">
                <div class="card-body p-5">
                    <h2 class="text-center mb-4">Crear Cuenta</h2>
                    <p class="text-center text-muted mb-4">Únete a la experiencia cafetera</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= $error ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre *</label>
                                <input type="text" name="nombre" class="form-control" required 
                                       value="<?= $_POST['nombre'] ?? '' ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido *</label>
                                <input type="text" name="apellido" class="form-control" required
                                       value="<?= $_POST['apellido'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Correo Electrónico *</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= $_POST['email'] ?? '' ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control"
                                   value="<?= $_POST['telefono'] ?? '' ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Fecha de Nacimiento</label>
                            <input type="date" name="fecha_nacimiento" class="form-control"
                                   value="<?= $_POST['fecha_nacimiento'] ?? '' ?>">
                        </div>

                        <hr class="my-4">
                        <h5>Preferencias de Café (Opcional)</h5>
                        
                        <div class="mb-3">
                            <label class="form-label">Intensidad preferida</label>
                            <select name="intensidad" class="form-select">
                                <option value="suave">Suave</option>
                                <option value="media" selected>Media</option>
                                <option value="fuerte">Fuerte</option>
                                <option value="muy_fuerte">Muy Fuerte</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Sabores que te gustan</label>
                            <div class="row">
                                <?php $sabores = ['Chocolate', 'Frutal', 'Floral', 'Especias', 'Cítrico', 'Avellana']; ?>
                                <?php foreach ($sabores as $sabor): ?>
                                <div class="col-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="sabores[]" 
                                               value="<?= strtolower($sabor) ?>" id="sabor_<?= $sabor ?>">
                                        <label class="form-check-label" for="sabor_<?= $sabor ?>"><?= $sabor ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Método de preparación favorito</label>
                            <select name="metodo" class="form-select">
                                <option value="espreso">Espresso</option>
                                <option value="prensa">Prensa Francesa</option>
                                <option value="v60">V60</option>
                                <option value="chemex">Chemex</option>
                                <option value="aeropress">AeroPress</option>
                                <option value="cold_brew">Cold Brew</option>
                            </select>
                        </div>

                        <hr class="my-4">

                        <div class="mb-3">
                            <label class="form-label">Contraseña *</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                            <div class="form-text">Mínimo 8 caracteres</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirmar Contraseña *</label>
                            <input type="password" name="password_confirm" class="form-control" required>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="terminos" required>
                            <label class="form-check-label" for="terminos">
                                Acepto los <a href="#">términos y condiciones</a>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-coffee w-100">Crear Cuenta</button>
                        
                        <div class="text-center mt-3">
                            <p class="mb-0">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>