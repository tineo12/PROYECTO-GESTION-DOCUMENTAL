-- =============================================
-- BASE DE DATOS 1: AUTH_DB
-- Gestión de Usuarios, Roles y Seguridad
-- =============================================

CREATE DATABASE IF NOT EXISTS auth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE auth_db;

-- Tabla de Roles
CREATE TABLE roles (
    rol_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(200),
    permisos JSON, -- {"documentos": ["view", "create"], "pagos": ["view"]}
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Tabla de Departamentos
CREATE TABLE departamentos (
    departamento_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_departamento VARCHAR(100) NOT NULL,
    tipo_departamento ENUM('Academico', 'Administrativo') NOT NULL,
    descripcion VARCHAR(200),
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Tabla Principal de Usuarios
CREATE TABLE usuarios (
    usuario_id INT AUTO_INCREMENT PRIMARY KEY,
    numero_documento VARCHAR(20) NOT NULL UNIQUE,
    tipo_documento VARCHAR(10) DEFAULT 'DNI',
    nombres VARCHAR(100) NOT NULL,
    apellido_paterno VARCHAR(100) NOT NULL,
    apellido_materno VARCHAR(100),
    email VARCHAR(150) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    departamento_id INT,
    rol_id INT NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    salt_hash VARCHAR(100),
    fecha_contratacion DATE,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso DATETIME,
    activo BOOLEAN DEFAULT TRUE,
    es_docente BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (departamento_id) REFERENCES departamentos(departamento_id),
    FOREIGN KEY (rol_id) REFERENCES roles(rol_id)
) ENGINE=InnoDB;

-- Tabla de Docentes (Extensión de Usuarios)
CREATE TABLE docentes (
    docente_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    codigo_docente VARCHAR(20) UNIQUE,
    especialidad VARCHAR(100),
    grado_academico VARCHAR(50),
    tipo_contrato ENUM('Tiempo Completo', 'Tiempo Parcial', 'Por Horas') NOT NULL,
    tarifa_hora DECIMAL(10,2) NOT NULL,
    fecha_ingreso DATE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabla de Sesiones (para JWT y control de acceso)
CREATE TABLE sesiones_usuario (
    sesion_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_sesion VARCHAR(500) UNIQUE,
    fecha_inicio DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_expiracion DATETIME,
    direccion_ip VARCHAR(45),
    navegador VARCHAR(200),
    activa BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabla de Auditoría General
CREATE TABLE auditoria_general (
    auditoria_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    accion VARCHAR(100) NOT NULL,
    modulo VARCHAR(50) NOT NULL, -- 'auth', 'hours', 'documents', 'notifications'
    detalle_accion TEXT,
    tabla_afectada VARCHAR(100),
    id_registro_afectado INT,
    fecha_accion DATETIME DEFAULT CURRENT_TIMESTAMP,
    direccion_ip VARCHAR(45),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id)
) ENGINE=InnoDB;

-- Índices para optimización
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_usuarios_username ON usuarios(username);
CREATE INDEX idx_usuarios_activo ON usuarios(activo);
CREATE INDEX idx_usuarios_es_docente ON usuarios(es_docente);
CREATE INDEX idx_docentes_codigo ON docentes(codigo_docente);
CREATE INDEX idx_sesiones_token ON sesiones_usuario(token_sesion);
CREATE INDEX idx_auditoria_fecha ON auditoria_general(fecha_accion);
CREATE INDEX idx_auditoria_modulo ON auditoria_general(modulo);

-- Datos iniciales
INSERT INTO roles (nombre_rol, descripcion, permisos) VALUES
('Administrador', 'Acceso total al sistema', '{"all": ["*"]}'),
('RRHH', 'Personal de Recursos Humanos', '{"documentos": ["*"], "tramites": ["*"], "usuarios": ["view"]}'),
('Contabilidad', 'Gestión de pagos', '{"pagos": ["*"], "asistencias": ["view"], "documentos": ["view"]}'),
('Docente', 'Profesor de la institución', '{"asistencias": ["create", "view"], "documentos": ["view"], "tramites": ["create", "view"]}'),
('Supervisor', 'Supervisor académico', '{"asistencias": ["*"], "usuarios": ["view"]}');

INSERT INTO departamentos (nombre_departamento, tipo_departamento, descripcion) VALUES
('Recursos Humanos', 'Administrativo', 'Gestión de personal'),
('Contabilidad', 'Administrativo', 'Gestión contable y financiera'),
('Sistemas', 'Academico', 'Ingeniería de Sistemas'),
('Matemáticas', 'Academico', 'Ciencias Matemáticas'),
('Administración', 'Academico', 'Ciencias Administrativas'),
('Derecho', 'Academico', 'Ciencias Jurídicas');

-- Usuario administrador por defecto (password: admin123)
INSERT INTO usuarios (numero_documento, nombres, apellido_paterno, email, rol_id, username, password_hash, activo) VALUES
('00000000', 'Administrador', 'Sistema', 'admin@pontificia.edu.pe', 1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', TRUE);

-- Evento: Limpiar sesiones expiradas
USE auth_db;

DELIMITER //
CREATE EVENT evt_limpiar_sesiones_expiradas
ON SCHEDULE EVERY 1 HOUR
DO
BEGIN
    DELETE FROM sesiones_usuario
    WHERE fecha_expiracion < NOW()
      AND activa = TRUE;
END//
DELIMITER ;