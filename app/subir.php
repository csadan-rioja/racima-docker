<?php
/**
 * Subir Informe - Solo administradores
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'Subir Informe - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/classes/PDFParser.php';

$message = '';
$messageType = '';

// Procesar subida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    $file = $_FILES['pdf_file'];
    
    // Validaciones
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error al subir el archivo.';
        $messageType = 'danger';
    } elseif ($file['size'] > MAX_FILE_SIZE) {
        $message = 'El archivo excede el tamaño máximo permitido (10MB).';
        $messageType = 'danger';
    } elseif (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        $message = 'Solo se permiten archivos PDF.';
        $messageType = 'danger';
    } else {
        // Crear directorio si no existe
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        
        // Guardar archivo
        $filename = 'informe_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.pdf';
        $filepath = UPLOAD_DIR . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            try {
                // Procesar PDF
                $parser = new PDFParser($filepath);
                $data = $parser->parseWithAI(); // Usa IA con fallback automático
                
                // Guardar en BD
                $informeId = $parser->saveToDatabase($auth->getUserId(), $file['name']);
                
                $message = "Informe de la Semana {$data['semana']} procesado correctamente. Se han extraído los datos del proyecto.";
                $messageType = 'success';
                
                $auth->logActivity($auth->getUserId(), 'subir_informe', "Informe semana {$data['semana']} subido");
                
            } catch (Exception $e) {
                $message = 'Error al procesar el PDF: ' . $e->getMessage();
                $messageType = 'danger';
                error_log("Error procesando PDF: " . $e->getMessage());
                
                // Eliminar archivo si falla
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }
        } else {
            $message = 'Error al guardar el archivo.';
            $messageType = 'danger';
        }
    }
}
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-cloud-upload me-2"></i>Subir Informe Semanal
        </h2>
        <p class="text-muted mb-0">Cargue el PDF del informe de coordinación RACIMA</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
    <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="upload-zone" id="uploadZone">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <h5 class="mb-2">Arrastra el archivo PDF aquí</h5>
                        <p class="text-muted mb-3">o haz clic para seleccionar</p>
                        <input type="file" name="pdf_file" id="pdfFile" accept=".pdf" class="d-none" required>
                        <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('pdfFile').click()">
                            <i class="bi bi-folder2-open me-2"></i>Seleccionar archivo
                        </button>
                    </div>
                    
                    <div id="fileInfo" class="mt-3 d-none">
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <i class="bi bi-file-earmark-pdf text-danger me-3" style="font-size: 2rem;"></i>
                            <div class="flex-grow-1">
                                <div class="fw-bold" id="fileName"></div>
                                <small class="text-muted" id="fileSize"></small>
                            </div>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearFile()">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
                            <i class="bi bi-upload me-2"></i>Procesar Informe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-info-circle me-2"></i>Información
            </div>
            <div class="card-body">
                <h6>Formato esperado</h6>
                <p class="text-muted small">
                    El sistema espera el informe PDF estándar de coordinación RACIMA con la siguiente estructura:
                </p>
                <ul class="small text-muted">
                    <li>Indicadores del proyecto evolutivo</li>
                    <li>Anexo de tiques evolutivo</li>
                    <li>Épicas (Adscripción, Estadística MEC)</li>
                    <li>Indicadores del proyecto correctivo</li>
                    <li>Anexo de tiques correctivo</li>
                    <li>Incidencias de coordinación</li>
                </ul>
                
                <hr>
                
                <h6>Notas importantes</h6>
                <ul class="small text-muted">
                    <li>Si ya existe un informe para la misma semana, será reemplazado.</li>
                    <li>Tamaño máximo: 10 MB</li>
                    <li>Solo archivos PDF</li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-clock-history me-2"></i>Últimos informes
            </div>
            <div class="card-body p-0">
                <?php
                require_once __DIR__ . '/classes/Reports.php';
                $reports = new Reports();
                $recentReports = array_slice($reports->getAllReports(), 0, 5);
                ?>
                
                <?php if (empty($recentReports)): ?>
                <p class="text-muted text-center py-3 mb-0">No hay informes</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($recentReports as $report): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Semana <?= $report['semana'] ?></strong>
                            <br>
                            <small class="text-muted"><?= date('d/m/Y', strtotime($report['fecha_subida'])) ?></small>
                        </div>
                        <a href="informes.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const uploadZone = document.getElementById('uploadZone');
const fileInput = document.getElementById('pdfFile');
const fileInfo = document.getElementById('fileInfo');
const fileName = document.getElementById('fileName');
const fileSize = document.getElementById('fileSize');
const submitBtn = document.getElementById('submitBtn');

// Drag and drop
['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    uploadZone.addEventListener(eventName, preventDefaults);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    uploadZone.addEventListener(eventName, () => uploadZone.classList.add('dragover'));
});

['dragleave', 'drop'].forEach(eventName => {
    uploadZone.addEventListener(eventName, () => uploadZone.classList.remove('dragover'));
});

uploadZone.addEventListener('drop', (e) => {
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        showFileInfo(files[0]);
    }
});

uploadZone.addEventListener('click', () => fileInput.click());

fileInput.addEventListener('change', () => {
    if (fileInput.files.length > 0) {
        showFileInfo(fileInput.files[0]);
    }
});

function showFileInfo(file) {
    if (file.type !== 'application/pdf') {
        alert('Solo se permiten archivos PDF');
        return;
    }
    
    fileName.textContent = file.name;
    fileSize.textContent = formatFileSize(file.size);
    fileInfo.classList.remove('d-none');
    submitBtn.disabled = false;
}

function clearFile() {
    fileInput.value = '';
    fileInfo.classList.add('d-none');
    submitBtn.disabled = true;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Loading al enviar
document.getElementById('uploadForm').addEventListener('submit', function() {
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
