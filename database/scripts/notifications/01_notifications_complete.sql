-- =============================================
-- BASE DE DATOS 4: NOTIFICATIONS_DB
-- Sistema Centralizado de Notificaciones
-- =============================================

CREATE DATABASE IF NOT EXISTS notifications_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE notifications_db;

-- Referencia a Usuarios
CREATE TABLE usuarios_ref (
    usuario_id INT PRIMARY KEY,
    nombres_completos VARCHAR(300) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefono VARCHAR(20),
    preferencias_notificacion JSON, -- {"email": true, "sms": false, "push": true}
    activo BOOLEAN DEFAULT TRUE,
    fecha_sync TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Plantillas de Notificaciones
CREATE TABLE plantillas_notificacion (
    plantilla_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_plantilla VARCHAR(100) NOT NULL UNIQUE,
    tipo_notificacion ENUM('Email', 'SMS', 'Push', 'Sistema') NOT NULL,
    asunto_template VARCHAR(200),
    cuerpo_template TEXT NOT NULL,
    variables_disponibles JSON, -- ["{{nombre}}", "{{documento}}", "{{fecha}}"]
    activa BOOLEAN DEFAULT TRUE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Notificaciones
CREATE TABLE notificaciones (
    notificacion_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo_notificacion ENUM('Documento Nuevo', 'Documento Actualizado', 'Tramite Actualizado', 'Pago Procesado', 'Observacion Pago', 'Recordatorio', 'Alerta Sistema') NOT NULL,
    modulo_origen VARCHAR(50), -- 'documents', 'hours', 'payments', 'tramites'
    referencia_id INT, -- ID del documento/trámite/pago relacionado
    titulo VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    prioridad ENUM('Baja', 'Normal', 'Alta', 'Urgente') DEFAULT 'Normal',
    leida BOOLEAN DEFAULT FALSE,
    fecha_notificacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_lectura DATETIME,
    expira_en DATETIME, -- Notificaciones temporales
    accion_url VARCHAR(500), -- URL para redirigir al hacer click
    FOREIGN KEY (usuario_id) REFERENCES usuarios_ref(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Cola de Emails
CREATE TABLE cola_emails (
    email_id INT AUTO_INCREMENT PRIMARY KEY,
    notificacion_id INT,
    destinatario_email VARCHAR(150) NOT NULL,
    asunto VARCHAR(255) NOT NULL,
    cuerpo_html TEXT NOT NULL,
    cuerpo_texto TEXT,
    estado ENUM('pendiente', 'enviado', 'fallido', 'reintentando') DEFAULT 'pendiente',
    intentos INT DEFAULT 0,
    max_intentos INT DEFAULT 3,
    fecha_programado DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_enviado DATETIME,
    error_mensaje TEXT,
    FOREIGN KEY (notificacion_id) REFERENCES notificaciones(notificacion_id)
) ENGINE=InnoDB;

-- Notificaciones Masivas (Broadcast)
CREATE TABLE notificaciones_masivas (
    broadcast_id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    filtro_roles JSON, -- ["Docente", "Administrativo"]
    filtro_departamentos JSON, -- ["Sistemas", "Matemáticas"]
    prioridad ENUM('Baja', 'Normal', 'Alta', 'Urgente') DEFAULT 'Normal',
    estado ENUM('borrador', 'programado', 'enviando', 'completado', 'cancelado') DEFAULT 'borrador',
    fecha_programado DATETIME,
    fecha_inicio_envio DATETIME,
    fecha_fin_envio DATETIME,
    total_destinatarios INT DEFAULT 0,
    total_enviados INT DEFAULT 0,
    total_leidos INT DEFAULT 0,
    creado_por INT NOT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creado_por) REFERENCES usuarios_ref(usuario_id)
) ENGINE=InnoDB;

-- Configuración de Notificaciones por Usuario
CREATE TABLE configuracion_notificaciones (
    config_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    notificar_documentos BOOLEAN DEFAULT TRUE,
    notificar_tramites BOOLEAN DEFAULT TRUE,
    notificar_pagos BOOLEAN DEFAULT TRUE,
    notificar_asistencias BOOLEAN DEFAULT TRUE,
    canal_preferido ENUM('Email', 'SMS', 'Push', 'Todos') DEFAULT 'Email',
    horario_no_molestar_inicio TIME,
    horario_no_molestar_fin TIME,
    frecuencia_resumen ENUM('Inmediato', 'Diario', 'Semanal', 'Ninguno') DEFAULT 'Inmediato',
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios_ref(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Índices
CREATE INDEX idx_notificaciones_usuario_leida ON notificaciones(usuario_id, leida);
CREATE INDEX idx_notificaciones_fecha ON notificaciones(fecha_notificacion);
CREATE INDEX idx_notificaciones_modulo ON notificaciones(modulo_origen, referencia_id);
CREATE INDEX idx_cola_emails_estado ON cola_emails(estado);
CREATE INDEX idx_broadcast_estado ON notificaciones_masivas(estado);

-- Datos iniciales
INSERT INTO plantillas_notificacion (nombre_plantilla, tipo_notificacion, asunto_template, cuerpo_template, variables_disponibles) VALUES
('documento_nuevo', 'Email', 'Nuevo documento disponible: {{titulo}}', 
'Estimado/a {{nombre}},\n\nSe ha publicado un nuevo documento: {{titulo}}\nFecha de emisión: {{fecha}}\n\nPuede acceder al documento desde su panel personal.\n\nSaludos,\nSistema de Gestión Documental', 
'["{{nombre}}", "{{titulo}}", "{{fecha}}"]'),
('tramite_actualizado', 'Email', 'Actualización en su trámite {{numero_tramite}}',
'Estimado/a {{nombre}},\n\nSu trámite {{numero_tramite}} ha sido actualizado.\nEstado actual: {{estado}} ({{porcentaje}}% completado)\n\nComentario: {{comentario}}\n\nSaludos,\nSistema de Gestión Documental',
'["{{nombre}}", "{{numero_tramite}}", "{{estado}}", "{{porcentaje}}", "{{comentario}}"]'),
('pago_procesado', 'Email', 'Boleta de pago disponible - {{periodo}}',
'Estimado/a {{nombre}},\n\nSu boleta de pago correspondiente al periodo {{periodo}} está disponible.\nMonto total: S/ {{monto}}\n\nPuede descargarla desde su panel personal.\n\nSaludos,\nDepartamento de Contabilidad',
'["{{nombre}}", "{{periodo}}", "{{monto}}"]');

-- Evento: Marcar notificaciones antiguas como expiradas
USE notifications_db;

DELIMITER //
CREATE EVENT evt_expirar_notificaciones_antiguas
ON SCHEDULE EVERY 1 DAY
STARTS CONCAT(CURDATE(), ' 02:00:00')
DO
BEGIN
    UPDATE notificaciones
    SET expira_en = NOW()
    WHERE fecha_notificacion < DATE_SUB(NOW(), INTERVAL 30 DAY)
      AND leida = FALSE
      AND expira_en IS NULL;
END//
DELIMITER ;