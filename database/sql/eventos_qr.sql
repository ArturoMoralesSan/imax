-- Entrada con QR (equivale a la migración 2026_12_31_110000).
-- Ejecutar después de eventos_folios.sql y antes de subir el código nuevo. Solo agrega una columna
-- a `event_attendees`; no modifica ninguna tabla del negocio.
-- Se puede ejecutar más de una vez sin duplicar nada.

SET NAMES utf8mb4;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'event_attendees' AND column_name = 'checked_in_at') = 0,
  'ALTER TABLE `event_attendees` ADD COLUMN `checked_in_at` datetime DEFAULT NULL AFTER `emailed_at`', 'DO 0');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

-- Los pagados que se capturaron en el panel no tenían token; sin él no hay QR.
UPDATE `event_attendees` SET `token` = UUID() WHERE `token` IS NULL AND `status` = 'paid';

SET @lote = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_31_110000_add_checked_in_at_to_event_attendees', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_31_110000_add_checked_in_at_to_event_attendees');
