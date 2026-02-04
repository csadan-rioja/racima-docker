<?php
/**
 * Gestión de Usuarios - Solo administradores
 */
require_once __DIR__ . '/classes/Auth.php';
$auth = new Auth();
$auth->requireAdmin();

$pageTitle = 'Usuarios - RACIMA Tracker';
require_once __DIR__ . '/includes/header.php';

$message = '';
$messageType = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $nombre = trim($_POST['nombre'] ?? '');
        $rol = $_POST['rol'] ?? 'visitante';
        
        if (empty($username) || empty($email) || empty($password) || empty($nombre)) {
            $message = 'Todos los campos son obligatorios.';
            $messageType = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'El email no es válido.';
            $messageType = 'danger';
        } elseif (strlen($password) < 6) {
            $message = 'La contraseña debe tener al menos 6 caracteres.';
            $messageType = 'danger';
        } else {
            $result = $auth->createUser($username, $email, $password, $nombre, $rol);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        }
    } elseif ($action === 'toggle' && isset($_POST['user_id'])) {
        $userId = (int)$_POST['user_id'];
        if ($userId !== $auth->getUserId()) {
            $result = $auth->toggleUserStatus($userId);
            $message = $result['message'];
            $messageType = $result['success'] ? 'success' : 'danger';
        } else {
            $message = 'No puedes desactivar tu propio usuario.';
            $messageType = 'warning';
        }
    }
}

$users = $auth->getUsers();
?>

<div class="row mb-4">
    <div class="col">
        <h2 class="mb-0">
            <i class="bi bi-people me-2"></i>Gestión de Usuarios
        </h2>
        <p class="text-muted mb-0">Administra los usuarios del sistema</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus me-2"></i>Nuevo Usuario
        </button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
    <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Email</th>
                    <th>Nombre</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Último acceso</th>
                    <th>Creado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr class="<?= !$user['activo'] ? 'table-secondary' : '' ?>">
                    <td>
                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                        <?php if ($user['id'] === $auth->getUserId()): ?>
                            <span class="badge bg-info">Tú</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars($user['nombre']) ?></td>
                    <td>
                        <span class="badge bg-<?= $user['rol'] === 'admin' ? 'danger' : 'secondary' ?>">
                            <?= ucfirst($user['rol']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-<?= $user['activo'] ? 'success' : 'secondary' ?>">
                            <?= $user['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td>
                        <?= $user['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($user['ultimo_acceso'])) : '-' ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($user['fecha_creacion'])) ?></td>
                    <td>
                        <?php if ($user['id'] !== $auth->getUserId()): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro?')">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-<?= $user['activo'] ? 'warning' : 'success' ?>" 
                                    title="<?= $user['activo'] ? 'Desactivar' : 'Activar' ?>">
                                <i class="bi bi-<?= $user['activo'] ? 'pause' : 'play' ?>"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Usuario</label>
                        <input type="text" class="form-control" name="username" required 
                               pattern="[a-zA-Z0-9_]+" title="Solo letras, números y guiones bajos">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <input type="password" class="form-control" name="password" required minlength="6">
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <select class="form-select" name="rol">
                            <option value="visitante">Visitante</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-2"></i>Crear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
