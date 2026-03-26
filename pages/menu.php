<?php
// pages/menu.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Filtros
$filtro_proceso = $_GET['proceso'] ?? '';
$filtro_variedad = $_GET['variedad'] ?? '';
$filtro_sabor = $_GET['sabor'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';
$cafe_id = $_GET['cafe'] ?? null;

// Construir query
$params = [];
$where = ["c.activo = 1"];

if ($filtro_proceso) {
    $where[] = "c.proceso = ?";
    $params[] = $filtro_proceso;
}
if ($filtro_variedad) {
    $where[] = "c.variedad = ?";
    $params[] = $filtro_variedad;
}
if ($busqueda) {
    $where[] = "(c.nombre LIKE ? OR c.notas_cata LIKE ? OR f.nombre LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$sql = "
    SELECT c.*, f.nombre as finca_nombre, f.municipio, f.vereda, f.historia as finca_historia,
           c.historia_caficultor, c.audio_url,
           AVG(v.puntaje) as rating_avg, COUNT(v.id) as num_valoraciones
    FROM cafes c
    JOIN fincas f ON c.finca_id = f.id
    LEFT JOIN valoraciones v ON v.cafe_id = c.id
    WHERE " . implode(' AND ', $where) . "
    GROUP BY c.id
    ORDER BY c.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$cafes = $stmt->fetchAll();

// Si hay un café específico seleccionado, obtener trazabilidad
$trazabilidad = [];
if ($cafe_id) {
    $stmt = $db->prepare("SELECT * FROM trazabilidad WHERE cafe_id = ? ORDER BY orden");
    $stmt->execute([$cafe_id]);
    $trazabilidad = $stmt->fetchAll();
}

// Opciones de filtro
$procesos = $db->query("SELECT DISTINCT proceso FROM cafes WHERE activo = 1")->fetchAll(PDO::FETCH_COLUMN);
$variedades = $db->query("SELECT DISTINCT variedad FROM cafes WHERE activo = 1")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar de filtros -->
        <div class="col-md-3">
            <div class="card card-coffee mb-4">
                <div class="card-header">
                    <h5 class="mb-0">🔍 Filtrar</h5>
                </div>
                <div class="card-body">
                    <form method="GET">
                        <div class="mb-3">
                            <label class="form-label">Buscar</label>
                            <input type="text" name="busqueda" class="form-control" 
                                   value="<?= sanitize($busqueda) ?>" placeholder="Nombre, sabor, finca...">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Proceso</label>
                            <select name="proceso" class="form-select">
                                <option value="">Todos</option>
                                <?php foreach ($procesos as $p): ?>
                                <option value="<?= $p ?>" <?= $filtro_proceso === $p ? 'selected' : '' ?>>
                                    <?= $p ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Variedad</label>
                            <select name="variedad" class="form-select">
                                <option value="">Todas</option>
                                <?php foreach ($variedades as $v): ?>
                                <option value="<?= $v ?>" <?= $filtro_variedad === $v ? 'selected' : '' ?>>
                                    <?= $v ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-coffee w-100">Aplicar filtros</button>
                        <a href="menu.php" class="btn btn-outline-secondary w-100 mt-2">Limpiar</a>
                    </form>
                </div>
            </div>
            
            <?php if (isAuthenticated()): ?>
            <a href="recomendacion.php" class="btn btn-success w-100 mb-3">
                <i class="fas fa-magic"></i> Obtener recomendación
            </a>
            <?php endif; ?>
        </div>

        <!-- Grid de cafés -->
        <div class="col-md-9">
            <h2 class="mb-4">☕ Nuestros Cafés</h2>
            
            <?php if (empty($cafes)): ?>
            <div class="alert alert-info">No se encontraron cafés con los filtros seleccionados.</div>
            <?php endif; ?>

            <div class="row g-4">
                <?php foreach ($cafes as $cafe): 
                    $perfil = json_decode($cafe['perfil_sensorial'], true);
                    $isSelected = ($cafe_id == $cafe['id']);
                ?>
                <div class="col-md-6 <?= $isSelected ? 'order-first' : '' ?>">
                    <div class="card card-coffee h-100 <?= $isSelected ? 'border-primary border-3' : '' ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?= sanitize($cafe['nombre']) ?></h5>
                                <?php if ($cafe['rating_avg']): ?>
                                <span class="badge bg-warning text-dark">
                                    ⭐ <?= number_format($cafe['rating_avg'], 1) ?> (<?= $cafe['num_valoraciones'] ?>)
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="text-muted small mb-2">
                                <?= sanitize($cafe['finca_nombre']) ?> · <?= $cafe['altitud'] ?>m
                            </p>
                            
                            <!-- Badges -->
                            <div class="mb-3">
                                <span class="badge bg-coffee"><?= $cafe['variedad'] ?></span>
                                <span class="badge bg-secondary"><?= $cafe['proceso'] ?></span>
                                <?php if ($cafe['stock'] < 10): ?>
                                <span class="badge bg-danger">¡Quedan pocas unidades!</span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Perfil sensorial mini -->
                            <div class="row text-center small mb-3">
                                <div class="col">
                                    <div class="text-muted">Acidez</div>
                                    <div class="fw-bold"><?= $perfil['acidez'] ?? '-' ?>/10</div>
                                </div>
                                <div class="col">
                                    <div class="text-muted">Cuerpo</div>
                                    <div class="fw-bold"><?= $perfil['cuerpo'] ?? '-' ?>/10</div>
                                </div>
                                <div class="col">
                                    <div class="text-muted">Dulzor</div>
                                    <div class="fw-bold"><?= $perfil['dulzor'] ?? '-' ?>/10</div>
                                </div>
                            </div>
                            
                            <p class="small"><?= sanitize(substr($cafe['descripcion'], 0, 120)) ?>...</p>
                            
                            <!-- Notas de cata -->
                            <div class="mb-3">
                                <?php foreach (explode(',', $cafe['notas_cata']) as $nota): ?>
                                <span class="preference-tag"><?= trim(sanitize($nota)) ?></span>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="h5 text-coffee mb-0">$<?= number_format($cafe['precio']) ?></span>
                                <div class="btn-group">
                                    <a href="?cafe=<?= $cafe['id'] ?>" class="btn btn-outline-coffee btn-sm">
                                        Trazabilidad
                                    </a>
                                    <?php if (isAuthenticated() && $_SESSION['user_role'] === 'cliente'): ?>
                                    <a href="pedido.php?cafe=<?= $cafe['id'] ?>" class="btn btn-coffee btn-sm">
                                        Ordenar
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- DETALLE COMPLETO: Radar + Historia + Audio + Trazabilidad -->
                        <?php if ($isSelected): ?>
                        <div class="card-footer p-0">

                            <!-- TABS DE NAVEGACIÓN -->
                            <ul class="nav nav-tabs nav-fill border-0 bg-light" id="tabs-cafe-<?= $cafe['id'] ?>" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active small" data-bs-toggle="tab"
                                        data-bs-target="#tab-perfil-<?= $cafe['id'] ?>" type="button">
                                        📊 Perfil sensorial
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link small" data-bs-toggle="tab"
                                        data-bs-target="#tab-historia-<?= $cafe['id'] ?>" type="button">
                                        📖 Historia
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link small" data-bs-toggle="tab"
                                        data-bs-target="#tab-trazabilidad-<?= $cafe['id'] ?>" type="button">
                                        🌱 Trazabilidad
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content p-3">

                                <!-- TAB 1: PERFIL SENSORIAL CON GRÁFICO RADAR -->
                                <div class="tab-pane fade show active" id="tab-perfil-<?= $cafe['id'] ?>">
                                    <?php $perfil_d = json_decode($cafe['perfil_sensorial'], true); ?>
                                    <div class="row align-items-center">
                                        <div class="col-6 text-center">
                                            <canvas id="radarDetail<?= $cafe['id'] ?>" width="220" height="220"></canvas>
                                        </div>
                                        <div class="col-6">
                                            <?php
                                            $atributos = [
                                                'acidez'     => ['🍋', 'Acidez',    $perfil_d['acidez']    ?? 5],
                                                'cuerpo'     => ['💪', 'Cuerpo',    $perfil_d['cuerpo']    ?? 5],
                                                'dulzor'     => ['🍯', 'Dulzor',    $perfil_d['dulzor']    ?? 5],
                                                'amargor'    => ['☕', 'Amargor',   $perfil_d['amargor']   ?? 5],
                                                'aroma'      => ['🌸', 'Aroma',     $perfil_d['aroma']     ?? 5],
                                            ];
                                            foreach ($atributos as $k => $a): ?>
                                            <div class="mb-2">
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span><?= $a[0] ?> <?= $a[1] ?></span>
                                                    <strong><?= $a[2] ?>/10</strong>
                                                </div>
                                                <div class="progress" style="height:6px;">
                                                    <div class="progress-bar bg-coffee" style="width:<?= ($a[2] * 10) ?>%"></div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                            <p class="small text-muted mt-3 mb-0">
                                                <em><?= sanitize($cafe['notas_cata']) ?></em>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 2: HISTORIA DEL CAFICULTOR + AUDIO -->
                                <div class="tab-pane fade" id="tab-historia-<?= $cafe['id'] ?>">
                                    <div class="historia-caficultor">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <div class="avatar-finca">☕</div>
                                            <div>
                                                <h6 class="mb-0"><?= sanitize($cafe['finca_nombre']) ?></h6>
                                                <small class="text-muted"><?= sanitize($cafe['municipio']) ?> · <?= $cafe['altitud'] ?> msnm</small>
                                            </div>
                                        </div>

                                        <!-- Historia del caficultor (120+ palabras) -->
                                        <?php if (!empty($cafe['historia_caficultor'])): ?>
                                        <div class="historia-texto p-3 rounded border-start border-3 border-coffee mb-3">
                                            <p class="small mb-0" style="line-height:1.7;">
                                                <?= nl2br(sanitize($cafe['historia_caficultor'])) ?>
                                            </p>
                                        </div>
                                        <?php else: ?>
                                        <p class="small text-muted"><?= sanitize($cafe['finca_historia']) ?></p>
                                        <?php endif; ?>

                                        <!-- Reproductor de audio (si existe) -->
                                        <?php if (!empty($cafe['audio_url'])): ?>
                                        <div class="audio-caficultor mt-3 p-3 bg-light rounded">
                                            <p class="small fw-bold mb-2">🎙️ Escucha la historia del caficultor:</p>
                                            <audio controls class="w-100" style="height:36px;">
                                                <source src="<?= sanitize($cafe['audio_url']) ?>" type="audio/mpeg">
                                                Tu navegador no soporta audio HTML5.
                                            </audio>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Datos técnicos del café -->
                                        <div class="mt-3">
                                            <div class="row g-2 text-center">
                                                <div class="col-4">
                                                    <div class="dato-tecnico p-2 rounded bg-light">
                                                        <div class="small text-muted">Variedad</div>
                                                        <div class="fw-bold small"><?= sanitize($cafe['variedad']) ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="dato-tecnico p-2 rounded bg-light">
                                                        <div class="small text-muted">Proceso</div>
                                                        <div class="fw-bold small"><?= sanitize($cafe['proceso']) ?></div>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="dato-tecnico p-2 rounded bg-light">
                                                        <div class="small text-muted">Altitud</div>
                                                        <div class="fw-bold small"><?= $cafe['altitud'] ?> m</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 3: LÍNEA DE TIEMPO DE TRAZABILIDAD -->
                                <div class="tab-pane fade" id="tab-trazabilidad-<?= $cafe['id'] ?>">
                                    <?php if (!empty($trazabilidad)): ?>

                                    <!-- Barra de progreso horizontal -->
                                    <?php
                                    $etapas_config = [
                                        'cosecha'        => ['🌿', 'Cosecha',        'bg-success'],
                                        'procesamiento'  => ['⚙️',  'Procesamiento',  'bg-info'],
                                        'tostion'        => ['🔥', 'Tostión',         'bg-warning'],
                                        'taza'           => ['☕', 'Taza',            'bg-coffee'],
                                    ];
                                    $etapas_presentes = array_column($trazabilidad, 'etapa');
                                    ?>
                                    <div class="timeline-horizontal mb-4">
                                        <?php foreach ($etapas_config as $k => $ec):
                                            $activa = in_array($k, $etapas_presentes);
                                        ?>
                                        <div class="timeline-step <?= $activa ? 'activa' : 'inactiva' ?>">
                                            <div class="step-icon <?= $activa ? $ec[2] : 'bg-secondary' ?>">
                                                <?= $ec[0] ?>
                                            </div>
                                            <div class="step-label"><?= $ec[1] ?></div>
                                            <?php if ($k !== 'taza'): ?>
                                            <div class="step-connector <?= $activa ? 'activo' : '' ?>"></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <!-- Detalle de cada etapa -->
                                    <div class="timeline-vertical">
                                        <?php foreach ($trazabilidad as $i => $etapa):
                                            $cfg = $etapas_config[$etapa['etapa']] ?? ['📌', ucfirst($etapa['etapa']), 'bg-secondary'];
                                        ?>
                                        <div class="timeline-item-v">
                                            <div class="timeline-dot <?= $cfg[2] ?>">
                                                <span><?= $cfg[0] ?></span>
                                            </div>
                                            <div class="timeline-body">
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <span class="badge <?= $cfg[2] ?> text-white"><?= $cfg[1] ?></span>
                                                    <small class="text-muted">
                                                        📅 <?= date('d/m/Y', strtotime($etapa['fecha'])) ?>
                                                    </small>
                                                </div>
                                                <p class="small mb-1"><?= sanitize($etapa['descripcion']) ?></p>
                                                <small class="text-muted">
                                                    👤 <?= sanitize($etapa['responsable']) ?>
                                                </small>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <p>⏳ Trazabilidad no disponible aún para este café.</p>
                                    </div>
                                    <?php endif; ?>
                                </div>

                            </div><!-- /tab-content -->
                        </div><!-- /card-footer -->
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* ---- Radar / perfil ---- */
.bg-coffee { background-color: var(--color-primary, #6F4E37) !important; }
.border-coffee { border-color: var(--color-primary, #6F4E37) !important; }
.border-3 { border-width: 3px !important; }
.progress-bar.bg-coffee { background-color: var(--color-primary, #6F4E37) !important; }

/* ---- Historia caficultor ---- */
.avatar-finca {
    width: 44px; height: 44px;
    background: var(--color-primary, #6F4E37);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem; flex-shrink: 0;
}
.historia-texto {
    background: #fdf8f4;
    border-left-color: var(--color-primary, #6F4E37) !important;
}

/* ---- Timeline horizontal ---- */
.timeline-horizontal {
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 12px 0 20px;
    position: relative;
}
.timeline-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    flex: 1;
}
.step-icon {
    width: 40px; height: 40px;
    border-radius: 50%;
    display: flex; align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    color: white;
    z-index: 1;
    position: relative;
    margin-bottom: 6px;
}
.step-label {
    font-size: 11px;
    text-align: center;
    color: #555;
    font-weight: 500;
}
.timeline-step.inactiva .step-icon { background: #ccc !important; }
.step-connector {
    position: absolute;
    top: 20px;
    left: 50%;
    width: 100%;
    height: 2px;
    background: #ccc;
    z-index: 0;
}
.step-connector.activo { background: var(--color-primary, #6F4E37); }

/* ---- Timeline vertical ---- */
.timeline-vertical { position: relative; padding-left: 32px; }
.timeline-vertical::before {
    content: '';
    position: absolute;
    left: 14px; top: 0; bottom: 0;
    width: 2px;
    background: linear-gradient(to bottom, #28a745, #17a2b8, #ffc107, #6F4E37);
}
.timeline-item-v {
    display: flex;
    gap: 12px;
    margin-bottom: 18px;
    position: relative;
}
.timeline-dot {
    width: 28px; height: 28px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.9rem;
    flex-shrink: 0;
    position: absolute;
    left: -32px;
    border: 2px solid white;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
.timeline-body {
    padding: 10px 12px;
    background: #f9f9f9;
    border-radius: 8px;
    border: 1px solid #eee;
    flex: 1;
}
</style>

<!-- Chart.js para el radar -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($cafe_id):
        // Fetch the selected café's sensory profile for the radar
        $stmt_r = $db->prepare("SELECT perfil_sensorial FROM cafes WHERE id = ?");
        $stmt_r->execute([$cafe_id]);
        $ps = json_decode($stmt_r->fetchColumn(), true) ?: [];
    ?>
    var radarEl = document.getElementById('radarDetail<?= $cafe_id ?>');
    if (radarEl) {
        new Chart(radarEl, {
            type: 'radar',
            data: {
                labels: ['Acidez', 'Cuerpo', 'Dulzor', 'Amargor', 'Aroma'],
                datasets: [{
                    label: 'Perfil Sensorial',
                    data: [
                        <?= $ps['acidez']  ?? 5 ?>,
                        <?= $ps['cuerpo']  ?? 5 ?>,
                        <?= $ps['dulzor']  ?? 5 ?>,
                        <?= $ps['amargor'] ?? 5 ?>,
                        <?= $ps['aroma']   ?? 5 ?>
                    ],
                    backgroundColor: 'rgba(111, 78, 55, 0.18)',
                    borderColor: 'rgba(111, 78, 55, 0.9)',
                    pointBackgroundColor: 'rgba(111, 78, 55, 1)',
                    pointRadius: 4,
                    borderWidth: 2
                }]
            },
            options: {
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 10,
                        ticks: { display: false, stepSize: 2 },
                        grid: { color: 'rgba(111,78,55,0.15)' },
                        pointLabels: { font: { size: 11 } }
                    }
                },
                plugins: { legend: { display: false } }
            }
        });
    }
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>