<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db    = getDB();
$flash = getFlashMessage();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $stmt = $db->prepare("INSERT INTO fincas (usuario_id, nombre, municipio, vereda, altitud, historia) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$_POST['usuario_id'],$_POST['nombre'],$_POST['municipio'],$_POST['vereda'],$_POST['altitud'],$_POST['historia']]);
        logAudit('CREAR_FINCA','fincas',$db->lastInsertId());
        setFlashMessage('success','Finca creada correctamente.');
    }
    if ($accion === 'editar') {
        $stmt = $db->prepare("UPDATE fincas SET usuario_id=?,nombre=?,municipio=?,vereda=?,altitud=?,historia=? WHERE id=?");
        $stmt->execute([$_POST['usuario_id'],$_POST['nombre'],$_POST['municipio'],$_POST['vereda'],$_POST['altitud'],$_POST['historia'],$_POST['finca_id']]);
        logAudit('EDITAR_FINCA','fincas',$_POST['finca_id']);
        setFlashMessage('success','Finca actualizada.');
    }
    redirect('/admin/fincas.php');
}

$fincas = $db->query("
    SELECT f.*, u.nombre AS propietario_nombre, u.apellido AS propietario_apellido,
           COUNT(c.id) AS num_cafes
    FROM fincas f
    LEFT JOIN usuarios u ON u.id = f.usuario_id
    LEFT JOIN cafes c ON c.finca_id = f.id
    GROUP BY f.id ORDER BY f.created_at DESC
")->fetchAll();

$caficultores = $db->query("
    SELECT u.id, u.nombre, u.apellido FROM usuarios u
    JOIN roles r ON r.id = u.rol_id WHERE r.nombre='caficultor' AND u.activo=1
")->fetchAll();

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">🌱 Gestión de Fincas</h2>
            <small class="text-muted"><?= count($fincas) ?> fincas registradas</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../admin/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
            <button class="btn btn-coffee btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrear">➕ Nueva Finca</button>
        </div>
    </div>

    <div class="row g-4">
    <?php foreach ($fincas as $f): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card card-coffee h-100">
            <div class="card-header bg-coffee text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">🌿 <?= sanitize($f['nombre']) ?></h6>
                <span class="badge bg-light text-dark"><?= $f['num_cafes'] ?> cafés</span>
            </div>
            <div class="card-body">
                <table class="table table-sm mb-3">
                    <tr><th class="small">Municipio</th><td class="small"><?= sanitize($f['municipio']) ?></td></tr>
                    <tr><th class="small">Vereda</th>   <td class="small"><?= sanitize($f['vereda'] ?? '—') ?></td></tr>
                    <tr><th class="small">Altitud</th>  <td class="small"><?= $f['altitud'] ?? '—' ?> msnm</td></tr>
                    <tr><th class="small">Propietario</th>
                        <td class="small"><?= $f['propietario_nombre'] ? sanitize($f['propietario_nombre'].' '.$f['propietario_apellido']) : '<span class="text-muted">Sin asignar</span>' ?></td>
                    </tr>
                </table>
                <?php if ($f['historia']): ?>
                <p class="small text-muted"><?= sanitize(substr($f['historia'],0,120)) ?>…</p>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <button class="btn btn-outline-coffee btn-sm w-100"
                    onclick="abrirEditar(<?= htmlspecialchars(json_encode($f), ENT_QUOTES) ?>)">
                    ✏️ Editar
                </button>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<?php
$caficultoresJson = json_encode($caficultores);
function modalFinca($id,$csrf,$caficultoresJson,$finca=null) {
    $data = $finca ? htmlspecialchars(json_encode($finca),ENT_QUOTES) : 'null';
    echo '';
}
?>

<!-- Modal Crear -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">➕ Nueva Finca</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body" id="bodyCrear"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-coffee">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">✏️ Editar Finca</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body" id="bodyEditar"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-coffee">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const CAFICULTORES = <?= $caficultoresJson ?>;
const CSRF         = '<?= $csrf ?>';

function buildFincaFields(accion, data) {
    const opts = CAFICULTORES.map(c =>
        `<option value="${c.id}" ${data&&c.id==data.usuario_id?'selected':''}>${c.nombre} ${c.apellido}</option>`
    ).join('');
    const v = k => data ? (data[k]||'') : '';
    return `
        <input type="hidden" name="csrf_token" value="${CSRF}">
        <input type="hidden" name="accion"     value="${accion}">
        ${accion==='editar'?`<input type="hidden" name="finca_id" value="${data.id}">` : ''}
        <div class="mb-3">
            <label class="form-label fw-bold">Nombre de la finca *</label>
            <input type="text" name="nombre" class="form-control" required value="${v('nombre')}">
        </div>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label fw-bold">Municipio *</label>
                <input type="text" name="municipio" class="form-control" required value="${v('municipio')}">
            </div>
            <div class="col-6">
                <label class="form-label fw-bold">Vereda</label>
                <input type="text" name="vereda" class="form-control" value="${v('vereda')}">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold">Altitud (msnm)</label>
            <input type="number" name="altitud" class="form-control" value="${v('altitud')||1800}">
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold">Caficultor propietario</label>
            <select name="usuario_id" class="form-select">
                <option value="">Sin asignar</option>${opts}
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-bold">Historia de la finca</label>
            <textarea name="historia" class="form-control" rows="4">${v('historia')}</textarea>
        </div>`;
}

document.getElementById('bodyCrear').innerHTML = buildFincaFields('crear', null);

function abrirEditar(finca) {
    document.getElementById('bodyEditar').innerHTML = buildFincaFields('editar', finca);
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>