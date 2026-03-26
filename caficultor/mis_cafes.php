<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('caficultor');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];
$flash   = getFlashMessage();

// Obtener finca del caficultor
$finca = null;
try {
    $stmt = $db->prepare("SELECT id, nombre, municipio FROM fincas WHERE usuario_id=? LIMIT 1");
    $stmt->execute([$user_id]);
    $finca = $stmt->fetch();
} catch(Exception $e){}

$finca_id = $finca['id'] ?? 0;

// ── ACCIONES ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    if (!$finca_id) { setFlashMessage('danger','Necesitas una finca registrada.'); redirect('/caficultor/mis_cafes.php'); }
    $accion = $_POST['accion'] ?? '';

    $perfil = json_encode([
        'acidez'  => (int)($_POST['acidez']  ?? 5), 'cuerpo'  => (int)($_POST['cuerpo']  ?? 5),
        'dulzor'  => (int)($_POST['dulzor']  ?? 5), 'amargor' => (int)($_POST['amargor'] ?? 5),
        'aroma'   => (int)($_POST['aroma']   ?? 5),
    ]);

    if ($accion === 'crear') {
        $stmt = $db->prepare("INSERT INTO cafes (finca_id,nombre,variedad,proceso,altitud,perfil_sensorial,notas_cata,descripcion,precio,stock) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$finca_id,$_POST['nombre'],$_POST['variedad'],$_POST['proceso'],$_POST['altitud'],$perfil,$_POST['notas_cata'],$_POST['descripcion'],$_POST['precio'],$_POST['stock']]);
        logAudit('CAFICULTOR_CREAR_CAFE','cafes',$db->lastInsertId());
        setFlashMessage('success','Café creado y agregado al catálogo.');
    }
    if ($accion === 'editar') {
        // Verificar que el café pertenece a su finca
        $chk = $db->prepare("SELECT id FROM cafes WHERE id=? AND finca_id=?");
        $chk->execute([$_POST['cafe_id'],$finca_id]);
        if ($chk->fetch()) {
            $stmt = $db->prepare("UPDATE cafes SET nombre=?,variedad=?,proceso=?,altitud=?,perfil_sensorial=?,notas_cata=?,descripcion=?,precio=?,stock=? WHERE id=?");
            $stmt->execute([$_POST['nombre'],$_POST['variedad'],$_POST['proceso'],$_POST['altitud'],$perfil,$_POST['notas_cata'],$_POST['descripcion'],$_POST['precio'],$_POST['stock'],$_POST['cafe_id']]);
            logAudit('CAFICULTOR_EDITAR_CAFE','cafes',$_POST['cafe_id']);
            setFlashMessage('success','Café actualizado.');
        }
    }
    if ($accion === 'toggle') {
        $chk = $db->prepare("SELECT id FROM cafes WHERE id=? AND finca_id=?");
        $chk->execute([$_POST['cafe_id'],$finca_id]);
        if ($chk->fetch()) {
            $db->prepare("UPDATE cafes SET activo=NOT activo WHERE id=?")->execute([$_POST['cafe_id']]);
        }
    }
    redirect('/caficultor/mis_cafes.php');
}

// ── DATOS ────────────────────────────────────────────────────
$mis_cafes = [];
if ($finca_id) {
    $stmt = $db->prepare("
        SELECT c.*, ROUND(AVG(v.puntaje),1) AS rating, COUNT(DISTINCT v.id) AS num_val,
               COUNT(DISTINCT p.id) AS num_pedidos
        FROM cafes c
        LEFT JOIN valoraciones v ON v.cafe_id=c.id
        LEFT JOIN pedidos p ON p.cafe_id=c.id
        WHERE c.finca_id=?
        GROUP BY c.id ORDER BY c.activo DESC, c.nombre");
    $stmt->execute([$finca_id]);
    $mis_cafes = $stmt->fetchAll();
}

$csrf = generateCSRFToken();
$variedades = ['Geisha','Castillo','Caturra','Bourbon','Typica','Colombia','Tabi','Pacamara','Otro'];
$procesos   = ['Lavado','Honey','Natural','Anaeróbico'];

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">☕ Mis Cafés</h2>
            <small class="text-muted">
                <?php if ($finca): ?>
                    Finca <?= sanitize($finca['nombre']) ?> · <?= count($mis_cafes) ?> cafés registrados
                <?php else: ?>
                    <span class="text-danger">⚠️ No tienes finca registrada. Contacta al administrador.</span>
                <?php endif; ?>
            </small>
        </div>
        <div class="d-flex gap-2">
            <a href="../caficultor/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
            <?php if ($finca): ?>
            <button class="btn btn-coffee btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrear">
                ➕ Nuevo Café
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($mis_cafes)): ?>
    <div class="text-center py-5 text-muted">
        <div style="font-size:4rem;">🌱</div>
        <h4 class="mt-3">¡Agrega tu primer café!</h4>
        <p>Registra los cafés que produces en tu finca para que aparezcan en el catálogo.</p>
    </div>
    <?php else: ?>
    <div class="row g-4">
    <?php foreach($mis_cafes as $cafe):
        $ps = json_decode($cafe['perfil_sensorial']??'{}',true)?:[];
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card card-coffee h-100 <?= !$cafe['activo']?'border-secondary opacity-75':'' ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong><?= sanitize($cafe['nombre']) ?></strong>
                <span class="badge bg-<?= $cafe['activo']?'success':'secondary' ?>">
                    <?= $cafe['activo']?'Activo':'Inactivo' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <span class="badge bg-coffee"><?= sanitize($cafe['variedad']??'') ?></span>
                    <span class="badge bg-secondary"><?= sanitize($cafe['proceso']??'') ?></span>
                    <span class="badge bg-light text-dark border"><?= $cafe['altitud'] ?> msnm</span>
                </div>

                <!-- Mini perfil sensorial -->
                <div class="row text-center small mb-3 g-1">
                    <?php foreach(['acidez','cuerpo','dulzor','amargor'] as $k): ?>
                    <div class="col-3">
                        <div class="text-muted" style="font-size:10px;"><?= ucfirst($k) ?></div>
                        <div class="fw-bold"><?= $ps[$k]??'-' ?></div>
                        <div class="progress" style="height:3px;">
                            <div class="progress-bar bg-coffee" style="width:<?= ($ps[$k]??5)*10 ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <p class="small text-muted mb-2">
                    <em><?= sanitize(substr($cafe['notas_cata']??'',0,60)) ?>…</em>
                </p>

                <div class="d-flex justify-content-between small">
                    <span>📦 <?= $cafe['num_pedidos'] ?> pedidos</span>
                    <?php if ($cafe['num_val']>0): ?>
                    <span>⭐ <?= $cafe['rating'] ?> (<?= $cafe['num_val'] ?>)</span>
                    <?php else: ?><span class="text-muted">Sin rating</span><?php endif; ?>
                    <span>💰 $<?= number_format($cafe['precio']??0) ?></span>
                </div>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-outline-coffee btn-sm flex-grow-1"
                    onclick="abrirEditar(<?= htmlspecialchars(json_encode($cafe),ENT_QUOTES) ?>)">
                    ✏️ Editar
                </button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="accion"     value="toggle">
                    <input type="hidden" name="cafe_id"    value="<?= $cafe['id'] ?>">
                    <button class="btn btn-<?= $cafe['activo']?'warning':'success' ?> btn-sm" title="<?= $cafe['activo']?'Desactivar':'Activar' ?>">
                        <?= $cafe['activo']?'🔴':'🟢' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Crear -->
