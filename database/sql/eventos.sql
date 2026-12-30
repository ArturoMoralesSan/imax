-- Módulo de Eventos para IMAX (equivale a las 7 migraciones 2026_12_29_*).
-- Respalda la base antes de ejecutarlo. Crea 4 tablas nuevas y agrega permisos y menú;
-- no modifica servicios, gastos, doctores ni ninguna otra tabla del negocio.
-- Se puede ejecutar más de una vez sin duplicar nada.

SET NAMES utf8mb4;

-- 1. Tablas

CREATE TABLE IF NOT EXISTS `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `capacity` int unsigned DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_mobile` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_phases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `event_phases_event_id_foreign` (`event_id`),
  CONSTRAINT `event_phases_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `event_tasks_event_id_foreign` (`event_id`),
  CONSTRAINT `event_tasks_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_attendees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'interested',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phase` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `token` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mp_payment_id` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hold_until` datetime DEFAULT NULL,
  `emailed_at` datetime DEFAULT NULL,
  `follow_up_on` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_attendees_token_unique` (`token`),
  KEY `event_attendees_event_id_foreign` (`event_id`),
  CONSTRAINT `event_attendees_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Permisos (SuperAdmin ya los tiene todos; a otro rol se le asignan desde el panel)

INSERT IGNORE INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
('events.view', 'web', NOW(), NOW()),
('events.create', 'web', NOW(), NOW()),
('events.edit', 'web', NOW(), NOW()),
('events.delete', 'web', NOW(), NOW());

-- 3. Menú "Eventos", justo antes de "Administración"

SET @falta = (SELECT COUNT(*) = 0 FROM `menus` WHERE `name` = 'Eventos');
SET @orden = (SELECT COALESCE(MIN(CASE WHEN `name` = 'Administración' THEN `order` END), MAX(`order`) + 1, 1) FROM `menus`);

UPDATE `menus` SET `order` = `order` + 1 WHERE @falta = 1 AND `order` >= @orden;

INSERT INTO `menus` (`name`, `icon`, `order`, `route`, `is_submenu`, `created_at`, `updated_at`)
SELECT 'Eventos', 'CalendarDays', @orden, NULL, 1, NOW(), NOW() FROM DUAL WHERE @falta = 1;

SET @menu = (SELECT MIN(`id`) FROM `menus` WHERE `name` = 'Eventos');

INSERT INTO `links` (`menu_id`, `name`, `icon`, `order`, `route`, `permission_id`, `created_at`, `updated_at`)
SELECT @menu, 'Nuevo evento', 'FilePlus', 1, 'admin.events.create', p.`id`, NOW(), NOW() FROM `permissions` p
WHERE p.`name` = 'events.create' AND p.`guard_name` = 'web'
  AND NOT EXISTS (SELECT 1 FROM (SELECT `route` FROM `links`) l WHERE l.`route` = 'admin.events.create');

INSERT INTO `links` (`menu_id`, `name`, `icon`, `order`, `route`, `permission_id`, `created_at`, `updated_at`)
SELECT @menu, 'Lista de eventos', 'CalendarDays', 2, 'admin.events.index', p.`id`, NOW(), NOW() FROM `permissions` p
WHERE p.`name` = 'events.view' AND p.`guard_name` = 'web'
  AND NOT EXISTS (SELECT 1 FROM (SELECT `route` FROM `links`) l WHERE l.`route` = 'admin.events.index');

-- 4. Registro de migraciones, por si algún día se usa la consola

SET @lote = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_000000_create_events_tables', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_000000_create_events_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_100000_add_status_to_event_tasks_table', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_100000_add_status_to_event_tasks_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_110000_add_capacity_to_events_table', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_110000_add_capacity_to_events_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_120000_add_public_sales_to_events', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_120000_add_public_sales_to_events');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_130000_add_mobile_image_to_events', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_130000_add_mobile_image_to_events');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_140000_add_profile_to_event_attendees', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_140000_add_profile_to_event_attendees');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_29_150000_add_emailed_at_to_event_attendees', @lote FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) m WHERE m.`migration` = '2026_12_29_150000_add_emailed_at_to_event_attendees');

-- 5. Caché de permisos: sin esto los nuevos tardarían hasta 24 horas en aplicar

DELETE FROM `cache` WHERE `key` LIKE '%spatie.permission.cache';

-- Revisión: debe mostrar 4 tablas, 4 permisos, 2 opciones de menú y 7 migraciones

SELECT
    (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('events', 'event_phases', 'event_tasks', 'event_attendees')) AS tablas,
    (SELECT COUNT(*) FROM `permissions` WHERE `name` LIKE 'events.%') AS permisos,
    (SELECT COUNT(*) FROM `links` WHERE `route` LIKE 'admin.events.%') AS opciones_menu,
    (SELECT COUNT(*) FROM `migrations` WHERE `migration` LIKE '2026_12_29_%') AS migraciones;
