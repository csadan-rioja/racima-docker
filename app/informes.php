<?php
/**
 * Lista de Informes
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();

$pageTitle = 'Informes - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/classes/Reports.php';


$reports = new Reports();

// Ver detalle de un informe
if (isset($_GET['id'])) {
    $informeId = (int)$_GET['id'];
    $informe = $reports->getReportById($informeId);
    
    if (!$informe) {
        header('Location: informes.php');
        exit;
    }
    
    $tiquesEvo = $reports->getTicketsByReport($informeId, 'evolutivo');
    $tiquesCor = $reports->getTicketsByReport($informeId, 'correctivo');
    $tiquesCoord = $reports->getTicketsByReport($informeId, 'coordinacion');
    $estadosEvo = $reports->getTicketsByStatus($informeId, 'evolutivo');
    $estadosCor = $reports->getTicketsByStatus($informeId, 'correctivo');
    ?>
    
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="informes.php">Informes</a></li>
                    <li class="breadcrumb-item active">Semana <?= $informe['semana'] ?></li>
                </ol>
            </nav>
            <h2 class="mb-0">
                <i class="bi bi-file-earmark-text me-2"></i>Informe Semana <?= $informe['semana'] ?> de <?= $informe['anio'] ?>
            </h2>
            <p class="text-muted mb-0">
                Período: <?= date('d/m/Y', strtotime($informe['fecha_inicio'])) ?> - <?= date('d/m/Y', strtotime($informe['fecha_fin'])) ?>
            </p>
        </div>
        <div class="col-auto">
            <a href="informes.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-2"></i>Volver
            </a>
        </div>
    </div>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mb-4" id="reportTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#evolutivo">
                <i class="bi bi-gear me-1"></i>Evolutivo (<?= count($tiquesEvo) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#correctivo">
                <i class="bi bi-bug me-1"></i>Correctivo (<?= count($tiquesCor) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#coordinacion">
                <i class="bi bi-people me-1"></i>Coordinación (<?= count($tiquesCoord) ?>)
            </button>
        </li>
    </ul>
    
    <div class="tab-content">
        <!-- Tab Evolutivo -->
        <div class="tab-pane fade show active" id="evolutivo">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Tiques Proyecto Evolutivo</span>
                    <input type="text" class="form-control form-control-sm w-auto" 
                           placeholder="Buscar..." id="searchEvo" onkeyup="filterTable('tableEvo', this.value)">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="tableEvo">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Prioridad</th>
                                <th>Tipo</th>
                                <th>Épica</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tiquesEvo as $t): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($t['codigo']) ?></strong>
                                    <?php if ($t['es_nuevo']): ?><span class="badge bg-info">N</span><?php endif; ?>
                                    <?php if ($t['en_sprint']): ?><span class="badge bg-primary">S</span><?php endif; ?>
                                </td>
                                <td class="text-truncate-2" style="max-width: 300px;">
                                    <?= htmlspecialchars($t['descripcion']) ?>
                                </td>
                                <td>
                                    <span class="badge badge-estado <?= strtolower(str_replace([' ', '.'], '-', $t['estado'])) ?>">
                                        <?= htmlspecialchars($t['estado'] ?: '-') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($t['prioridad']) ?></td>
                                <td><small><?= htmlspecialchars($t['tipo']) ?></small></td>
                                <td><small><?= htmlspecialchars($t['epica'] ?: '-') ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Tab Correctivo -->
        <div class="tab-pane fade" id="correctivo">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Tiques Proyecto Correctivo</span>
                    <input type="text" class="form-control form-control-sm w-auto" 
                           placeholder="Buscar..." id="searchCor" onkeyup="filterTable('tableCor', this.value)">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="tableCor">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Prioridad</th>
                                <th>Resolución</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tiquesCor as $t): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($t['codigo']) ?></strong>
                                    <?php if ($t['es_nuevo']): ?><span class="badge bg-info">N</span><?php endif; ?>
                                </td>
                                <td class="text-truncate-2" style="max-width: 400px;">
                                    <?= htmlspecialchars($t['descripcion']) ?>
                                </td>
                                <td>
                                    <span class="badge badge-estado <?= strtolower(str_replace([' ', '.'], '-', $t['estado'])) ?>">
                                        <?= htmlspecialchars($t['estado'] ?: '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $t['prioridad'] === 'P1' ? 'danger' : ($t['prioridad'] === 'P2' ? 'warning' : 'secondary') ?>">
                                        <?= htmlspecialchars($t['prioridad']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($t['resolucion'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Tab Coordinación -->
        <div class="tab-pane fade" id="coordinacion">
            <div class="card">
                <div class="card-header">Incidencias Coordinación</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Prioridad</th>
                                <th>Resolución</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tiquesCoord)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No hay tiques de coordinación</td></tr>
                            <?php else: ?>
                            <?php foreach ($tiquesCoord as $t): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($t['codigo']) ?></strong>
                                    <?php if ($t['es_nuevo']): ?><span class="badge bg-info">N</span><?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['descripcion']) ?></td>
                                <td>
                                    <span class="badge badge-estado <?= strtolower(str_replace([' ', '.'], '-', $t['estado'])) ?>">
                                        <?= htmlspecialchars($t['estado'] ?: '-') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($t['prioridad']) ?></td>
                                <td><?= htmlspecialchars($t['resolucion'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function filterTable(tableId, query) {
        const table = document.getElementById(tableId);
        const rows = table.querySelectorAll('tbody tr');
        const q = query.toLowerCase();
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }
    </script>
    
    <?php
} else {
    // Lista de informes
    $allReports = $reports->getAllReports();
    ?>
    
    <div class="row mb-4">
        <div class="col">
            <h2 class="mb-0">
                <i class="bi bi-file-earmark-text me-2"></i>Informes Semanales
            </h2>
            <p class="text-muted mb-0">Histórico de informes cargados en el sistema</p>
        </div>
    </div>
    
    <?php if (empty($allReports)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>
        No hay informes cargados en el sistema.
        <?php if ($auth->isAdmin()): ?>
            <a href="subir.php" class="alert-link">Subir el primer informe</a>.
        <?php endif; ?>
    </div>
    <?php else: ?>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Total: <?= count($allReports) ?> informes</span>
            <input type="text" class="form-control form-control-sm w-auto" 
                   placeholder="Buscar..." id="searchReports" onkeyup="filterReports(this.value)">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="reportsTable">
                <thead>
                    <tr>
                        <th>Semana</th>
                        <th>Período</th>
                        <th>Fecha Informe</th>
                        <th>Pend. Evolutivo</th>
                        <th>Cerr. Evolutivo</th>
                        <th>Pend. Correctivo</th>
                        <th>Cerr. Correctivo</th>
                        <th>Subido por</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allReports as $r): ?>
                    <tr>
                        <td>
                            <strong>Semana <?= $r['semana'] ?></strong>
                            <br><small class="text-muted"><?= $r['anio'] ?></small>
                        </td>
                        <td>
                            <?= date('d/m', strtotime($r['fecha_inicio'])) ?> - 
                            <?= date('d/m', strtotime($r['fecha_fin'])) ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($r['fecha_informe'])) ?></td>
                        <td><span class="badge bg-primary"><?= $r['evo_pendientes'] ?></span></td>
                        <td><span class="badge bg-success"><?= $r['evo_cerrados'] ?></span></td>
                        <td><span class="badge bg-warning text-dark"><?= $r['cor_pendientes'] ?></span></td>
                        <td><span class="badge bg-success"><?= $r['cor_cerrados'] ?></span></td>
                        <td><small><?= htmlspecialchars($r['subido_por']) ?></small></td>
                        <td>
                            <a href="informes.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver detalle">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="comparar.php?id1=<?= $r['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Comparar">
                                <i class="bi bi-bar-chart-line"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    function filterReports(query) {
        const table = document.getElementById('reportsTable');
        const rows = table.querySelectorAll('tbody tr');
        const q = query.toLowerCase();
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }
    </script>
    
    <?php endif; ?>
    
    <?php
}

require_once __DIR__ . '/includes/footer.php';
?>
