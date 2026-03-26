<?php
// catador/nueva_cata.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('catador');

$db      = getDB();
$user_id = (int)$_SESSION['user_id'];
$flash   = getFlashMessage();

// Modo edicion
$editar_id  = isset($_GET['editar']) ? intval($_GET['editar']) : 0;
$cafe_pre   = isset($_GET['cafe_id']) ? intval($_GET['cafe_id']) : 0;
$cata_actual = null;

if ($editar_id) {
    try {
        $stmt = $db->prepare("SELECT * FROM valoraciones WHERE id = ? AND usuario_id = ?");
        $stmt->execute([$editar_id, $user_id]);
        $cata_actual = $stmt->fetch();
        if (!$cata_actual) {
            setFlashMessage('danger', 'No tienes permiso para editar esa cata.');
            redirect('/catador/mis_catas.php');
        }
    } catch (Exception $e) { redirect('/catador/mis_catas.php'); }
}

// Guardar / Actualizar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $cafe_id    = intval($_POST['cafe_id'] ?? 0);
    $puntaje    = intval($_POST['puntaje'] ?? 0);
    $comentario = trim($_POST['comentario'] ?? '');
    $notas_cata_detalle = trim($_POST['notas_cata_detalle'] ?? '');

    // Perfil sensorial de la cata (lo que el catador midio)
    $perfil_cata = json_encode([
        'acidez'    => intval($_POST['c_acidez']    ?? 5),
        'cuerpo'    => intval($_POST['c_cuerpo']    ?? 5),
        'dulzor'    => intval($_POST['c_dulzor']    ?? 5),
        'amargor'   => intval($_POST['c_amargor']   ?? 5),
        'aroma'     => intval($_POST['c_aroma']     ?? 5),
        'postgusto' => intval($_POST['c_postgusto'] ?? 5),
        'balance'   => intval($_POST['c_balance']   ?? 5),
    ]);

    if (!$cafe_id || $puntaje < 1 || $puntaje > 10) {
        setFlashMessage('danger', 'Datos incompletos. Revisa el cafe y el puntaje.');
    } else {
        try {
            if ($editar_id && $cata_actual) {
                // Editar cata existente
                $stmt = $db->prepare("
                    UPDATE valoraciones
                    SET puntaje = ?, comentario = ?, notas_cata_detalle = ?, perfil_cata = ?, updated_at = NOW()
                    WHERE id = ? AND usuario_id = ?");
                $stmt->execute([$puntaje, $comentario, $notas_cata_detalle, $perfil_cata, $editar_id, $user_id]);
                logAudit('CATADOR_EDITAR_CATA', 'valoraciones', $editar_id);
                setFlashMessage('success', 'Cata actualizada correctamente.');
            } else {
                // Verificar si ya existe una cata de este catador para ese cafe
                $chk = $db->prepare("SELECT id FROM valoraciones WHERE usuario_id = ? AND cafe_id = ?");
                $chk->execute([$user_id, $cafe_id]);
                if ($chk->fetch()) {
                    setFlashMessage('danger', 'Ya tienes una cata registrada para este cafe. Ve a "Mis Catas" para editarla.');
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO valoraciones (usuario_id, cafe_id, puntaje, comentario, notas_cata_detalle, perfil_cata)
                        VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $cafe_id, $puntaje, $comentario, $notas_cata_detalle, $perfil_cata]);
                    logAudit('CATADOR_CREAR_CATA', 'valoraciones', $db->lastInsertId());
                    setFlashMessage('success', 'Cata registrada correctamente.');
                }
            }
        } catch (Exception $e) {
            // Si las columnas nuevas no existen aun, intentar sin ellas
            try {
                if ($editar_id && $cata_actual) {
                    $stmt = $db->prepare("UPDATE valoraciones SET puntaje=?, comentario=? WHERE id=? AND usuario_id=?");
                    $stmt->execute([$puntaje, $comentario, $editar_id, $user_id]);
                } else {
                    $stmt = $db->prepare("INSERT INTO valoraciones (usuario_id, cafe_id, puntaje, comentario) VALUES (?,?,?,?)");
                    $stmt->execute([$user_id, $cafe_id, $puntaje, $comentario]);
                }
                setFlashMessage('success', 'Cata guardada (ejecuta el SQL de migracion para campos adicionales).');
            } catch (Exception $e2) {
                setFlashMessage('danger', 'Error al guardar: ' . $e2->getMessage());
            }
        }
    }
    redirect('/catador/nueva_cata.php');
}

