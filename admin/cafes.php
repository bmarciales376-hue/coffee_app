<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('administrador');

$db = getDB();
$flash = getFlashMessage();

// ── ACCIONES POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $perfil = json_encode([
            'acidez'    => (int)($_POST['acidez']    ?? 5),
            'cuerpo'    => (int)($_POST['cuerpo']    ?? 5),
            'dulzor'    => (int)($_POST['dulzor']    ?? 5),
            'amargor'   => (int)($_POST['amargor']   ?? 5),
            'aroma'     => (int)($_POST['aroma']     ?? 5),
        ]);
        $stmt = $db->prepare("
            INSERT INTO cafes (finca_id, nombre, variedad, proceso, altitud, perfil_sensorial, notas_cata, descripcion, precio, stock)
            VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $_POST['finca_id'], $_POST['nombre'], $_POST['variedad'], $_POST['proceso'],
            $_POST['altitud'], $perfil, $_POST['notas_cata'], $_POST['descripcion'],
            $_POST['precio'], $_POST['stock']
        ]);
        logAudit('CREAR_CAFE', 'cafes', $db->lastInsertId());
        setFlashMessage('success', 'Café creado correctamente.');
    }

    if ($accion === 'editar') {
        $perfil = json_encode([
            'acidez'  => (int)$_POST['acidez'],  'cuerpo' => (int)$_POST['cuerpo'],
            'dulzor'  => (int)$_POST['dulzor'],  'amargor'=> (int)$_POST['amargor'],
            'aroma'   => (int)$_POST['aroma'],
        ]);
        $stmt = $db->prepare("
            UPDATE cafes SET finca_id=?, nombre=?, variedad=?, proceso=?, altitud=?,
            perfil_sensorial=?, notas_cata=?, descripcion=?, precio=?, stock=?
            WHERE id=?");
        $stmt->execute([
            $_POST['finca_id'], $_POST['nombre'], $_POST['variedad'], $_POST['proceso'],
            $_POST['altitud'], $perfil, $_POST['notas_cata'], $_POST['descripcion'],
            $_POST['precio'], $_POST['stock'], $_POST['cafe_id']
        ]);
        logAudit('EDITAR_CAFE', 'cafes', $_POST['cafe_id']);
        setFlashMessage('success', 'Café actualizado.');
    }

    if ($accion === 'toggle') {
        $stmt = $db->prepare("UPDATE cafes SET activo = NOT activo WHERE id = ?");
        $stmt->execute([$_POST['cafe_id']]);
        setFlashMessage('info', 'Estado del café actualizado.');
    }

    redirect('/admin/cafes.php');
}

