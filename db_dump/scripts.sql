-- Tablas del Sistema
SET NAMES utf8mb4;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN DEFAULT 1,
    tkRef VARCHAR(255),
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    fecha_nacimiento DATE NOT NULL,    
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE medicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL, -- Vinculado para login
    especialidad_id INT NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    licencia VARCHAR(50) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (especialidad_id) REFERENCES especialidades(id)
);

CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT, -- Vinculado para login
    nombre_completo VARCHAR(150) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    medico_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado ENUM('Programada', 'Completada', 'Cancelada') DEFAULT 'Programada',
    motivo TEXT,
    -- 1 solo cuando la cita está Programada; NULL en otro caso (UNIQUE admite varios NULL),
    -- así un horario cancelado o completado puede volver a agendarse
    slot_activo TINYINT GENERATED ALWAYS AS (IF(estado = 'Programada', 1, NULL)) STORED,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (medico_id) REFERENCES medicos(id),
    -- evita dos citas programadas del mismo médico a la misma hora (incluso con peticiones simultáneas)
    UNIQUE KEY uq_cita_medico_horario (medico_id, fecha_hora, slot_activo),
    -- evita dos citas programadas del mismo paciente a la misma hora (RN-03)
    UNIQUE KEY uq_cita_paciente_horario (paciente_id, fecha_hora, slot_activo)
);

-- Procedimiento Almacenado: Agendar Cita con validación
DELIMITER //
CREATE PROCEDURE sp_crear_cita(
    IN p_paciente_id INT,
    IN p_medico_id INT,
    IN p_fecha_hora DATETIME,
    IN p_motivo TEXT,
    OUT p_resultado VARCHAR(100)
)
BEGIN
    DECLARE v_existe INT;

    -- Verificar que el médico no tenga otra cita en esa hora exacta
    SELECT COUNT(*) INTO v_existe 
    FROM citas 
    WHERE medico_id = p_medico_id 
      AND fecha_hora = p_fecha_hora 
      AND estado = 'Programada';

    IF v_existe > 0 THEN
        SET p_resultado = 'Error: El médico ya tiene una cita en ese horario.';
    ELSE
        INSERT INTO citas (paciente_id, medico_id, fecha_hora, motivo)
        VALUES (p_paciente_id, p_medico_id, p_fecha_hora, p_motivo);
        SET p_resultado = 'Cita agendada exitosamente.';
    END IF;
END //

-- SP para obtener citas de un paciente
CREATE PROCEDURE sp_obtener_citas_paciente(
    IN p_paciente_id INT
)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, m.nombre_completo AS medico, e.nombre AS especialidad
    FROM citas c
    INNER JOIN medicos m ON c.medico_id = m.id
    INNER JOIN especialidades e ON m.especialidad_id = e.id
    WHERE c.paciente_id = p_paciente_id
    ORDER BY c.fecha_hora DESC;
END //

-- SP para obtener citas de un paciente
CREATE PROCEDURE sp_obtener_citas_medico(
    IN m_medico_id INT
)
BEGIN
    SELECT c.id, c.fecha_hora, c.estado, c.motivo, p.nombre_completo AS paciente
    FROM citas c
    INNER JOIN pacientes p ON c.paciente_id = p.id
    WHERE c.medico_id = m_medico_id
    ORDER BY c.fecha_hora DESC;
END //

DELIMITER ;

-- Esto es temporal

use citas_medicas;

insert into roles (nombre) values ('Administrador');
insert into roles (nombre) values ('Médico');
insert into roles (nombre) values ('Paciente');

insert into especialidades (nombre) values ('Cardiología');
insert into especialidades (nombre) values ('Dermatología');
insert into especialidades (nombre) values ('Pediatría');


-- insert into medicos (especialidad_id, nombre_completo, licencia, telefono) 

-- values (1, 'Dr. Juan Pérez', 'LIC12345', '555-1234'),
--        (2, 'Dra. María López', 'LIC67890', '555-5678'),
--       (3, 'Dr. Carlos Gómez', 'LIC54321', '555-9876');

