<?php
/**
 * Comparar Informes
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();

$pageTitle = 'Comparar Informes - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/classes/Reports.php';


$reports = new Reports();
$allReports = $reports->getAllReports();

$id1 = isset($_GET['id1']) ? (int)$_GET['id1'] : null;
$id2 = isset($_GET['id2']) ? (int)$_GET['id2'] : null;

$comparison = null;
if ($id1 && $id2) {
    $comparison = $reports->compareReports($id1, $id2);
}
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-bar-chart-line me-2"></i>Comparar Informes
        </h2>
        <p class="text-muted mb-0">Compara métricas entre dos semanas diferentes</p>
    </div>
</div>

<!-- Selector de informes -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Informe 1 (anterior)</label>
                <select name="id1" class="form-select" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($allReports as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $id1 == $r['id'] ? 'selected' : '' ?>>
                        Semana <?= $r['semana'] ?> (<?= date('d/m/Y', strtotime($r['fecha_informe'])) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Informe 2 (posterior)</label>
                <select name="id2" class="form-select" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($allReports as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $id2 == $r['id'] ? 'selected' : '' ?>>
                        Semana <?= $r['semana'] ?> (<?= date('d/m/Y', strtotime($r['fecha_informe'])) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-arrow-left-right me-2"></i>Comparar
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($allReports)): ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>
    No hay informes disponibles para comparar.
</div>
<?php elseif ($comparison && !isset($comparison['error'])): ?>

<?php 
$r1 = $comparison['informe1'];
$r2 = $comparison['informe2'];
$diff = $comparison['diferencias'];
?>

<!-- Resultados de comparación -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-light">
            <div class="card-body text-center">
                <h5 class="text-primary">Semana <?= $r1['semana'] ?></h5>
                <small class="text-muted"><?= date('d/m/Y', strtotime($r1['fecha_informe'])) ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-light">
            <div class="card-body text-center">
                <h5 class="text-primary">Semana <?= $r2['semana'] ?></h5>
                <small class="text-muted"><?= date('d/m/Y', strtotime($r2['fecha_informe'])) ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Comparativa Proyecto Evolutivo -->
<h5 class="text-muted mb-3"><i class="bi bi-gear me-2"></i>Proyecto Evolutivo</h5>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Tiques Pendientes</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['evo_pendientes']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-primary"><?= $diff['evo_pendientes']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['evo_pendientes']['diferencia'] < 0 ? 'negative' : ($diff['evo_pendientes']['diferencia'] > 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['evo_pendientes']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['evo_pendientes']['diferencia'] < 0 ? 'arrow-down' : 'arrow-up' ?>"></i>
                    <?= abs($diff['evo_pendientes']['diferencia']) ?> (<?= $diff['evo_pendientes']['porcentaje'] ?>%)
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Abiertos en la semana</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['evo_abiertos']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-primary"><?= $diff['evo_abiertos']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['evo_abiertos']['diferencia'] < 0 ? 'negative' : ($diff['evo_abiertos']['diferencia'] > 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['evo_abiertos']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['evo_abiertos']['diferencia'] < 0 ? 'arrow-down' : 'arrow-up' ?>"></i>
                    <?= abs($diff['evo_abiertos']['diferencia']) ?>
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Cerrados en la semana</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['evo_cerrados']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-success"><?= $diff['evo_cerrados']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['evo_cerrados']['diferencia'] > 0 ? 'negative' : ($diff['evo_cerrados']['diferencia'] < 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['evo_cerrados']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['evo_cerrados']['diferencia'] > 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                    <?= abs($diff['evo_cerrados']['diferencia']) ?>
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Comparativa Proyecto Correctivo -->
<h5 class="text-muted mb-3"><i class="bi bi-bug me-2"></i>Proyecto Correctivo</h5>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Tiques Pendientes</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['cor_pendientes']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-primary"><?= $diff['cor_pendientes']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['cor_pendientes']['diferencia'] < 0 ? 'negative' : ($diff['cor_pendientes']['diferencia'] > 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['cor_pendientes']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['cor_pendientes']['diferencia'] < 0 ? 'arrow-down' : 'arrow-up' ?>"></i>
                    <?= abs($diff['cor_pendientes']['diferencia']) ?> (<?= $diff['cor_pendientes']['porcentaje'] ?>%)
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Abiertos en la semana</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['cor_abiertos']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-primary"><?= $diff['cor_abiertos']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['cor_abiertos']['diferencia'] < 0 ? 'negative' : ($diff['cor_abiertos']['diferencia'] > 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['cor_abiertos']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['cor_abiertos']['diferencia'] < 0 ? 'arrow-down' : 'arrow-up' ?>"></i>
                    <?= abs($diff['cor_abiertos']['diferencia']) ?>
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="comparison-card">
            <small class="text-muted">Cerrados en la semana</small>
            <div class="d-flex justify-content-around align-items-center mt-2">
                <div class="value text-secondary"><?= $diff['cor_cerrados']['valor1'] ?></div>
                <i class="bi bi-arrow-right text-muted"></i>
                <div class="value text-success"><?= $diff['cor_cerrados']['valor2'] ?></div>
            </div>
            <div class="diff <?= $diff['cor_cerrados']['diferencia'] > 0 ? 'negative' : ($diff['cor_cerrados']['diferencia'] < 0 ? 'positive' : 'neutral') ?>">
                <?php if ($diff['cor_cerrados']['diferencia'] != 0): ?>
                    <i class="bi bi-<?= $diff['cor_cerrados']['diferencia'] > 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                    <?= abs($diff['cor_cerrados']['diferencia']) ?>
                <?php else: ?>
                    Sin cambios
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Gráfico comparativo -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-bar-chart me-2"></i>Comparativa visual
    </div>
    <div class="card-body">
        <div class="chart-container">
            <canvas id="chartComparacion"></canvas>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('chartComparacion'), {
    type: 'bar',
    data: {
        labels: ['Pend. Evolutivo', 'Cerr. Evolutivo', 'Pend. Correctivo', 'Cerr. Correctivo'],
        datasets: [
            {
                label: 'Semana <?= $r1['semana'] ?>',
                data: [
                    <?= $diff['evo_pendientes']['valor1'] ?>,
                    <?= $diff['evo_cerrados']['valor1'] ?>,
                    <?= $diff['cor_pendientes']['valor1'] ?>,
                    <?= $diff['cor_cerrados']['valor1'] ?>
                ],
                backgroundColor: 'rgba(108, 117, 125, 0.7)'
            },
            {
                label: 'Semana <?= $r2['semana'] ?>',
                data: [
                    <?= $diff['evo_pendientes']['valor2'] ?>,
                    <?= $diff['evo_cerrados']['valor2'] ?>,
                    <?= $diff['cor_pendientes']['valor2'] ?>,
                    <?= $diff['cor_cerrados']['valor2'] ?>
                ],
                backgroundColor: 'rgba(13, 110, 253, 0.7)'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

<?php elseif ($id1 || $id2): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>
    Selecciona dos informes diferentes para comparar.
</div>
<?php else: ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>
    Selecciona dos informes para ver la comparativa de métricas.
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
