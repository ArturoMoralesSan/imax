-- Folio de compra por evento (equivale a la migración 2026_12_31_100000).
-- Ejecutar después de eventos.sql y antes de subir el código nuevo. Solo agrega dos columnas a
-- `events` y una a `event_attendees`; no modifica ninguna tabla del negocio.
-- Se puede ejecutar más de una vez sin duplicar nada.

SET NAMES utf8mb4;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'events' AND column_name = 'last_folio') = 0,
  'ALTER TABLE `events` ADD COLUMN `folio_prefix` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `capacity`, ADD COLUMN `last_folio` int unsigned NOT NULL DEFAULT 0 AFTER `folio_prefix`, ADD UNIQUE KEY `events_folio_prefix_unique` (`folio_prefix`)', 'DO 0');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'event_attendees' AND column_name = 'folio') = 0,
  'ALTER TABLE `event_attendees` ADD COLUMN `folio` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `event_id`, ADD UNIQUE KEY `event_attendees_folio_unique` (`folio`)', 'DO 0');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

-- Quien ya pagó o recibió su correo conserva el folio que se le dio.
UPDATE `event_attendees` SET `folio` = CONCAT('EV-', LPAD(`id`, GREATEST(5, CHAR_LENGTH(`id`)), '0'))
WHERE `folio` IS NULL AND (`status` = 'paid' OR `emailed_at` IS NOT NULL);

SET @lote = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_31_100000_add_folio_to_event_attendees', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_31_100000_add_folio_to_event_attendees');
