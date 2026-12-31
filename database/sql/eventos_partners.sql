-- Partners de los eventos (equivale a la migración 2026_12_31_000000).
-- Ejecutar después de eventos.sql y antes de subir el código nuevo. Solo crea una tabla nueva.
-- Se puede ejecutar más de una vez sin duplicar nada.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `event_partners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `event_partners_event_id_foreign` (`event_id`),
  CONSTRAINT `event_partners_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @lote = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_31_000000_create_event_partners_table', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_31_000000_create_event_partners_table');