// Lista de cafes para el select
try {
    $cafes = $db->query("
        SELECT c.id, c.nombre, c.variedad, c.proceso, c.altitud, c.perfil_sensorial, c.notas_cata,
               f.nombre AS finca_nombre, f.municipio
        FROM   cafes c
        JOIN   fincas f ON f.id = c.finca_id
        WHERE  c.activo = 1
        ORDER  BY c.nombre")->fetchAll();
} catch (Exception $e) { $cafes = []; }

// Pre-seleccionar cafe si viene por GET
$cafe_seleccionado = null;
if ($cata_actual) {
    foreach ($cafes as $ca) {
        if ($ca['id'] == $cata_actual['cafe_id']) { $cafe_seleccionado = $ca; break; }
    }
} elseif ($cafe_pre) {
    foreach ($cafes as $ca) {
        if ($ca['id'] == $cafe_pre) { $cafe_seleccionado = $ca; break; }
    }
}

$csrf = generateCSRFToken();
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width:860px;">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
        <?= sanitize($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0"><?= $editar_id ? '&#9998; Editar Cata' : '&#9733; Nueva Cata' ?></h2>
            <small class="text-muted">Evaluacion sensorial profesional</small>
        </div>
        <div class="d-flex gap-2">
            <a href="../catador/dashboard_catador.php" class="btn btn-outline-coffee btn-sm">Volver al Dashboard</a>
            <a href="../catador/mis_catas.php" class="btn btn-outline-coffee btn-sm">Mis Catas</a>
        </div>
    </div>

    <form method="POST" id="formCata">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <?php if ($editar_id): ?>
        <input type="hidden" name="editar_id" value="<?= $editar_id ?>">
        <?php endif; ?>

        <div class="row g-4">

            <!-- Panel izquierdo: seleccion de cafe -->
            <div class="col-md-5">
                <div class="card card-coffee">
                    <div class="card-header bg-coffee text-white">
                        <h6 class="mb-0">&#9749; Seleccionar Cafe</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Cafe a catar *</label>
                            <select name="cafe_id" id="cafeSelect" class="form-select" required
                                    <?= $editar_id ? 'disabled' : '' ?>
                                    onchange="actualizarInfoCafe(this.value)">
                                <option value="">Seleccionar cafe...</option>
                                <?php foreach ($cafes as $ca): ?>
                                <option value="<?= $ca['id'] ?>"
                                    data-ps='<?= htmlspecialchars($ca['perfil_sensorial'] ?? '{}', ENT_QUOTES) ?>'
                                    data-notas="<?= htmlspecialchars($ca['notas_cata'] ?? '', ENT_QUOTES) ?>"
                                    data-variedad="<?= htmlspecialchars($ca['variedad'] ?? '', ENT_QUOTES) ?>"
                                    data-proceso="<?= htmlspecialchars($ca['proceso'] ?? '', ENT_QUOTES) ?>"
                                    data-finca="<?= htmlspecialchars($ca['finca_nombre'] ?? '', ENT_QUOTES) ?>"
                                    data-municipio="<?= htmlspecialchars($ca['municipio'] ?? '', ENT_QUOTES) ?>"
                                    <?= ($cafe_seleccionado && $cafe_seleccionado['id'] == $ca['id']) ? 'selected' : '' ?>>
                                    <?= sanitize($ca['nombre']) ?> — <?= sanitize($ca['variedad'] ?? '') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($editar_id): ?>
                            <input type="hidden" name="cafe_id" value="<?= $cata_actual['cafe_id'] ?>">
                            <?php endif; ?>
                        </div>

                        <!-- Info del cafe seleccionado -->
                        <div id="infoCafe" class="p-3 rounded border" style="background:#fdf7f0;display:none;">
                            <h6 class="mb-2" id="cafeNombre" style="color:#6F4E37;"></h6>
                            <div class="small mb-2" id="cafeMeta" style="color:#9a7060;"></div>
                            <div class="mb-2">
                                <div class="small fw-bold mb-1">Perfil sensorial declarado:</div>
                                <div id="perfilDeclarado"></div>
                            </div>
                            <div class="small text-muted" id="notasCafe"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel derecho: evaluacion -->
            <div class="col-md-7">
                <div class="card card-coffee">
                    <div class="card-header bg-coffee text-white">
                        <h6 class="mb-0">&#128203; Evaluacion del Catador</h6>
                    </div>
                    <div class="card-body">

                        <!-- Puntaje global -->
                        <div class="mb-4 text-center">
                            <label class="form-label fw-bold d-block">Puntaje Global (1-10) *</label>
                            <div class="d-flex align-items-center justify-content-center gap-3">
                                <input type="range" name="puntaje" id="puntajeSlider"
                                       min="1" max="10" step="1"
                                       value="<?= $cata_actual['puntaje'] ?? 8 ?>"
                                       class="form-range" style="width:220px;"
                                       oninput="updatePuntaje(this.value)">
                                <div>
                                    <span id="puntajeNum"
                                          style="font-size:2rem;font-family:'Playfair Display',serif;color:#6F4E37;font-weight:700;line-height:1;">
                                        <?= $cata_actual['puntaje'] ?? 8 ?>
                                    </span>
                                    <span style="color:#9a7060;">/10</span>
                                </div>
                            </div>
                            <div id="etiquetaPuntaje" class="mt-1 small fw-bold"></div>
                        </div>

                        <!-- Atributos sensoriales del catador -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0">Perfil Sensorial Medido (1-10)</label>
                                <small class="text-muted">Registra lo que percibes en taza</small>
                            </div>
                            <?php
                            $cata_ps = [];
                            if ($cata_actual && !empty($cata_actual['perfil_cata'])) {
                                $cata_ps = json_decode($cata_actual['perfil_cata'], true) ?: [];
                            }
                            $atributos = [
                                'acidez'    => ['&#127819;', 'Acidez',     'Intensidad y calidad de la acidez', 'acidez'],
                                'cuerpo'    => ['&#128170;', 'Cuerpo',     'Peso y textura en boca',           'cuerpo'],
                                'dulzor'    => ['&#127855;', 'Dulzor',     'Dulzor natural percibido',         'dulzor'],
                                'amargor'   => ['&#9749;',   'Amargor',    'Amargor y astringencia',           'amargor'],
                                'aroma'     => ['&#127800;', 'Aroma',      'Intensidad y complejidad olfativa','aroma'],
                                'postgusto' => ['&#128065;', 'Postgusto',  'Duracion y calidad del final',     'postgusto'],
                                'balance'   => ['&#9878;',   'Balance',    'Equilibrio entre todos los atributos','balance'],
                            ];
                            ?>
                            <div class="row g-2" id="atributosGrid">
                                <?php foreach ($atributos as $key => [$ico,$lab,$desc,$name]): 
                                    $val = $cata_ps[$key] ?? 5;
                                ?>
                                <div class="col-12">
                                    <div class="d-flex align-items-center gap-3">
                                        <div style="width:90px;font-size:0.82rem;" class="d-flex align-items-center gap-1">
                                            <span><?= $ico ?></span>
                                            <span class="fw-bold"><?= $lab ?></span>
                                        </div>
                                        <input type="range" name="c_<?= $key ?>" class="form-range flex-grow-1 attr-slider"
                                               min="1" max="10" value="<?= $val ?>"
                                               title="<?= $desc ?>"
                                               oninput="updateAttr('lbl_<?= $key ?>',this.value)">
                                        <span id="lbl_<?= $key ?>" class="badge bg-coffee" style="min-width:32px;"><?= $val ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Notas de cata detalladas -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Notas de Cata Detectadas</label>
                            <input type="text" name="notas_cata_detalle" class="form-control"
                                   value="<?= sanitize($cata_actual['notas_cata_detalle'] ?? '') ?>"
                                   placeholder="Ej: Cereza madura, chocolate oscuro, mandarina, caramelo...">
                            <small class="text-muted">Separa con comas. Describe lo que percibes.</small>
                        </div>

                        <!-- Comentario profesional -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Comentario Profesional</label>
                            <textarea name="comentario" class="form-control" rows="4"
                                      placeholder="Descripcion detallada de la experiencia de cata, defectos encontrados, recomendaciones de metodo de preparacion, potencial del cafe..."><?= sanitize($cata_actual['comentario'] ?? '') ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-coffee flex-grow-1">
                                &#9733; <?= $editar_id ? 'Actualizar Cata' : 'Registrar Cata' ?>
                            </button>
                            <a href="../catador/dashboard_catador.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
var CAFES_DATA = <?= json_encode(array_map(function($ca) {
    return [
        'id'        => $ca['id'],
        'nombre'    => $ca['nombre'],
        'variedad'  => $ca['variedad'] ?? '',
        'proceso'   => $ca['proceso'] ?? '',
        'finca'     => $ca['finca_nombre'],
        'municipio' => $ca['municipio'],
        'notas'     => $ca['notas_cata'] ?? '',
        'ps'        => json_decode($ca['perfil_sensorial'] ?? '{}', true) ?: [],
    ];
}, $cafes)) ?>;

var ETIQUETAS = {
    1:'Defectuoso',2:'Muy bajo',3:'Bajo',4:'Regular',
    5:'Aceptable',6:'Bueno',7:'Muy bueno',8:'Excelente',9:'Sobresaliente',10:'Perfecto'
};

function updatePuntaje(v) {
    document.getElementById('puntajeNum').textContent = v;
    var el = document.getElementById('etiquetaPuntaje');
    el.textContent = ETIQUETAS[v] || '';
    el.style.color = v >= 8 ? '#3a9b65' : (v >= 6 ? '#e8a020' : '#c94040');
}

function updateAttr(lblId, v) {
    document.getElementById(lblId).textContent = v;
}

function actualizarInfoCafe(cafeId) {
    var info = document.getElementById('infoCafe');
    if (!cafeId) { info.style.display = 'none'; return; }

    var cafe = null;
    for (var i = 0; i < CAFES_DATA.length; i++) {
        if (CAFES_DATA[i].id == cafeId) { cafe = CAFES_DATA[i]; break; }
    }
    if (!cafe) { info.style.display = 'none'; return; }

    document.getElementById('cafeNombre').textContent = cafe.nombre;
    document.getElementById('cafeMeta').innerHTML =
        '&#127807; ' + cafe.finca + ', ' + cafe.municipio + ' &bull; ' +
        cafe.variedad + ' &bull; ' + cafe.proceso;

    // Perfil declarado en barras pequeñas
    var psHtml = '';
    var psAttrs = ['acidez','cuerpo','dulzor','amargor','aroma'];
    for (var j = 0; j < psAttrs.length; j++) {
        var a = psAttrs[j];
        var v = cafe.ps[a] || 5;
        psHtml += '<div style="display:flex;align-items:center;gap:6px;margin-bottom:3px;">' +
            '<span style="width:56px;font-size:0.7rem;color:#9a7060;">' + a.charAt(0).toUpperCase()+a.slice(1) + '</span>' +
            '<div style="flex:1;height:5px;background:rgba(139,94,60,0.15);border-radius:3px;">' +
            '<div style="width:' + (v*10) + '%;height:100%;background:#8B5E3C;border-radius:3px;"></div></div>' +
            '<span style="font-size:0.7rem;width:14px;">' + v + '</span></div>';
    }
    document.getElementById('perfilDeclarado').innerHTML = psHtml;
    document.getElementById('notasCafe').textContent = cafe.notas ? '"' + cafe.notas + '"' : '';
    info.style.display = 'block';
}

// Init
updatePuntaje(document.getElementById('puntajeSlider').value);
<?php if ($cafe_seleccionado): ?>
actualizarInfoCafe(<?= $cafe_seleccionado['id'] ?>);
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>