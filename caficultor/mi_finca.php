<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('caficultor');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];
$flash   = getFlashMessage();

try {
    $stmt = $db->prepare("SELECT * FROM fincas WHERE usuario_id=? LIMIT 1");
    $stmt->execute([$user_id]);
    $finca = $stmt->fetch();
} catch(Exception $e){ $finca=null; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    if ($finca) {
        $stmt = $db->prepare("UPDATE fincas SET nombre=?,municipio=?,vereda=?,altitud=?,historia=? WHERE id=?");
        $stmt->execute([$_POST['nombre'],$_POST['municipio'],$_POST['vereda'],$_POST['altitud'],$_POST['historia'],$finca['id']]);
        logAudit('CAFICULTOR_EDITAR_FINCA','fincas',$finca['id']);
        setFlashMessage('success','Información de la finca actualizada.');
    } else {
        // Crear finca
        $stmt = $db->prepare("INSERT INTO fincas (usuario_id,nombre,municipio,vereda,altitud,historia) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$user_id,$_POST['nombre'],$_POST['municipio'],$_POST['vereda'],$_POST['altitud'],$_POST['historia']]);
        logAudit('CAFICULTOR_CREAR_FINCA','fincas',$db->lastInsertId());
        setFlashMessage('success','Finca registrada correctamente.');
    }
    redirect('/caficultor/mi_finca.php');
}

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width:700px;">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">🌱 <?= $finca ? 'Editar Finca' : 'Registrar Finca' ?></h2>
            <small class="text-muted">Información que aparecerá en el catálogo público</small>
        </div>
        <a href="../caficultor/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <div class="card card-coffee">
        <div class="card-body p-4">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Nombre de la finca *</label>
                        <input type="text" name="nombre" class="form-control form-control-lg" required
                               value="<?= sanitize($finca['nombre'] ?? '') ?>"
                               placeholder="Ej: Finca El Mirador">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Altitud (msnm)</label>
                        <div class="input-group">
                            <input type="number" name="altitud" class="form-control"
                                   value="<?= $finca['altitud'] ?? 1800 ?>" min="800" max="3000">
                            <span class="input-group-text">m</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Municipio *</label>
                        <input type="text" name="municipio" class="form-control" required
                               value="<?= sanitize($finca['municipio'] ?? '') ?>"
                               placeholder="Ej: Fusagasugá">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Vereda</label>
                        <input type="text" name="vereda" class="form-control"
                               value="<?= sanitize($finca['vereda'] ?? '') ?>"
                               placeholder="Ej: La Rivera">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Historia de la finca</label>
                        <small class="text-muted d-block mb-1">Cuenta la historia de tu finca, tradición familiar, filosofía de cultivo... Mínimo 120 palabras recomendado.</small>
                        <textarea name="historia" class="form-control" rows="8"
                                  placeholder="Cuéntanos la historia de tu finca y tu vocación cafetera..."><?= sanitize($finca['historia'] ?? '') ?></textarea>
                        <div class="d-flex justify-content-between mt-1">
                            <small class="text-muted">Aparecerá en el perfil de cada café de tu finca</small>
                            <small id="wordCount" class="text-muted">0 palabras</small>
                        </div>
                    </div>
                </div>

                <!-- Preview de la tarjeta -->
                <?php if ($finca): ?>
                <div class="mt-4 p-3 bg-light rounded border">
                    <h6 class="text-muted mb-2">📊 Resumen actual</h6>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="fw-bold text-coffee">
                                <?php
                                try {
                                    $nc = $db->prepare("SELECT COUNT(*) FROM cafes WHERE finca_id=? AND activo=1");
                                    $nc->execute([$finca['id']]);
                                    echo $nc->fetchColumn();
                                } catch(Exception $e){ echo '0'; }
                                ?>
                            </div>
                            <small class="text-muted">Cafés activos</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-coffee">
                                <?php
                                try {
                                    $np = $db->prepare("SELECT COUNT(*) FROM pedidos p JOIN cafes c ON c.id=p.cafe_id WHERE c.finca_id=?");
                                    $np->execute([$finca['id']]);
                                    echo $np->fetchColumn();
                                } catch(Exception $e){ echo '0'; }
                                ?>
                            </div>
                            <small class="text-muted">Total pedidos</small>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-coffee">
                                <?php
                                try {
                                    $nr = $db->prepare("SELECT ROUND(AVG(v.puntaje),1) FROM valoraciones v JOIN cafes c ON c.id=v.cafe_id WHERE c.finca_id=?");
                                    $nr->execute([$finca['id']]);
                                    echo $nr->fetchColumn() ?: '—';
                                } catch(Exception $e){ echo '—'; }
                                ?>
                            </div>
                            <small class="text-muted">Rating promedio</small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-coffee flex-grow-1 btn-lg">
                        💾 <?= $finca ? 'Guardar cambios' : 'Registrar finca' ?>
                    </button>
                    <a href="../caficultor/dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const ta = document.querySelector('textarea[name="historia"]');
const wc = document.getElementById('wordCount');
function updateCount() {
    const words = ta.value.trim().split(/\s+/).filter(w=>w).length;
    wc.textContent = words + ' palabras';
    wc.className = words < 120 ? 'text-warning small' : 'text-success small';
}
ta.addEventListener('input', updateCount);
updateCount();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>