<?php
// pages/recomendacion.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/recomendacion_engine.php';

requireAuth();

$db = getDB();
$user_id = $_SESSION['user_id'];
$engine = new RecommendationEngine($user_id);

// Obtener preferencias actuales del usuario
$stmt = $db->prepare("SELECT preferencias_cafe FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$userPrefs = json_decode($stmt->fetchColumn(), true) ?: [];

$resultados = [];
$mostrandoResultados = false;

// Procesar cuestionario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $preferencias = [
        'sabores' => $_POST['sabores'] ?? $userPrefs['sabores'] ?? [],
        'intensidad' => $_POST['intensidad'] ?? $userPrefs['intensidad'] ?? 'media',
        'metodo' => $_POST['metodo'] ?? $userPrefs['metodo_preparacion'] ?? 'espreso',
        'acidez_preferida' => $_POST['acidez'] ?? 'media',
        'estado_animo' => $_POST['estado_animo'] ?? 'relajado'
    ];
    
    // Guardar preferencias actualizadas
    $updatedPrefs = array_merge($userPrefs, [
        'sabores' => $preferencias['sabores'],
        'intensidad' => $preferencias['intensidad'],
        'metodo_preparacion' => $preferencias['metodo']
    ]);
    
    $stmt = $db->prepare("UPDATE usuarios SET preferencias_cafe = ? WHERE id = ?");
    $stmt->execute([json_encode($updatedPrefs), $user_id]);
    
    // Obtener recomendaciones
    $resultados = $engine->getRecommendations($preferencias, 3);
    $mostrandoResultados = true;
    
    logAudit('RECOMENDACION_GENERADA', 'recomendaciones_historial', null, $preferencias);
}