<div class="modal fade" id="modalCrear" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">➕ Nuevo Café</h5>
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-coffee text-white">
                <h5 class="modal-title">✏️ Editar Café</h5>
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
const VARIEDADES = <?= json_encode($variedades) ?>;
const PROCESOS   = <?= json_encode($procesos) ?>;
const CSRF       = '<?= $csrf ?>';

function buildForm(accion, data) {
    const v  = k => data ? (data[k]||'') : '';
    const ps = data ? JSON.parse(data.perfil_sensorial||'{}') : {};
    const s  = k => data ? (ps[k]||5) : 5;
    const varOpts = VARIEDADES.map(x=>`<option ${v('variedad')===x?'selected':''}>${x}</option>`).join('');
    const proOpts = PROCESOS.map(x=>`<option ${v('proceso')===x?'selected':''}>${x}</option>`).join('');
    return `
        <input type="hidden" name="csrf_token" value="${CSRF}">
        <input type="hidden" name="accion"     value="${accion}">
        ${accion==='editar'?`<input type="hidden" name="cafe_id" value="${data.id}">`:''}
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label fw-bold">Nombre *</label>
            <input type="text" name="nombre" class="form-control" required value="${v('nombre')}">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold">Altitud (msnm)</label>
            <input type="number" name="altitud" class="form-control" value="${v('altitud')||1800}">
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold">Variedad</label>
            <select name="variedad" class="form-select">${varOpts}</select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-bold">Proceso</label>
            <select name="proceso" class="form-select">${proOpts}</select>
          </div>
          <div class="col-md-2">
            <label class="form-label fw-bold">Precio</label>
            <input type="number" name="precio" class="form-control" value="${v('precio')||15000}">
          </div>
          <div class="col-md-2">
            <label class="form-label fw-bold">Stock</label>
            <input type="number" name="stock" class="form-control" value="${v('stock')||20}">
          </div>
          <div class="col-12">
            <label class="form-label fw-bold">Notas de cata</label>
            <input type="text" name="notas_cata" class="form-control" value="${v('notas_cata')}" placeholder="Chocolate, frutas, caramelo…">
          </div>
          <div class="col-12">
            <label class="form-label fw-bold">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="3">${v('descripcion')}</textarea>
          </div>
          <div class="col-12">
            <label class="form-label fw-bold">Perfil Sensorial (1-10)</label>
            <div class="row g-2">
              ${['acidez','cuerpo','dulzor','amargor','aroma'].map(k=>`
              <div class="col">
                <label class="form-label small text-capitalize">${k}</label>
                <div class="d-flex align-items-center gap-2">
                  <input type="range" name="${k}" min="1" max="10" value="${s(k)}" class="form-range"
                         oninput="this.nextElementSibling.textContent=this.value">
                  <span class="badge bg-coffee">${s(k)}</span>
                </div>
              </div>`).join('')}
            </div>
          </div>
        </div>`;
}

document.getElementById('bodyCrear').innerHTML = buildForm('crear', null);

function abrirEditar(cafe) {
    document.getElementById('bodyEditar').innerHTML = buildForm('editar', cafe);
    new bootstrap.Modal(document.getElementById('modalEditar')).show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>