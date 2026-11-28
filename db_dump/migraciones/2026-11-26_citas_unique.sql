-- Migración para una base de datos YA inicializada (el volumen ./mysql existe y
-- docker-entrypoint-initdb.d no vuelve a ejecutar scripts.sql).
-- MySQL ignora las subcarpetas de docker-entrypoint-initdb.d, por eso este archivo
-- no se ejecuta solo. Correrlo a mano, por ejemplo:
--   docker exec -i base_datos sh -c 'mysql -uroot -p"$(cat /run/secrets/db_password)" citas_medicas' < db_dump/migraciones/2026-11-26_citas_unique.sql

USE citas_medicas;

-- 1) Revisar que no existan duplicados (si devuelve filas, hay que cancelar o mover esas citas antes)
SELECT medico_id, fecha_hora, COUNT(*) AS cantidad
FROM citas
WHERE estado = 'Programada'
GROUP BY medico_id, fecha_hora
HAVING COUNT(*) > 1;

-- 2) Columna generada + índice único
ALTER TABLE citas
    ADD COLUMN slot_activo TINYINT GENERATED ALWAYS AS (IF(estado = 'Programada', 1, NULL)) STORED,
    ADD UNIQUE KEY uq_cita_medico_horario (medico_id, fecha_hora, slot_activo);
