<?php
/**
 * Clase de Autenticación
 * Gestiona login, logout, sesiones y permisos
 */

require_once __DIR__ . '/../config/database.php';

class Auth {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDBConnection();
        $this->initSession();
    }
    
    /**
     * Inicializa la sesión
     */
    private function initSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Intenta autenticar al usuario
     */
    public function login(string $username, string $password): array {
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, password, nombre, rol, activo 
                FROM usuarios 
                WHERE username = ? OR email = ?
            ");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Usuario no encontrado'];
            }
            
            if (!$user['activo']) {
                return ['success' => false, 'message' => 'Usuario desactivado'];
            }
            
            if (!password_verify($password, $user['password'])) {
                $this->logActivity(null, 'login_fallido', "Intento fallido para: $username");
                return ['success' => false, 'message' => 'Contraseña incorrecta'];
            }
            
            // Login exitoso
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['rol'] = $user['rol'];
            $_SESSION['login_time'] = time();
            
            // Actualizar último acceso
            $stmt = $this->db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $this->logActivity($user['id'], 'login', 'Inicio de sesión exitoso');
            
            return ['success' => true, 'message' => 'Login exitoso', 'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'nombre' => $user['nombre'],
                'rol' => $user['rol']
            ]];
            
        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del servidor'];
        }
    }
    
    /**
     * Cierra la sesión del usuario
     */
    public function logout(): void {
        if ($this->isLoggedIn()) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'Cierre de sesión');
        }
        
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Verifica si hay una sesión activa
     */
    public function isLoggedIn(): bool {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
            return false;
        }
        
        // Verificar expiración de sesión
        if (time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
            $this->logout();
            return false;
        }
        
        // Renovar tiempo de sesión
        $_SESSION['login_time'] = time();
        
        return true;
    }
    
    /**
     * Verifica si el usuario es administrador
     */
    public function isAdmin(): bool {
        return $this->isLoggedIn() && isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
    }
    
    /**
     * Obtiene el ID del usuario actual
     */
    public function getUserId(): ?int {
        return $this->isLoggedIn() ? (int)$_SESSION['user_id'] : null;
    }
    
    /**
     * Obtiene información del usuario actual
     */
    public function getCurrentUser(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'nombre' => $_SESSION['nombre'],
            'rol' => $_SESSION['rol']
        ];
    }
    
    /**
     * Requiere autenticación para acceder
     */
    public function requireLogin(): void {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }
    
    /**
     * Requiere rol de administrador
     */
    public function requireAdmin(): void {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            header('Location: index.php?error=permisos');
            exit;
        }
    }
    
    /**
     * Registra actividad en el log
     */
    public function logActivity(?int $userId, string $action, ?string $description = null): void {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $stmt = $this->db->prepare("
                INSERT INTO logs_actividad (usuario_id, accion, descripcion, ip) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $action, $description, $ip]);
        } catch (Exception $e) {
            error_log("Error al registrar actividad: " . $e->getMessage());
        }
    }
    
    /**
     * Crea un nuevo usuario
     */
    public function createUser(string $username, string $email, string $password, string $nombre, string $rol = 'visitante'): array {
        try {
            // Verificar si ya existe
            $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'El usuario o email ya existe'];
            }
            
            // Crear usuario
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                INSERT INTO usuarios (username, email, password, nombre, rol) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$username, $email, $hashedPassword, $nombre, $rol]);
            
            $this->logActivity($this->getUserId(), 'crear_usuario', "Usuario creado: $username");
            
            return ['success' => true, 'message' => 'Usuario creado correctamente', 'id' => $this->db->lastInsertId()];
            
        } catch (Exception $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al crear usuario'];
        }
    }
    
    /**
     * Obtiene lista de usuarios (solo admin)
     */
    public function getUsers(): array {
        $stmt = $this->db->query("
            SELECT id, username, email, nombre, rol, activo, ultimo_acceso, fecha_creacion 
            FROM usuarios 
            ORDER BY fecha_creacion DESC
        ");
        return $stmt->fetchAll();
    }
    
    /**
     * Actualiza estado de usuario
     */
    public function toggleUserStatus(int $userId): array {
        try {
            $stmt = $this->db->prepare("UPDATE usuarios SET activo = NOT activo WHERE id = ?");
            $stmt->execute([$userId]);
            
            $this->logActivity($this->getUserId(), 'toggle_usuario', "Estado cambiado para usuario ID: $userId");
            
            return ['success' => true, 'message' => 'Estado actualizado'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al actualizar estado'];
        }
    }
}
