-- =============================================
-- BASE DE DATOS 2: HOURS_PAYMENTS_DB
-- Asistencias, Consolidados y Pagos
-- =============================================

CREATE DATABASE IF NOT EXISTS hours_payments_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hours_payments_db;

-- Referencia a Docentes (sincronizada desde auth_db)
CREATE TABLE docentes_ref (
    docente_id INT PRIMARY KEY,
    usuario_id INT NOT NULL,
    codigo_docente VARCHAR(20),
    nombres_completos VARCHAR(300) NOT NULL,
    email VARCHAR(150) NOT NULL,
    tarifa_hora DECIMAL(10,2) NOT NULL,
    tipo_contrato VARCHAR(50),
    activo BOOLEAN DEFAULT TRUE,
    fecha_sync TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de Feriados (para excluir de asistencias)
CREATE TABLE feriados (
    feriado_id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL UNIQUE,
    descripcion VARCHAR(255) NOT NULL,
    es_laborable BOOLEAN DEFAULT FALSE
) ENGINE=InnoDB;

-- Tabla de Asistencia Docente
CREATE TABLE asistencia_docente (
    asistencia_id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    fecha_asistencia DATE NOT NULL,
    hora_entrada TIME,
    hora_salida TIME,
    horas_trabajadas DECIMAL(5,2) AS (
        CASE 
            WHEN hora_entrada IS NOT NULL AND hora_salida IS NOT NULL 
            THEN TIMESTAMPDIFF(MINUTE, CONCAT(fecha_asistencia, ' ', hora_entrada), CONCAT(fecha_asistencia, ' ', hora_salida)) / 60
            ELSE 0 
        END
    ) STORED,
    tipo_asistencia ENUM('Presente', 'Tardanza', 'Falta', 'Permiso', 'Licencia', 'Feriado') DEFAULT 'Presente',
    observaciones TEXT,
    confirmado BOOLEAN DEFAULT FALSE,
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    registrador_id INT,
    FOREIGN KEY (docente_id) REFERENCES docentes_ref(docente_id),
    UNIQUE KEY unique_asistencia (docente_id, fecha_asistencia)
) ENGINE=InnoDB;

-- Tabla de Consolidado Mensual de Asistencias
CREATE TABLE consolidado_asistencias (
    consolidado_id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    anio INT NOT NULL,
    mes INT NOT NULL CHECK (mes BETWEEN 1 AND 12),
    total_horas_trabajadas DECIMAL(10,2) DEFAULT 0,
    total_dias_asistidos INT DEFAULT 0,
    total_faltas INT DEFAULT 0,
    total_tardanzas INT DEFAULT 0,
    total_permisos INT DEFAULT 0,
    monto_base_calculado DECIMAL(12,2) DEFAULT 0,
    monto_bonificaciones DECIMAL(12,2) DEFAULT 0,
    monto_deducciones DECIMAL(12,2) DEFAULT 0,
    monto_total DECIMAL(12,2) AS (monto_base_calculado + monto_bonificaciones - monto_deducciones) STORED,
    aprobado_supervisor BOOLEAN DEFAULT FALSE,
    fecha_aprobacion_supervisor DATETIME,
    aprobado_contabilidad BOOLEAN DEFAULT FALSE,
    fecha_aprobacion_contabilidad DATETIME,
    fecha_generacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (docente_id) REFERENCES docentes_ref(docente_id),
    UNIQUE KEY unique_consolidado (docente_id, anio, mes)
) ENGINE=InnoDB;

-- Tabla de Pagos (generada automáticamente)
CREATE TABLE pagos (
    pago_id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    consolidado_id INT NOT NULL,
    numero_boleta VARCHAR(50) UNIQUE NOT NULL,
    periodo_inicio DATE NOT NULL,
    periodo_fin DATE NOT NULL,
    monto_total DECIMAL(12,2) NOT NULL,
    estado_pago ENUM('pendiente', 'aprobado', 'pagado', 'observado') DEFAULT 'pendiente',
    fecha_generacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_aprobacion DATETIME,
    fecha_pago DATE,
    metodo_pago ENUM('Transferencia', 'Cheque', 'Efectivo') DEFAULT 'Transferencia',
    numero_operacion VARCHAR(100),
    observaciones_pago TEXT,
    pdf_url VARCHAR(500), -- Ruta de la boleta en PDF
    FOREIGN KEY (docente_id) REFERENCES docentes_ref(docente_id),
    FOREIGN KEY (consolidado_id) REFERENCES consolidado_asistencias(consolidado_id)
) ENGINE=InnoDB;

-- Tabla de Detalle de Pago (desglose)
CREATE TABLE detalle_pago (
    detalle_pago_id INT AUTO_INCREMENT PRIMARY KEY,
    pago_id INT NOT NULL,
    concepto VARCHAR(100) NOT NULL, -- 'Horas trabajadas', 'Bonificación', 'Deducción'
    cantidad DECIMAL(10,2),
    monto_unitario DECIMAL(10,2),
    monto_total DECIMAL(10,2) NOT NULL,
    tipo_concepto ENUM('ingreso', 'egreso') NOT NULL,
    observaciones TEXT,
    FOREIGN KEY (pago_id) REFERENCES pagos(pago_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabla de Bonificaciones
CREATE TABLE bonificaciones (
    bonificacion_id INT AUTO_INCREMENT PRIMARY KEY,
    docente_id INT NOT NULL,
    tipo_bono VARCHAR(50) NOT NULL, -- 'Puntualidad', 'Desempeño', 'Antiguedad'
    monto DECIMAL(10,2) NOT NULL,
    fecha_asignacion DATE NOT NULL,
    periodo_aplicacion VARCHAR(20), -- '2024-01' (año-mes)
    descripcion TEXT,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (docente_id) REFERENCES docentes_ref(docente_id)
) ENGINE=InnoDB;

-- Tabla de Observaciones/Reclamos de Pago
CREATE TABLE observaciones_pago (
    observacion_id INT AUTO_INCREMENT PRIMARY KEY,
    pago_id INT NOT NULL,
    docente_id INT NOT NULL,
    tipo_reclamo ENUM('Error en horas', 'Falta bonificación', 'Descuento incorrecto', 'Otro') NOT NULL,
    fecha_observacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    descripcion TEXT NOT NULL,
    estado ENUM('pendiente', 'en_revision', 'resuelto', 'rechazado') DEFAULT 'pendiente',
    respuesta_contabilidad TEXT,
    fecha_respuesta DATETIME,
    usuario_revisor_id INT,
    FOREIGN KEY (pago_id) REFERENCES pagos(pago_id),
    FOREIGN KEY (docente_id) REFERENCES docentes_ref(docente_id)
) ENGINE=InnoDB;

-- Índices
CREATE INDEX idx_asistencia_fecha ON asistencia_docente(fecha_asistencia);
CREATE INDEX idx_asistencia_docente ON asistencia_docente(docente_id, fecha_asistencia);
CREATE INDEX idx_consolidado_periodo ON consolidado_asistencias(docente_id, anio, mes);
CREATE INDEX idx_pagos_estado ON pagos(estado_pago);
CREATE INDEX idx_pagos_docente ON pagos(docente_id);
CREATE INDEX idx_observaciones_estado ON observaciones_pago(estado);

-- Datos iniciales
INSERT INTO feriados (fecha, descripcion) VALUES
('2025-01-01', 'Año Nuevo'),
('2025-04-17', 'Jueves Santo'),
('2025-04-18', 'Viernes Santo'),
('2025-05-01', 'Día del Trabajo'),
('2025-06-29', 'San Pedro y San Pablo'),
('2025-07-28', 'Fiestas Patrias'),
('2025-07-29', 'Fiestas Patrias'),
('2025-08-30', 'Santa Rosa de Lima'),
('2025-10-08', 'Combate de Angamos'),
('2025-11-01', 'Todos los Santos'),
('2025-12-08', 'Inmaculada Concepción'),
('2025-12-25', 'Navidad');

-- Procedimiento para generar consolidado mensual
USE hours_payments_db;

DELIMITER //
CREATE PROCEDURE sp_generar_consolidado_mensual(
    IN p_anio INT,
    IN p_mes INT
)
BEGIN
    -- [todo el contenido del procedimiento]
END//
DELIMITER ;

-- Procedimiento para generar pago automático
DELIMITER //
CREATE PROCEDURE sp_generar_pago_mensual(
    IN p_consolidado_id INT
)
BEGIN
    -- [todo el contenido]
END//
DELIMITER ;

-- Vista útil: Resumen de asistencias por docente
CREATE VIEW vista_resumen_asistencias AS
SELECT 
    d.docente_id,
    d.codigo_docente,
    d.nombres_completos,
    d.email,
    YEAR(a.fecha_asistencia) as anio,
    MONTH(a.fecha_asistencia) as mes,
    COUNT(*) as total_registros,
    SUM(CASE WHEN a.tipo_asistencia = 'Presente' THEN 1 ELSE 0 END) as dias_presente,
    SUM(CASE WHEN a.tipo_asistencia = 'Tardanza' THEN 1 ELSE 0 END) as dias_tardanza,
    SUM(CASE WHEN a.tipo_asistencia = 'Falta' THEN 1 ELSE 0 END) as dias_falta,
    SUM(CASE WHEN a.tipo_asistencia IN ('Presente', 'Tardanza') THEN a.horas_trabajadas ELSE 0 END) as total_horas,
    d.tarifa_hora,
    SUM(CASE WHEN a.tipo_asistencia IN ('Presente', 'Tardanza') THEN a.horas_trabajadas ELSE 0 END) * d.tarifa_hora as monto_estimado
FROM asistencia_docente a
JOIN docentes_ref d ON a.docente_id = d.docente_id
GROUP BY d.docente_id, d.codigo_docente, d.nombres_completos, d.email, YEAR(a.fecha_asistencia), MONTH(a.fecha_asistencia), d.tarifa_hora;

-- Evento: Generar consolidados automáticamente
SET GLOBAL event_scheduler = ON;

DELIMITER //
CREATE EVENT evt_generar_consolidado_mensual
ON SCHEDULE EVERY 1 DAY
STARTS CONCAT(CURDATE(), ' 23:00:00')
DO
BEGIN
    -- [contenido]
END//
DELIMITER ;