-- Migración para una base de datos YA inicializada (scripts.sql no se vuelve a ejecutar).
-- Correrla a mano:
--   docker exec -i base_datos sh -c 'mysql -uroot -p"$(cat /run/secrets/db_password)" citas_medicas' < db_dump/migraciones/2026-11-29_citas_paciente_unique.sql

USE citas_medicas;

-- 1) Revisar duplicados (si devuelve filas, cancelar o mover esas citas antes)
SELECT paciente_id, fecha_hora, COUNT(*) AS cantidad
FROM citas
WHERE estado = 'Programada'
GROUP BY paciente_id, fecha_hora
HAVING COUNT(*) > 1;

-- 2) Índice único del paciente (RN-03)
ALTER TABLE citas
    ADD UNIQUE KEY uq_cita_paciente_horario (paciente_id, fecha_hora, slot_activo);