// ── DATOS ────────────────────────────────────────────────────
$cafes = $db->query("
    SELECT c.*, f.nombre AS finca_nombre, f.municipio,
           COALESCE(AVG(v.puntaje),0) AS rating, COUNT(DISTINCT v.id) AS num_val
    FROM cafes c
    JOIN fincas f ON f.id = c.finca_id
    LEFT JOIN valoraciones v ON v.cafe_id = c.id
    GROUP BY c.id ORDER BY c.created_at DESC
")->fetchAll();

$fincas = $db->query("SELECT id, nombre, municipio FROM fincas ORDER BY nombre")->fetchAll();
$csrf   = generateCSRFToken();

$variedades = ['Geisha','Castillo','Caturra','Bourbon','Typica','Colombia','Tabi','Pacamara'];
$procesos   = ['Lavado','Honey','Natural','Anaeróbico'];

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'info' ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">☕ Gestión de Cafés</h2>
            <small class="text-muted"><?= count($cafes) ?> cafés registrados</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../admin/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
            <button class="btn btn-coffee btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrear">
                ➕ Nuevo Café
            </button>
        </div>
    </div>

    <!-- Tabla de cafés -->
    <div class="card card-coffee">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Café</th><th>Finca</th><th>Variedad</th><th>Proceso</th>
                            <th>Altitud</th><th>Precio</th><th>Stock</th>
                            <th>Rating</th><th>Estado</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($cafes as $c):
                        $perfil = json_decode($c['perfil_sensorial'], true) ?: [];
                    ?>
                    <tr class="<?= !$c['activo'] ? 'table-secondary' : '' ?>">
                        <td>
                            <strong><?= sanitize($c['nombre']) ?></strong>
                            <div class="small text-muted"><?= sanitize(substr($c['notas_cata'] ?? '', 0, 40)) ?>...</div>
                        </td>
                        <td class="small"><?= sanitize($c['finca_nombre']) ?><br><span class="text-muted"><?= sanitize($c['municipio']) ?></span></td>
                        <td><span class="badge bg-coffee"><?= sanitize($c['variedad'] ?? '—') ?></span></td>
                        <td><span class="badge bg-secondary"><?= sanitize($c['proceso'] ?? '—') ?></span></td>
                        <td><?= $c['altitud'] ?> m</td>
                        <td>$<?= number_format($c['precio'] ?? 0) ?></td>
                        <td>
                            <span class="badge bg-<?= ($c['stock'] ?? 0) < 5 ? 'danger' : (($c['stock'] ?? 0) < 15 ? 'warning' : 'success') ?>">
                                <?= $c['stock'] ?? 0 ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($c['num_val'] > 0): ?>
                            <span class="badge bg-warning text-dark">⭐ <?= number_format($c['rating'],1) ?></span>
                            <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $c['activo'] ? 'success' : 'secondary' ?>">
                                <?= $c['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-coffee"
                                    onclick="abrirEditar(<?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)">
                                    ✏️
                                </button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="accion"   value="toggle">
                                    <input type="hidden" name="cafe_id"  value="<?= $c['id'] ?>">
                                    <button class="btn btn-<?= $c['activo'] ? 'warning' : 'success' ?>" title="<?= $c['activo'] ? 'Desactivar' : 'Activar' ?>">
                                        <?= $c['activo'] ? '🔴' : '🟢' ?>
                                    </button>
                                </form>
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

<!-- MODAL CREAR ------------------------------------------------>
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">➕ Nuevo Café</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="accion"     value="crear">
                    <?php include __DIR__ . '/admin_cafe_form_fields.php'; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-coffee">Guardar Café</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDITAR ----------------------------------------------->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">✏️ Editar Café</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formEditar">
                <div class="modal-body" id="editarBody">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="accion"     value="editar">
                    <input type="hidden" name="cafe_id"    id="edit_cafe_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-coffee">Actualizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// ── Helpers inline ─────────────────────────────────────────
$fincasJson      = json_encode($fincas);
$variedadesJson  = json_encode($variedades);
$procesosJson    = json_encode($procesos);
?>
<script>
const FINCAS     = <?= $fincasJson ?>;
const VARIEDADES = <?= $variedadesJson ?>;
const PROCESOS   = <?= $procesosJson ?>;

function buildFormFields(prefix, data) {
    const fincaOpts = FINCAS.map(f =>
        `<option value="${f.id}" ${data && f.id==data.finca_id?'selected':''}>${f.nombre} (${f.municipio})</option>`
    ).join('');
    const varOpts = VARIEDADES.map(v =>
        `<option ${data&&v==data.variedad?'selected':''}>${v}</option>`
    ).join('');
    const proOpts = PROCESOS.map(p =>
        `<option ${data&&p==data.proceso?'selected':''}>${p}</option>`
    ).join('');
    const ps = data ? JSON.parse(data.perfil_sensorial||'{}') : {};
    const s  = (k,d=5)=> data ? (ps[k]||d) : d;

    return `
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label fw-bold">Nombre del café *</label>
        <input type="text" name="nombre" class="form-control" required value="${data?data.nombre:''}">
      </div>
      <div class="col-md-4">
        <label class="form-label fw-bold">Finca *</label>
        <select name="finca_id" class="form-select" required><option value="">Seleccionar…</option>${fincaOpts}</select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-bold">Variedad</label>
        <select name="variedad" class="form-select">${varOpts}</select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-bold">Proceso</label>
        <select name="proceso" class="form-select">${proOpts}</select>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-bold">Altitud (msnm)</label>
        <input type="number" name="altitud" class="form-control" value="${data?data.altitud:1800}">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-bold">Precio ($COP)</label>
        <input type="number" name="precio" class="form-control" value="${data?data.precio:15000}">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-bold">Stock (unidades)</label>
        <input type="number" name="stock" class="form-control" value="${data?data.stock:20}">
      </div>
      <div class="col-12">
        <label class="form-label fw-bold">Notas de cata</label>
        <input type="text" name="notas_cata" class="form-control" placeholder="Chocolate, frutos rojos, caramelo..." value="${data?data.notas_cata:''}">
      </div>
      <div class="col-12">
        <label class="form-label fw-bold">Descripción</label>
        <textarea name="descripcion" class="form-control" rows="3">${data?data.descripcion:''}</textarea>
      </div>
      <div class="col-12">
        <label class="form-label fw-bold">Perfil Sensorial (1–10)</label>
        <div class="row g-2">
          ${['acidez','cuerpo','dulzor','amargor','aroma'].map(k=>`
          <div class="col">
            <label class="form-label small text-capitalize">${k}</label>
            <div class="d-flex align-items-center gap-2">
              <input type="range" name="${k}" class="form-range" min="1" max="10" value="${s(k)}"
                     oninput="this.nextElementSibling.textContent=this.value">
              <span class="badge bg-coffee" style="min-width:28px">${s(k)}</span>
            </div>
          </div>`).join('')}
        </div>
      </div>
    </div>`;
}

function abrirEditar(cafe) {
    document.getElementById('edit_cafe_id').value = cafe.id;
    document.getElementById('editarBody').innerHTML =
        `<input type="hidden" name="csrf_token" value="<?= $csrf ?>">
         <input type="hidden" name="accion"    value="editar">
         <input type="hidden" name="cafe_id"   value="${cafe.id}">` +
        buildFormFields('edit_', cafe);
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('modalCrear').querySelector('.modal-body').innerHTML =
        `<input type="hidden" name="csrf_token" value="<?= $csrf ?>">
         <input type="hidden" name="accion"    value="crear">` +
        buildFormFields('new_', null);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>