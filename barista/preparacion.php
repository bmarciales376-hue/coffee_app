<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('barista');

$db = getDB();

$cafes = $db->query("
    SELECT c.*, f.nombre AS finca_nombre, f.municipio, f.altitud AS altitud_finca
    FROM cafes c JOIN fincas f ON f.id=c.finca_id
    WHERE c.activo=1 ORDER BY c.nombre
")->fetchAll();

include __DIR__ . '/../includes/header.php';

// Guías por método de preparación
$guias = [
    'Lavado' => [
        'espresso' => ['Temperatura'=>'92-94°C','Dosis'=>'18-20g','Tiempo'=>'25-30s','Ratio'=>'1:2','Nota'=>'Acidez cítrica limpia, ideal para destacar la acidez del lavado.'],
        'v60'      => ['Temperatura'=>'93-95°C','Dosis'=>'15g','Agua'=>'250ml','Tiempo'=>'2:30-3:00min','Nota'=>'Verter en espiral. Resalta notas florales y acidez brillante.'],
        'chemex'   => ['Temperatura'=>'94-96°C','Dosis'=>'30g','Agua'=>'500ml','Tiempo'=>'4-5min','Nota'=>'Filtro grueso da mayor claridad. Perfecto para el cuerpo liviano.'],
    ],
    'Honey' => [
        'espresso' => ['Temperatura'=>'90-93°C','Dosis'=>'18g','Tiempo'=>'28-32s','Ratio'=>'1:2.2','Nota'=>'Dulzor natural resaltado. Cuerpo cremoso ideal para latte.'],
        'v60'      => ['Temperatura'=>'91-93°C','Dosis'=>'15g','Agua'=>'250ml','Tiempo'=>'3:00-3:30min','Nota'=>'Pre-infusión de 30s. Permite que el dulzor se desarrolle.'],
        'prensa'   => ['Temperatura'=>'90-92°C','Dosis'=>'20g','Agua'=>'300ml','Tiempo'=>'4min','Nota'=>'Cuerpo pleno. Resalta caramelo y dulzor frutal del mucílago.'],
    ],
    'Natural' => [
        'espresso' => ['Temperatura'=>'88-91°C','Dosis'=>'17-18g','Tiempo'=>'30-35s','Ratio'=>'1:2.5','Nota'=>'Frutos rojos y chocolate. Evitar subextracción para no amargar.'],
        'v60'      => ['Temperatura'=>'89-91°C','Dosis'=>'15g','Agua'=>'250ml','Tiempo'=>'3:30-4:00min','Nota'=>'Verter lentamente. La fermentación natural requiere más tiempo.'],
        'cold_brew'=> ['Temperatura'=>'Fría','Dosis'=>'80g','Agua'=>'1000ml','Tiempo'=>'18-24h','Nota'=>'Concentrado. Diluir 1:2. Notas de frutos rojos muy pronunciadas.'],
    ],
];
?>

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">🔧 Guía de Preparación</h2>
            <small class="text-muted">Parámetros técnicos por café y método</small>
        </div>
        <a href="../barista/dashboard.php" class="btn btn-outline-coffee btn-sm">← Dashboard</a>
    </div>

    <!-- Referencia rápida de parámetros por proceso -->
    <div class="row g-3 mb-4">
        <?php foreach($guias as $proceso => $metodos): ?>
        <div class="col-md-4">
            <div class="card card-coffee h-100">
                <div class="card-header bg-coffee text-white">
                    <h6 class="mb-0">⚙️ Proceso <?= $proceso ?></h6>
                </div>
                <div class="card-body p-0">
                    <div class="accordion accordion-flush" id="acc_<?= $proceso ?>">
                    <?php foreach($metodos as $metodo => $params): ?>
                    <div class="accordion-item border-0">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed py-2 small" type="button"
                                data-bs-toggle="collapse" data-bs-target="#<?= $proceso.'_'.$metodo ?>">
                                ☕ <?= ucfirst(str_replace('_',' ',$metodo)) ?>
                            </button>
                        </h2>
                        <div id="<?= $proceso.'_'.$metodo ?>" class="accordion-collapse collapse">
                            <div class="accordion-body py-2">
                                <table class="table table-sm mb-2">
                                <?php foreach($params as $k=>$v): if($k==='Nota') continue; ?>
                                <tr>
                                    <th class="small text-muted" style="width:40%"><?= $k ?></th>
                                    <td class="small fw-bold"><?= $v ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </table>
                                <div class="alert alert-light py-1 px-2 mb-0">
                                    <small class="text-muted"><em>💡 <?= $params['Nota'] ?></em></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Fichas de cafés con perfil sensorial -->
    <h5 class="mb-3">📋 Fichas Técnicas de Cafés</h5>
    <div class="row g-3">
    <?php foreach($cafes as $cafe):
        $ps = json_decode($cafe['perfil_sensorial'] ?? '{}', true) ?: [];
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card card-coffee h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong class="small"><?= sanitize($cafe['nombre']) ?></strong>
                <div>
                    <span class="badge bg-coffee small"><?= sanitize($cafe['variedad'] ?? '') ?></span>
                    <span class="badge bg-secondary small"><?= sanitize($cafe['proceso'] ?? '') ?></span>
                </div>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    🌿 <?= sanitize($cafe['finca_nombre']) ?> · <?= $cafe['altitud'] ?> msnm
                </p>

                <!-- Barras de perfil sensorial -->
                <?php
                $atts = [
                    'acidez'  => ['🍋','Acidez',  '#E55B4D'],
                    'cuerpo'  => ['💪','Cuerpo',  '#6F4E37'],
                    'dulzor'  => ['🍯','Dulzor',  '#C8963E'],
                    'amargor' => ['☕','Amargor', '#3D2914'],
                    'aroma'   => ['🌸','Aroma',   '#A67B5B'],
                ];
                foreach($atts as $k=>[$ico,$lab,$col]): $val=$ps[$k]??5; ?>
                <div class="mb-1">
                    <div class="d-flex justify-content-between" style="font-size:11px;">
                        <span><?= $ico ?> <?= $lab ?></span>
                        <span class="fw-bold"><?= $val ?></span>
                    </div>
                    <div class="progress" style="height:5px;">
                        <div class="progress-bar" style="width:<?= $val*10 ?>%;background:<?= $col ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>

                <div class="mt-2">
                    <small class="text-muted"><em><?= sanitize($cafe['notas_cata'] ?? '') ?></em></small>
                </div>

                <!-- Temperatura recomendada según proceso -->
                <?php
                $temp_rec = ['Lavado'=>'93-95°C','Honey'=>'91-93°C','Natural'=>'89-91°C','Anaeróbico'=>'88-92°C'];
                $temp = $temp_rec[$cafe['proceso'] ?? ''] ?? '90-94°C';
                ?>
                <div class="mt-2 p-2 bg-light rounded">
                    <small class="fw-bold">🌡️ Temperatura recomendada: <?= $temp ?></small>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>