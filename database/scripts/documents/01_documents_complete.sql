-- =============================================
-- BASE DE DATOS 3: DOCUMENTS_DB
-- Documentos Laborales y Trámites
-- =============================================

CREATE DATABASE IF NOT EXISTS documents_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE documents_db;

-- Referencia a Usuarios
CREATE TABLE usuarios_ref (
    usuario_id INT PRIMARY KEY,
    nombres_completos VARCHAR(300) NOT NULL,
    email VARCHAR(150) NOT NULL,
    rol VARCHAR(50) NOT NULL,
    departamento VARCHAR(100),
    es_docente BOOLEAN DEFAULT FALSE,
    activo BOOLEAN DEFAULT TRUE,
    fecha_sync TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tipos de Documentos
CREATE TABLE tipos_documento (
    tipo_documento_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_tipo VARCHAR(100) NOT NULL,
    categoria ENUM('Reglamento', 'Manual', 'Contrato', 'Boleta', 'Certificado', 'Constancia', 'Otro') NOT NULL,
    requiere_confidencialidad BOOLEAN DEFAULT TRUE,
    requiere_aprobacion_rrhh BOOLEAN DEFAULT TRUE,
    genera_automaticamente BOOLEAN DEFAULT FALSE, -- True para boletas
    tiempo_retencion INT DEFAULT 5, -- años
    descripcion VARCHAR(200),
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Documentos Laborales
CREATE TABLE documentos_laborales (
    documento_id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_documento_id INT NOT NULL,
    usuario_destino_id INT NOT NULL, -- A QUIÉN se le entrega
    numero_documento VARCHAR(50) UNIQUE,
    titulo_documento VARCHAR(200) NOT NULL,
    descripcion TEXT,
    ruta_archivo VARCHAR(500) NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    tamano_archivo BIGINT,
    formato_archivo VARCHAR(10) DEFAULT 'PDF',
    hash_archivo VARCHAR(255), -- SHA-256 para verificar integridad
    fecha_emision DATE NOT NULL,
    fecha_vencimiento DATE,
    es_confidencial BOOLEAN DEFAULT TRUE,
    requiere_notificacion BOOLEAN DEFAULT TRUE,
    usuario_creador_id INT NOT NULL, -- QUIÉN lo creó (RRHH/Sistema)
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    ultima_modificacion DATETIME,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (tipo_documento_id) REFERENCES tipos_documento(tipo_documento_id),
    FOREIGN KEY (usuario_destino_id) REFERENCES usuarios_ref(usuario_id),
    FOREIGN KEY (usuario_creador_id) REFERENCES usuarios_ref(usuario_id)
) ENGINE=InnoDB;

-- Acceso a Documentos (Auditoría)
CREATE TABLE acceso_documentos (
    acceso_id INT AUTO_INCREMENT PRIMARY KEY,
    documento_id INT NOT NULL,
    usuario_id INT NOT NULL,
    fecha_acceso DATETIME DEFAULT CURRENT_TIMESTAMP,
    tipo_acceso ENUM('Visualizacion', 'Descarga', 'Impresion') NOT NULL,
    direccion_ip VARCHAR(45),
    navegador VARCHAR(200),
    exitoso BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (documento_id) REFERENCES documentos_laborales(documento_id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios_ref(usuario_id)
) ENGINE=InnoDB;

-- Tipos de Trámites
CREATE TABLE tipos_tramite (
    tipo_tramite_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_tramite VARCHAR(100) NOT NULL,
    descripcion VARCHAR(300),
    categoria ENUM('Solicitud Documento', 'Reclamo Pago', 'Reclamo Horas', 'Actualización Datos', 'Otro') NOT NULL,
    tiempo_estimado INT DEFAULT 3, -- días
    requiere_aprobacion BOOLEAN DEFAULT TRUE,
    departamento_responsable VARCHAR(50) DEFAULT 'RRHH',
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Estados de Trámites
CREATE TABLE estados_tramite (
    estado_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_estado VARCHAR(50) NOT NULL UNIQUE,
    porcentaje_avance INT CHECK (porcentaje_avance BETWEEN 0 AND 100),
    descripcion VARCHAR(200),
    orden INT,
    color_badge VARCHAR(20), -- Para frontend: 'blue', 'yellow', 'green', 'red'
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- Trámites Documentarios
CREATE TABLE tramite_documentario (
    tramite_id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_tramite_id INT NOT NULL,
    usuario_solicitante_id INT NOT NULL,
    numero_tramite VARCHAR(50) UNIQUE NOT NULL, -- TRA-2025-00001
    asunto VARCHAR(200) NOT NULL,
    descripcion TEXT,
    estado_actual_id INT NOT NULL,
    porcentaje_avance INT DEFAULT 0 CHECK (porcentaje_avance BETWEEN 0 AND 100),
    prioridad ENUM('Baja', 'Media', 'Alta', 'Urgente') DEFAULT 'Media',
    fecha_solicitud DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_estimada DATE,
    fecha_finalizacion DATETIME,
    asignado_id INT, -- Usuario de RRHH asignado
    documento_resultante_id INT, -- Si genera un documento
    observaciones TEXT,
    archivos_adjuntos JSON, -- ["archivo1.pdf", "archivo2.jpg"]
    FOREIGN KEY (tipo_tramite_id) REFERENCES tipos_tramite(tipo_tramite_id),
    FOREIGN KEY (usuario_solicitante_id) REFERENCES usuarios_ref(usuario_id),
    FOREIGN KEY (estado_actual_id) REFERENCES estados_tramite(estado_id),
    FOREIGN KEY (asignado_id) REFERENCES usuarios_ref(usuario_id),
    FOREIGN KEY (documento_resultante_id) REFERENCES documentos_laborales(documento_id)
) ENGINE=InnoDB;

-- Historial de Cambios de Trámites
CREATE TABLE historial_tramites (
    historial_id INT AUTO_INCREMENT PRIMARY KEY,
    tramite_id INT NOT NULL,
    estado_anterior_id INT,
    estado_nuevo_id INT NOT NULL,
    usuario_responsable_id INT NOT NULL,
    fecha_cambio DATETIME DEFAULT CURRENT_TIMESTAMP,
    comentario TEXT,
    archivo_adjunto VARCHAR(500),
    FOREIGN KEY (tramite_id) REFERENCES tramite_documentario(tramite_id) ON DELETE CASCADE,
    FOREIGN KEY (estado_anterior_id) REFERENCES estados_tramite(estado_id),
    FOREIGN KEY (estado_nuevo_id) REFERENCES estados_tramite(estado_id),
    FOREIGN KEY (usuario_responsable_id) REFERENCES usuarios_ref(usuario_id)
) ENGINE=InnoDB;

-- Índices
CREATE INDEX idx_documentos_destino ON documentos_laborales(usuario_destino_id);
CREATE INDEX idx_documentos_fecha ON documentos_laborales(fecha_emision);
CREATE INDEX idx_documentos_tipo ON documentos_laborales(tipo_documento_id);
CREATE INDEX idx_acceso_documento ON acceso_documentos(documento_id);
CREATE INDEX idx_tramite_solicitante ON tramite_documentario(usuario_solicitante_id);
CREATE INDEX idx_tramite_estado ON tramite_documentario(estado_actual_id);
CREATE INDEX idx_tramite_numero ON tramite_documentario(numero_tramite);

-- Datos iniciales
INSERT INTO tipos_documento (nombre_tipo, categoria, requiere_aprobacion_rrhh, genera_automaticamente, tiempo_retencion) VALUES
('Contrato de Trabajo', 'Contrato', FALSE, FALSE, 5),
('Adenda Contractual', 'Contrato', TRUE, FALSE, 5),
('Boleta de Pago', 'Boleta', FALSE, TRUE, 5), -- Se genera automáticamente
('Certificado de Trabajo', 'Certificado', TRUE, FALSE, 5),
('Constancia de Trabajo', 'Constancia', TRUE, FALSE, 5),
('Reglamento Interno', 'Reglamento', FALSE, FALSE, 5),
('Manual de Funciones', 'Manual', FALSE, FALSE, 5),
('Liquidación de Beneficios', 'Boleta', TRUE, FALSE, 5);

INSERT INTO estados_tramite (nombre_estado, porcentaje_avance, orden, color_badge, descripcion) VALUES
('Enviado', 0, 1, 'blue', 'Trámite recibido y en cola'),
('En Revisión', 25, 2, 'yellow', 'Siendo revisado por RRHH'),
('Procesando', 50, 3, 'orange', 'En proceso de generación'),
('Aprobado', 75, 4, 'green', 'Aprobado por supervisor'),
('Finalizado', 100, 5, 'green', 'Trámite completado'),
('Rechazado', 0, 6, 'red', 'Trámite rechazado'),
('Observado', 50, 7, 'red', 'Requiere correcciones');

INSERT INTO tipos_tramite (nombre_tramite, categoria, tiempo_estimado, departamento_responsable) VALUES
('Solicitud de Boleta de Pago', 'Solicitud Documento', 2, 'Contabilidad'),
('Solicitud de Certificado Laboral', 'Solicitud Documento', 5, 'RRHH'),
('Solicitud de Constancia de Trabajo', 'Solicitud Documento', 3, 'RRHH'),
('Reclamo sobre Cálculo de Pago', 'Reclamo Pago', 5, 'Contabilidad'),
('Reclamo sobre Horas Trabajadas', 'Reclamo Horas', 5, 'RRHH'),
('Actualización de Datos Personales', 'Actualización Datos', 2, 'RRHH'),
('Solicitud de Liquidación', 'Solicitud Documento', 7, 'RRHH');

-- Trigger: Actualizar porcentaje al cambiar estado de trámite
USE documents_db;

DELIMITER //
CREATE TRIGGER trg_after_tramite_update_estado
BEFORE UPDATE ON tramite_documentario
FOR EACH ROW
BEGIN
    -- [contenido del trigger]
END//
DELIMITER ;

-- Trigger: Registrar historial cuando cambia estado
DELIMITER //
CREATE TRIGGER trg_after_tramite_cambio_estado
AFTER UPDATE ON tramite_documentario
FOR EACH ROW
BEGIN
    -- [contenido]
END//
DELIMITER ;

-- Función para generar número de trámite
USE documents_db;

DELIMITER //
CREATE FUNCTION fn_generar_numero_tramite()
RETURNS VARCHAR(50)
DETERMINISTIC
BEGIN
    DECLARE v_anio INT;
    DECLARE v_contador INT;
    DECLARE v_numero VARCHAR(50);
    
    SET v_anio = YEAR(NOW());
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(numero_tramite, -5) AS UNSIGNED)), 0) + 1
    INTO v_contador
    FROM tramite_documentario
    WHERE numero_tramite LIKE CONCAT('TRA-', v_anio, '-%');
    
    SET v_numero = CONCAT('TRA-', v_anio, '-', LPAD(v_contador, 5, '0'));
    
    RETURN v_numero;
END//
DELIMITER ;