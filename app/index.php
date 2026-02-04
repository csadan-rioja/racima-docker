<?php
/**
 * Dashboard - Página principal
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();

$pageTitle = 'Dashboard - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/classes/Reports.php';

$reports = new Reports();
$dashboardData = $reports->getDashboardData();

$hasData = !isset($dashboardData['error']);
$latest = $dashboardData['ultimo_informe'] ?? null;
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </h2>
        <?php if ($hasData): ?>
        <p class="text-muted mb-0">
            Semana <?= $latest['semana'] ?> de <?= $latest['anio'] ?> 
            (<?= date('d/m/Y', strtotime($latest['fecha_inicio'])) ?> - <?= date('d/m/Y', strtotime($latest['fecha_fin'])) ?>)
        </p>
        <?php endif; ?>
    </div>
</div>

<?php if (!$hasData): ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle me-2"></i>
    No hay informes cargados en el sistema. 
    <?php if ($auth->isAdmin()): ?>
        <a href="subir.php" class="alert-link">Subir el primer informe</a>.
    <?php else: ?>
        El administrador debe subir el primer informe.
    <?php endif; ?>
</div>
<?php else: ?>

<!-- KPIs Proyecto Evolutivo -->
<h5 class="text-muted mb-3"><i class="bi bi-gear me-2"></i>Proyecto Evolutivo</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-primary text-white">
            <i class="bi bi-inbox kpi-icon"></i>
            <div class="kpi-value"><?= $latest['evo_pendientes'] ?></div>
            <div class="kpi-label">Tiques Pendientes</div>
            <div class="kpi-change <?= $latest['evo_pendientes_var'] <= 0 ? 'positive' : 'negative' ?>">
                <i class="bi bi-<?= $latest['evo_pendientes_var'] < 0 ? 'arrow-down' : ($latest['evo_pendientes_var'] > 0 ? 'arrow-up' : 'dash') ?>"></i>
                <?= $latest['evo_pendientes_var'] ?> vs semana anterior
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-success text-white">
            <i class="bi bi-check-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['evo_cerrados'] ?></div>
            <div class="kpi-label">Cerrados esta semana</div>
            <div class="kpi-change">
                <i class="bi bi-<?= $latest['evo_cerrados_var'] > 0 ? 'arrow-up' : ($latest['evo_cerrados_var'] < 0 ? 'arrow-down' : 'dash') ?>"></i>
                <?= $latest['evo_cerrados_var'] ?> vs semana anterior
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-info text-white">
            <i class="bi bi-play-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['evo_progreso'] ?></div>
            <div class="kpi-label">En Progreso</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-warning text-white">
            <i class="bi bi-pause-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['evo_espera'] ?></div>
            <div class="kpi-label">En Espera</div>
        </div>
    </div>
</div>

<!-- KPIs Proyecto Correctivo -->
<h5 class="text-muted mb-3"><i class="bi bi-bug me-2"></i>Proyecto Correctivo</h5>
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-primary text-white">
            <i class="bi bi-inbox kpi-icon"></i>
            <div class="kpi-value"><?= $latest['cor_pendientes'] ?></div>
            <div class="kpi-label">Tiques Pendientes</div>
            <div class="kpi-change <?= $latest['cor_pendientes_var'] <= 0 ? 'positive' : 'negative' ?>">
                <i class="bi bi-<?= $latest['cor_pendientes_var'] < 0 ? 'arrow-down' : ($latest['cor_pendientes_var'] > 0 ? 'arrow-up' : 'dash') ?>"></i>
                <?= $latest['cor_pendientes_var'] ?> vs semana anterior
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-success text-white">
            <i class="bi bi-check-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['cor_cerrados'] ?></div>
            <div class="kpi-label">Cerrados esta semana</div>
            <div class="kpi-change">
                <i class="bi bi-<?= $latest['cor_cerrados_var'] > 0 ? 'arrow-up' : ($latest['cor_cerrados_var'] < 0 ? 'arrow-down' : 'dash') ?>"></i>
                <?= $latest['cor_cerrados_var'] ?> vs semana anterior
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-info text-white">
            <i class="bi bi-play-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['cor_progreso'] ?></div>
            <div class="kpi-label">En Progreso</div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="card kpi-card bg-warning text-white">
            <i class="bi bi-pause-circle kpi-icon"></i>
            <div class="kpi-value"><?= $latest['cor_espera'] ?></div>
            <div class="kpi-label">En Espera</div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="row g-4 mb-4">
    <!-- Evolución temporal -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up me-2"></i>Evolución de tiques pendientes</span>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartEvolucion"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Distribución por estado -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-pie-chart me-2"></i>Distribución por estado (Evolutivo)
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartEstados"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Segunda fila de gráficos -->
<div class="row g-4 mb-4">
    <!-- Tiques cerrados por semana -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-bar-chart me-2"></i>Tiques cerrados por semana
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartCerrados"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Distribución por tipo -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-tags me-2"></i>Distribución por tipo (Evolutivo)
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="chartTipos"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas generales -->
<div class="row g-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Estadísticas generales
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-primary"><?= $dashboardData['stats']['total_informes'] ?></h3>
                        <small class="text-muted">Informes cargados</small>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-info"><?= $dashboardData['stats']['total_tiques_evolutivo'] ?></h3>
                        <small class="text-muted">Tiques evolutivo</small>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-warning"><?= $dashboardData['stats']['total_tiques_correctivo'] ?></h3>
                        <small class="text-muted">Tiques correctivo</small>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-success"><?= $dashboardData['stats']['promedio_cerrados_evo'] ?></h3>
                        <small class="text-muted">Promedio cerrados/sem (Evo)</small>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-success"><?= $dashboardData['stats']['promedio_cerrados_cor'] ?></h3>
                        <small class="text-muted">Promedio cerrados/sem (Cor)</small>
                    </div>
                    <div class="col-md-2 col-6 mb-3">
                        <h3 class="mb-0 text-secondary"><?= $latest['evo_pte_cierre'] ?></h3>
                        <small class="text-muted">Pte. cierre (Evo)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Datos para gráficos
const historico = <?= json_encode($dashboardData['historico']) ?>;
const estadosEvo = <?= json_encode($dashboardData['tiques_estado_evo']) ?>;
const tiposEvo = <?= json_encode($dashboardData['tiques_tipo']) ?>;

// Colores
const colores = {
    primary: 'rgba(102, 126, 234, 0.8)',
    success: 'rgba(17, 153, 142, 0.8)',
    warning: 'rgba(240, 147, 251, 0.8)',
    info: 'rgba(79, 172, 254, 0.8)',
    danger: 'rgba(250, 112, 154, 0.8)',
    secondary: 'rgba(108, 117, 125, 0.8)'
};

// Gráfico de evolución
new Chart(document.getElementById('chartEvolucion'), {
    type: 'line',
    data: {
        labels: historico.map(h => h.label),
        datasets: [
            {
                label: 'Pendientes Evolutivo',
                data: historico.map(h => h.evo_pendientes),
                borderColor: colores.primary,
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                fill: true,
                tension: 0.3
            },
            {
                label: 'Pendientes Correctivo',
                data: historico.map(h => h.cor_pendientes),
                borderColor: colores.warning,
                backgroundColor: 'rgba(240, 147, 251, 0.1)',
                fill: true,
                tension: 0.3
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

// Gráfico de estados
new Chart(document.getElementById('chartEstados'), {
    type: 'doughnut',
    data: {
        labels: estadosEvo.map(e => e.estado || 'Sin estado'),
        datasets: [{
            data: estadosEvo.map(e => e.cantidad),
            backgroundColor: [
                colores.primary, colores.success, colores.warning, 
                colores.info, colores.danger, colores.secondary,
                '#6610f2', '#20c997', '#fd7e14', '#d63384'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right' }
        }
    }
});

// Gráfico de cerrados
new Chart(document.getElementById('chartCerrados'), {
    type: 'bar',
    data: {
        labels: historico.map(h => h.label),
        datasets: [
            {
                label: 'Evolutivo',
                data: historico.map(h => h.evo_cerrados),
                backgroundColor: colores.success
            },
            {
                label: 'Correctivo',
                data: historico.map(h => h.cor_cerrados),
                backgroundColor: colores.info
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

// Gráfico de tipos
new Chart(document.getElementById('chartTipos'), {
    type: 'pie',
    data: {
        labels: tiposEvo.map(t => t.tipo.replace('MF-', '').replace('ML-', '').replace('NM-', '').replace('NP-', '')),
        datasets: [{
            data: tiposEvo.map(t => t.cantidad),
            backgroundColor: [colores.primary, colores.success, colores.warning, colores.info]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right' }
        }
    }
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
