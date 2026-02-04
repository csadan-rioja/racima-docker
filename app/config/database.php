<?php
/**
 * Configuración de la base de datos
 * RACIMA Tracker - Configuración para Docker
 */

// Usar variables de entorno si están disponibles, si no usar valores por defecto
define('DB_HOST', getenv('MYSQL_HOST') ?: 'mysql');
define('DB_PORT', getenv('MYSQL_PORT') ?: '3306');
define('DB_NAME', getenv('MYSQL_DATABASE') ?: 'racima_tracker');
define('DB_USER', getenv('MYSQL_USER') ?: 'racima_user');
define('DB_PASS', getenv('MYSQL_PASSWORD') ?: 'racima_password_segura');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'RACIMA Tracker');
define('APP_VERSION', '1.0.0');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Configuración de sesión
define('SESSION_LIFETIME', 3600); // 1 hora

// Zona horaria
date_default_timezone_set('Europe/Madrid');

// Cargar configuración de Gemini AI si existe
$geminiConfig = __DIR__ . '/gemini.php';
if (file_exists($geminiConfig)) {
    require_once $geminiConfig;
}

/**
 * Conexión PDO a la base de datos
 */
function getDBConnection(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        $maxRetries = 10;
        $retryDelay = 3; // segundos
        
        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                return $pdo;
            } catch (PDOException $e) {
                if ($i < $maxRetries - 1) {
                    error_log("Intento de conexión " . ($i + 1) . " fallido. Reintentando en $retryDelay segundos...");
                    sleep($retryDelay);
                } else {
                    error_log("Error de conexión después de $maxRetries intentos: " . $e->getMessage());
                    die("Error de conexión a la base de datos. Por favor, inténtelo más tarde.");
                }
            }
        }
    }
    
    return $pdo;
}
