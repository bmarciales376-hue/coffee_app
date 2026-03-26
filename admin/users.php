<?php
// admin/users.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db = getDB();

// Acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['admin_action'] ?? '';
    
    if ($action === 'toggle_status') {
        $user_id = intval($_POST['user_id']);
        $new_status = $_POST['new_status'] === '1' ? 1 : 0;
        $stmt = $db->prepare("UPDATE usuarios SET activo = ? WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        logAudit($new_status ? 'ACTIVATE_USER' : 'DEACTIVATE_USER', 'usuarios', $user_id);
        setFlashMessage('success', 'Estado actualizado');
    }
    
    if ($action === 'change_role') {
        $user_id = intval($_POST['user_id']);
        $new_role = intval($_POST['new_role']);
        $stmt = $db->prepare("UPDATE usuarios SET rol_id = ? WHERE id = ?");
        $stmt->execute([$new_role, $user_id]);
        logAudit('CHANGE_ROLE', 'usuarios', $user_id);
        setFlashMessage('success', 'Rol actualizado');
    }
    
    redirect('/admin/users.php');
}

// Filtros
$role_filter = $_GET['rol'] ?? '';
$search = $_GET['search'] ?? '';

$query = "
    SELECT u.*, r.nombre as rol_nombre 
    FROM usuarios u 
    JOIN roles r ON u.rol_id = r.id 
    WHERE 1=1
";
$params = [];

if ($role_filter) {
    $query .= " AND r.nombre = ?";
    $params[] = $role_filter;
}

if ($search) {
    $query .= " AND (u.nombre LIKE ? OR u.email LIKE ? OR u.apellido LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY u.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Obtener roles para select
$roles = $db->query("SELECT * FROM roles")->fetchAll();
$csrf_token = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <h2 class="mb-4">Gestión de Usuarios</h2>
    
    <div class="card card-coffee">
        <div class="card-body">
            <!-- Filtros -->
            <form method="GET" class="row mb-4">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Buscar..." 
                           value="<?= sanitize($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="rol" class="form-select">
                        <option value="">Todos los roles</option>
                        <?php foreach ($roles as $rol): ?>
                            <option value="<?= $rol['nombre'] ?>" <?= $role_filter === $rol['nombre'] ? 'selected' : '' ?>>
                                <?= ucfirst($rol['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-coffee w-100">Filtrar</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Nivel</th>
                            <th>Puntos</th>
                            <th>Estado</th>
                            <th>Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td>
                                <?= sanitize($u['nombre'] . ' ' . $u['apellido']) ?>
                            </td>
                            <td><?= sanitize($u['email']) ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $u['rol_nombre'] === 'administrador' ? 'danger' : 
                                    ($u['rol_nombre'] === 'barista' ? 'warning' : 
                                    ($u['rol_nombre'] === 'caficultor' ? 'success' : 'info')) 
                                ?>">
                                    <?= ucfirst($u['rol_nombre']) ?>
                                </span>
                            </td>
                            <td><?= ucfirst($u['nivel']) ?></td>
                            <td><?= $u['puntos_gamificacion'] ?></td>
                            <td>
                                <span class="badge bg-<?= $u['activo'] ? 'success' : 'secondary' ?>">
                                    <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-coffee" 
                                            data-bs-toggle="modal" data-bs-target="#roleModal<?= $u['id'] ?>">
                                        Cambiar Rol
                                    </button>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="admin_action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $u['activo'] ? '0' : '1' ?>">
                                        <button type="submit" class="btn btn-<?= $u['activo'] ? 'warning' : 'success' ?>">
                                            <?= $u['activo'] ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </div>

                                <!-- Modal Cambiar Rol -->
                                <div class="modal fade" id="roleModal<?= $u['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Cambiar Rol - <?= sanitize($u['nombre']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                    <input type="hidden" name="admin_action" value="change_role">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    
                                                    <select name="new_role" class="form-select">
                                                        <?php foreach ($roles as $rol): ?>
                                                            <option value="<?= $rol['id'] ?>" 
                                                                <?= $u['rol_id'] == $rol['id'] ? 'selected' : '' ?>>
                                                                <?= ucfirst($rol['nombre']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-coffee">Guardar</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>