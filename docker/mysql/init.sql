-- =====================================================
-- RACIMA Tracker - Base de datos
-- Script de inicialización para Docker
-- =====================================================

-- Crear usuario con autenticación compatible
CREATE USER IF NOT EXISTS 'racima_user'@'%' IDENTIFIED WITH mysql_native_password BY 'racima_password';
GRANT ALL PRIVILEGES ON racima_tracker.* TO 'racima_user'@'%';
FLUSH PRIVILEGES;

USE racima_tracker;

-- =====================================================
-- Tabla de usuarios
-- =====================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('admin', 'visitante') NOT NULL DEFAULT 'visitante',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_rol (rol),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de informes semanales
-- =====================================================
CREATE TABLE IF NOT EXISTS informes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    semana INT NOT NULL,
    anio INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    fecha_informe DATE NOT NULL,
    archivo_original VARCHAR(255) NOT NULL,
    subido_por INT NOT NULL,
    fecha_subida DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_semana_anio (semana, anio),
    FOREIGN KEY (subido_por) REFERENCES usuarios(id),
    INDEX idx_fecha_informe (fecha_informe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de KPIs del proyecto evolutivo
-- =====================================================
CREATE TABLE IF NOT EXISTS kpis_evolutivo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    tiques_pendientes INT NOT NULL DEFAULT 0,
    tiques_pendientes_var INT DEFAULT 0,
    tiques_abiertos_semana INT NOT NULL DEFAULT 0,
    tiques_abiertos_semana_var INT DEFAULT 0,
    tiques_cerrados_semana INT NOT NULL DEFAULT 0,
    tiques_cerrados_semana_var INT DEFAULT 0,
    tiques_pte_cierre INT NOT NULL DEFAULT 0,
    tiques_pte_cierre_var INT DEFAULT 0,
    tiques_espera INT NOT NULL DEFAULT 0,
    tiques_espera_var INT DEFAULT 0,
    tiques_progreso INT NOT NULL DEFAULT 0,
    tiques_progreso_var INT DEFAULT 0,
    tiques_abiertos_proyecto INT NOT NULL DEFAULT 0,
    tiques_abiertos_proyecto_var INT DEFAULT 0,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    UNIQUE KEY uk_informe (informe_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de KPIs del proyecto correctivo
-- =====================================================
CREATE TABLE IF NOT EXISTS kpis_correctivo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    tiques_pendientes INT NOT NULL DEFAULT 0,
    tiques_pendientes_var INT DEFAULT 0,
    tiques_abiertos_semana INT NOT NULL DEFAULT 0,
    tiques_abiertos_semana_var INT DEFAULT 0,
    tiques_cerrados_semana INT NOT NULL DEFAULT 0,
    tiques_cerrados_semana_var INT DEFAULT 0,
    tiques_pte_cierre INT NOT NULL DEFAULT 0,
    tiques_pte_cierre_var INT DEFAULT 0,
    tiques_espera INT NOT NULL DEFAULT 0,
    tiques_espera_var INT DEFAULT 0,
    tiques_progreso INT NOT NULL DEFAULT 0,
    tiques_progreso_var INT DEFAULT 0,
    tiques_abiertos_proyecto INT NOT NULL DEFAULT 0,
    tiques_abiertos_proyecto_var INT DEFAULT 0,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    UNIQUE KEY uk_informe (informe_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de tiques del proyecto evolutivo
-- =====================================================
CREATE TABLE IF NOT EXISTS tiques_evolutivo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    descripcion TEXT NOT NULL,
    estado VARCHAR(50) NOT NULL,
    prioridad VARCHAR(20) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    fecha_creacion DATE NULL,
    fecha_cierre DATE NULL,
    resolucion VARCHAR(50) NULL,
    es_nuevo TINYINT(1) DEFAULT 0,
    en_sprint TINYINT(1) DEFAULT 0,
    epica VARCHAR(100) NULL,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    INDEX idx_codigo (codigo),
    INDEX idx_estado (estado),
    INDEX idx_tipo (tipo),
    INDEX idx_epica (epica)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de tiques del proyecto correctivo
-- =====================================================
CREATE TABLE IF NOT EXISTS tiques_correctivo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    descripcion TEXT NOT NULL,
    estado VARCHAR(50) NOT NULL,
    prioridad VARCHAR(10) NOT NULL,
    fecha_creacion DATE NULL,
    fecha_cierre DATE NULL,
    resolucion VARCHAR(50) NULL,
    es_nuevo TINYINT(1) DEFAULT 0,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    INDEX idx_codigo (codigo),
    INDEX idx_estado (estado),
    INDEX idx_prioridad (prioridad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de tiques de coordinación
-- =====================================================
CREATE TABLE IF NOT EXISTS tiques_coordinacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    descripcion TEXT NOT NULL,
    estado VARCHAR(50) NOT NULL,
    prioridad VARCHAR(10) NOT NULL,
    fecha_creacion DATE NULL,
    fecha_cierre DATE NULL,
    resolucion VARCHAR(50) NULL,
    es_nuevo TINYINT(1) DEFAULT 0,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    INDEX idx_codigo (codigo),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de resumen por estado y tipo
-- =====================================================
CREATE TABLE IF NOT EXISTS resumen_estado_tipo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    informe_id INT NOT NULL,
    proyecto ENUM('evolutivo', 'correctivo') NOT NULL,
    estado VARCHAR(50) NOT NULL,
    tipo VARCHAR(50) NULL,
    cantidad INT NOT NULL DEFAULT 0,
    FOREIGN KEY (informe_id) REFERENCES informes(id) ON DELETE CASCADE,
    INDEX idx_proyecto (proyecto),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de historial de chat
-- =====================================================
CREATE TABLE IF NOT EXISTS chat_historial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mensaje TEXT NOT NULL,
    respuesta TEXT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabla de logs de actividad
-- =====================================================
CREATE TABLE IF NOT EXISTS logs_actividad (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    accion VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    ip VARCHAR(45) NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_accion (accion),
    INDEX idx_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insertar usuario administrador por defecto
-- Password: admin123
-- =====================================================
INSERT INTO usuarios (username, email, password, nombre, rol) VALUES
('admin', 'admin@racima.local', '$2y$10$gZi2hRY.YGY.MqrmSBWp/uaOHbWHVH8cRA4ccL6pQFd99GksljFyC', 'Administrador', 'admin')
ON DUPLICATE KEY UPDATE username = username;

-- =====================================================
-- Insertar usuario visitante de prueba
-- Password: visitante123
-- =====================================================
INSERT INTO usuarios (username, email, password, nombre, rol) VALUES
('visitante', 'visitante@racima.local', '$2y$10$h8JY7X.PLBSPp6PYD/nmTOJgQCY08KfTbKyCJuD2ixDVUzpfXpO0W', 'Usuario Visitante', 'visitante')
ON DUPLICATE KEY UPDATE username = username;