-- Usuarios de prueba (contraseña de todos: Prueba2026!)
INSERT INTO usuarios (username, password, rol_id) VALUES
    ('admin1',     '$2y$12$FpRTr1U5VgpY6bQ50eCqOumiRMDuVnpoMBMkXicvofUulLA6Vaq/i', 1),
    ('medico1',    '$2y$12$FpRTr1U5VgpY6bQ50eCqOumiRMDuVnpoMBMkXicvofUulLA6Vaq/i', 2),
    ('medico2',    '$2y$12$FpRTr1U5VgpY6bQ50eCqOumiRMDuVnpoMBMkXicvofUulLA6Vaq/i', 2),
    ('paciente1',  '$2y$12$FpRTr1U5VgpY6bQ50eCqOumiRMDuVnpoMBMkXicvofUulLA6Vaq/i', 3),
    ('paciente2',  '$2y$12$FpRTr1U5VgpY6bQ50eCqOumiRMDuVnpoMBMkXicvofUulLA6Vaq/i', 3);

INSERT INTO administradores (usuario_id, nombre_completo)
SELECT id, 'Administrador Prueba' FROM usuarios WHERE username = 'admin1';

INSERT INTO medicos (usuario_id, especialidad_id, nombre_completo, licencia, telefono)
SELECT id, 1, 'Medico Prueba Uno', 'LIC-PRUEBA-1', '8888-0001' FROM usuarios WHERE username = 'medico1';
INSERT INTO medicos (usuario_id, especialidad_id, nombre_completo, licencia, telefono)
SELECT id, 2, 'Medico Prueba Dos', 'LIC-PRUEBA-2', '8888-0003' FROM usuarios WHERE username = 'medico2';

INSERT INTO pacientes (usuario_id, cedula, nombre_completo, fecha_nacimiento, telefono)
SELECT id, '101110111', 'Paciente Prueba Uno', '1995-05-10', '8888-0002' FROM usuarios WHERE username = 'paciente1';
INSERT INTO pacientes (usuario_id, cedula, nombre_completo, fecha_nacimiento, telefono)
SELECT id, '202220222', 'Paciente Prueba Dos', '1990-03-15', '8888-0004' FROM usuarios WHERE username = 'paciente2';

-- Citas de ejemplo en los tres estados. Las fechas son relativas a la fecha de carga para que
-- las futuras sigan siendo futuras (RN-01).
INSERT INTO citas (paciente_id, medico_id, fecha_hora, estado, motivo)
SELECT p.id, m.id, DATE_FORMAT(NOW() + INTERVAL 10 DAY, '%Y-%m-%d 10:00:00'), 'Programada', 'Control general'
FROM pacientes p, medicos m WHERE p.cedula = '101110111' AND m.licencia = 'LIC-PRUEBA-1';

INSERT INTO citas (paciente_id, medico_id, fecha_hora, estado, motivo)
SELECT p.id, m.id, DATE_FORMAT(NOW() + INTERVAL 11 DAY, '%Y-%m-%d 09:00:00'), 'Programada', NULL
FROM pacientes p, medicos m WHERE p.cedula = '202220222' AND m.licencia = 'LIC-PRUEBA-1';

INSERT INTO citas (paciente_id, medico_id, fecha_hora, estado, motivo)
SELECT p.id, m.id, DATE_FORMAT(NOW() - INTERVAL 10 DAY, '%Y-%m-%d 09:00:00'), 'Programada', 'Cita pasada: el médico puede marcarla como atendida'
FROM pacientes p, medicos m WHERE p.cedula = '101110111' AND m.licencia = 'LIC-PRUEBA-2';

INSERT INTO citas (paciente_id, medico_id, fecha_hora, estado, motivo)
SELECT p.id, m.id, DATE_FORMAT(NOW() - INTERVAL 20 DAY, '%Y-%m-%d 14:00:00'), 'Completada', 'Consulta realizada'
FROM pacientes p, medicos m WHERE p.cedula = '202220222' AND m.licencia = 'LIC-PRUEBA-2';

INSERT INTO citas (paciente_id, medico_id, fecha_hora, estado, motivo)
SELECT p.id, m.id, DATE_FORMAT(NOW() + INTERVAL 15 DAY, '%Y-%m-%d 11:00:00'), 'Cancelada', 'Cancelada por el paciente'
FROM pacientes p, medicos m WHERE p.cedula = '202220222' AND m.licencia = 'LIC-PRUEBA-1';