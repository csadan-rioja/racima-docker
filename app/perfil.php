<?php
/**
 * Perfil de Usuario
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireLogin();

$pageTitle = 'Mi Perfil - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';


$message = '';
$messageType = '';

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword)) {
            $message = 'Todos los campos son obligatorios.';
            $messageType = 'danger';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Las contraseñas nuevas no coinciden.';
            $messageType = 'danger';
        } elseif (strlen($newPassword) < 6) {
            $message = 'La contraseña debe tener al menos 6 caracteres.';
            $messageType = 'danger';
        } else {
            // Verificar contraseña actual
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT password FROM usuarios WHERE id = ?");
            $stmt->execute([$auth->getUserId()]);
            $user = $stmt->fetch();
            
            if (!password_verify($currentPassword, $user['password'])) {
                $message = 'La contraseña actual no es correcta.';
                $messageType = 'danger';
            } else {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $auth->getUserId()]);
                
                $message = 'Contraseña actualizada correctamente.';
                $messageType = 'success';
                
                $auth->logActivity($auth->getUserId(), 'cambio_password', 'Contraseña actualizada');
            }
        }
    }
}

$currentUser = $auth->getCurrentUser();

// Obtener estadísticas del usuario
$db = getDBConnection();
$stmt = $db->prepare("SELECT COUNT(*) as total FROM chat_historial WHERE usuario_id = ?");
$stmt->execute([$auth->getUserId()]);
$chatCount = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM informes WHERE subido_por = ?");
$stmt->execute([$auth->getUserId()]);
$uploadCount = $stmt->fetch()['total'];
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-person-circle me-2"></i>Mi Perfil
        </h2>
        <p class="text-muted mb-0">Información de tu cuenta</p>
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
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body text-center">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" 
                     style="width: 80px; height: 80px; font-size: 2rem;">
                    <?= strtoupper(substr($currentUser['nombre'], 0, 1)) ?>
                </div>
                <h5 class="mb-1"><?= htmlspecialchars($currentUser['nombre']) ?></h5>
                <p class="text-muted mb-2">@<?= htmlspecialchars($currentUser['username']) ?></p>
                <span class="badge bg-<?= $currentUser['rol'] === 'admin' ? 'danger' : 'secondary' ?> mb-3">
                    <?= ucfirst($currentUser['rol']) ?>
                </span>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <i class="bi bi-bar-chart me-2"></i>Estadísticas
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span>Consultas realizadas</span>
                    <strong><?= $chatCount ?></strong>
                </li>
                <?php if ($auth->isAdmin()): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Informes subidos</span>
                    <strong><?= $uploadCount ?></strong>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-lock me-2"></i>Cambiar Contraseña
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">Contraseña actual</label>
                        <input type="password" class="form-control" name="current_password" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Nueva contraseña</label>
                        <input type="password" class="form-control" name="new_password" required minlength="6">
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirmar nueva contraseña</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Actualizar Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