// Café del día (si no hay resultados)
$cafeDelDia = $mostrandoResultados ? null : $engine->getCafeDelDia();

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    
    <?php if (!$mostrandoResultados): ?>
    <!-- CUESTIONARIO -->
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card card-coffee">
                <div class="card-header bg-coffee text-white text-center">
                    <h4 class="mb-0">🎯 Encuentra tu Café Ideal</h4>
                    <small>Responde 3 preguntas rápidas</small>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <!-- Pregunta 1: Sabores -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">1. ¿Qué sabores prefieres? (Elige hasta 3)</label>
                            <div class="row g-2">
                                <?php 
                                $sabores = [
                                    'chocolate' => ['🍫', 'Chocolate & Nueces'],
                                    'frutal' => ['🍓', 'Frutal'],
                                    'floral' => ['🌸', 'Floral'],
                                    'especias' => ['🌿', 'Especias'],
                                    'citrico' => ['🍋', 'Cítrico'],
                                    'avellana' => ['🥜', 'Avellana']
                                ];
                                foreach ($sabores as $key => $data): 
                                    $checked = in_array($key, $userPrefs['sabores'] ?? []) ? 'checked' : '';
                                ?>
                                <div class="col-4">
                                    <div class="form-check card-checkbox">
                                        <input class="form-check-input" type="checkbox" name="sabores[]" 
                                               value="<?= $key ?>" id="sabor_<?= $key ?>" <?= $checked ?>>
                                        <label class="form-check-label w-100 text-center p-2 border rounded" 
                                               for="sabor_<?= $key ?>" style="cursor:pointer;">
                                            <div style="font-size:1.5rem;"><?= $data[0] ?></div>
                                            <small><?= $data[1] ?></small>
                                        </label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Pregunta 2: Intensidad -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">2. ¿Qué intensidad prefieres?</label>
                            <div class="intensity-selector">
                                <?php 
                                $intensidades = ['suave' => 'Suave', 'media' => 'Media', 'fuerte' => 'Fuerte', 'muy_fuerte' => 'Muy fuerte'];
                                $currentInt = $userPrefs['intensidad'] ?? 'media';
                                foreach ($intensidades as $key => $label): 
                                    $active = $currentInt === $key ? 'active' : '';
                                ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="intensidad" 
                                           id="int_<?= $key ?>" value="<?= $key ?>" <?= $currentInt === $key ? 'checked' : '' ?>>
                                    <label class="form-check-label btn btn-outline-coffee <?= $active ?>" for="int_<?= $key ?>">
                                        <?= $label ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Pregunta 3: Método -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">3. ¿Cómo prepararás tu café?</label>
                            <select name="metodo" class="form-select form-select-lg">
                                <?php 
                                $metodos = [
                                    'espreso' => '☕ Espresso / Moka',
                                    'v60' => '💧 V60 / Pour over',
                                    'prensa' => '🔧 Prensa Francesa',
                                    'chemex' => '⚗️ Chemex',
                                    'aeropress' => '🔬 AeroPress',
                                    'cold_brew' => '🧊 Cold Brew'
                                ];
                                $currentMet = $userPrefs['metodo_preparacion'] ?? 'espreso';
                                foreach ($metodos as $key => $label): 
                                    $selected = $currentMet === $key ? 'selected' : '';
                                ?>
                                <option value="<?= $key ?>" <?= $selected ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Pregunta opcional: Estado de ánimo -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">¿Cómo te sientes hoy? (Opcional)</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <?php 
                                $animos = [
                                    'energetico' => '⚡ Energético',
                                    'relajado' => '😌 Relajado',
                                    'creativo' => '💡 Creativo',
                                    'social' => '👥 Social'
                                ];
                                foreach ($animos as $key => $label): 
                                ?>
                                <div class="form-check">
                                    <input class="btn-check" type="radio" name="estado_animo" id="animo_<?= $key ?>" value="<?= $key ?>">
                                    <label class="btn btn-outline-secondary btn-sm" for="animo_<?= $key ?>"><?= $label ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-coffee w-100 btn-lg">
                            <i class="fas fa-magic"></i> Obtener Recomendaciones
                        </button>
                    </form>
                </div>
            </div>

            <!-- Café del Día -->
            <?php if ($cafeDelDia): ?>
            <div class="card card-coffee mt-4 border-warning">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">⭐ Café del Día</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex gap-3">
                        <div class="flex-shrink-0">
                            <div style="width:80px;height:80px;background:var(--color-primary);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:2rem;">
                                ☕
                            </div>
                        </div>
                        <div>
                            <h5><?= sanitize($cafeDelDia['nombre']) ?></h5>
                            <p class="text-muted small mb-1"><?= sanitize($cafeDelDia['finca_nombre']) ?> · <?= sanitize($cafeDelDia['municipio']) ?></p>
                            <div class="mb-2">
                                <?php if ($cafeDelDia['rating_avg']): ?>
                                <span class="badge bg-warning text-dark">⭐ <?= number_format($cafeDelDia['rating_avg'], 1) ?></span>
                                <?php endif; ?>
                                <span class="badge bg-coffee"><?= sanitize($cafeDelDia['proceso']) ?></span>
                            </div>
                            <a href="menu.php?cafe=<?= $cafeDelDia['id'] ?>" class="btn btn-sm btn-coffee">Ver detalles</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php else: ?>
    <!-- RESULTADOS -->
    <div class="text-center mb-4">
        <h2>🎉 Tus Cafés Recomendados</h2>
        <p class="text-muted">Basado en tus preferencias: <?= implode(', ', $_POST['sabores'] ?? []) ?> · <?= $_POST['intensidad'] ?> · <?= $_POST['metodo'] ?></p>
        <a href="recomendacion.php" class="btn btn-outline-coffee btn-sm">🔄 Nueva recomendación</a>
    </div>

    <div class="row g-4">
        <?php foreach ($resultados as $index => $cafe): 
            $perfil = json_decode($cafe['perfil_sensorial'], true);
            $matchPercent = round($cafe['score'] * 100);
            $badgeClass = $index === 0 ? 'bg-success' : ($index === 1 ? 'bg-coffee' : 'bg-secondary');
            $recomendacionTitle = $index === 0 ? 'Mejor Match' : ($index === 1 ? 'Alternativa Ideal' : 'Descubrimiento');
        ?>
        <div class="col-md-4">
            <div class="card card-coffee h-100 <?= $index === 0 ? 'border-success border-3' : '' ?>">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge <?= $badgeClass ?>"><?= $recomendacionTitle ?></span>
                    <span class="badge bg-light text-dark"><?= $matchPercent ?>% match</span>
                </div>
                <div class="card-body">
                    <!-- Radar Chart Container -->
                    <div class="text-center mb-3">
                        <canvas id="radar<?= $cafe['id'] ?>" width="200" height="200"></canvas>
                    </div>
                    
                    <h5 class="card-title"><?= sanitize($cafe['nombre']) ?></h5>
                    <p class="text-muted small">
                        <?= sanitize($cafe['finca_nombre']) ?> · <?= $cafe['altitud'] ?>m · <?= sanitize($cafe['proceso']) ?>
                    </p>
                    
                    <!-- Por qué se recomienda -->
                    <div class="alert alert-light border">
                        <small class="fw-bold text-success">✓ <?= $cafe['match_details']['razon_principal'] ?? 'Perfil equilibrado' ?></small>
                        <?php if (!empty($cafe['match_details']['caracteristicas'])): ?>
                        <div class="mt-2">
                            <?php foreach ($cafe['match_details']['caracteristicas'] as $carac): ?>
                            <span class="badge bg-light text-dark border"><?= $carac ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <p class="small"><?= sanitize(substr($cafe['descripcion'], 0, 150)) ?>...</p>
                    
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="h5 text-coffee mb-0">$<?= number_format($cafe['precio']) ?></span>
                        <a href="menu.php?cafe=<?= $cafe['id'] ?>" class="btn btn-coffee btn-sm">Ver detalles →</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Script para gráficos radar -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php foreach ($resultados as $cafe): 
            $perfil = json_decode($cafe['perfil_sensorial'], true);
        ?>
        new Chart(document.getElementById('radar<?= $cafe['id'] ?>'), {
            type: 'radar',
            data: {
                labels: ['Acidez', 'Cuerpo', 'Dulzor', 'Amargor', 'Aroma'],
                datasets: [{
                    label: 'Perfil Sensorial',
                    data: [
                        <?= $perfil['acidez'] ?? 5 ?>,
                        <?= $perfil['cuerpo'] ?? 5 ?>,
                        <?= $perfil['dulzor'] ?? 5 ?>,
                        <?= $perfil['amargor'] ?? 5 ?>,
                        <?= $perfil['aroma'] ?? 5 ?>
                    ],
                    backgroundColor: 'rgba(111, 78, 55, 0.2)',
                    borderColor: 'rgba(111, 78, 55, 1)',
                    pointBackgroundColor: 'rgba(111, 78, 55, 1)'
                }]
            },
            options: {
                scales: {
                    r: {
                        beginAtZero: true,
                        max: 10,
                        ticks: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
        <?php endforeach; ?>
    });
    </script>
    <?php endif; ?>
</div>

<style>
.card-checkbox input:checked + label {
    background-color: var(--color-primary) !important;
    color: white !important;
    border-color: var(--color-primary) !important;
}
.intensity-selector .form-check-input {
    display: none;
}
.intensity-selector .form-check-label {
    cursor: pointer;
    min-width: 80px;
    text-align: center;
}
.intensity-selector .form-check-input:checked + .form-check-label {
    background-color: var(--color-primary);
    color: white;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>