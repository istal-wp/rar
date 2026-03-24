-- ═══════════════════════════════════════════════════════════════════════════
-- BRIGHTPATH LOOGISTICS ERP — PATCH MIGRATION v2.0
-- Run this AFTER the base loogistics.sql import.
-- Fixes: purchase_requests schema, audit_logs, views, indexes,
--        cron_jobs table, system_notifications table.
-- ═══════════════════════════════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS = 0;

-- ──────────────────────────────────────────────────────────────────────────
-- 1. FIX: purchase_requests — 7 missing columns used by procurement.php
-- ──────────────────────────────────────────────────────────────────────────
ALTER TABLE `purchase_requests`
  ADD COLUMN IF NOT EXISTS `pr_number`
    VARCHAR(50) NOT NULL DEFAULT '' COMMENT 'Human-readable PR-YYYY-NNNNN code'
    AFTER `id`,
  ADD COLUMN IF NOT EXISTS `title`
    VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Short descriptive title'
    AFTER `pr_number`,
  ADD COLUMN IF NOT EXISTS `description`
    TEXT DEFAULT NULL
    AFTER `title`,
  ADD COLUMN IF NOT EXISTS `priority`
    ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium'
    AFTER `description`,
  ADD COLUMN IF NOT EXISTS `required_date`
    DATE DEFAULT NULL COMMENT 'Date the items are needed by'
    AFTER `priority`,
  ADD COLUMN IF NOT EXISTS `estimated_budget`
    DECIMAL(15,2) NOT NULL DEFAULT 0.00
    AFTER `required_date`,
  ADD COLUMN IF NOT EXISTS `requested_by`
    VARCHAR(255) DEFAULT NULL COMMENT 'Name of requesting staff member'
    AFTER `estimated_budget`,
  ADD COLUMN IF NOT EXISTS `notes`
    TEXT DEFAULT NULL
    AFTER `requested_by`,
  ADD COLUMN IF NOT EXISTS `approved_by`
    VARCHAR(255) DEFAULT NULL
    AFTER `notes`,
  ADD COLUMN IF NOT EXISTS `approved_at`
    TIMESTAMP NULL DEFAULT NULL
    AFTER `approved_by`,
  ADD COLUMN IF NOT EXISTS `rejection_reason`
    TEXT DEFAULT NULL
    AFTER `approved_at`;

-- Backfill pr_number from legacy request_number where blank
UPDATE `purchase_requests`
  SET `pr_number` = COALESCE(NULLIF(`request_number`, ''), CONCAT('PR-LEGACY-', `id`))
  WHERE `pr_number` = '' OR `pr_number` IS NULL;

-- Backfill requested_by from requester_id join
UPDATE `purchase_requests` pr
  JOIN `users` u ON u.id = pr.requester_id
  SET pr.requested_by = CONCAT(u.first_name, ' ', u.last_name)
  WHERE pr.requested_by IS NULL OR pr.requested_by = '';

-- ──────────────────────────────────────────────────────────────────────────
-- 2. FIX: purchase_request_items — column naming mismatch
-- ──────────────────────────────────────────────────────────────────────────
ALTER TABLE `purchase_request_items`
  ADD COLUMN IF NOT EXISTS `item_name`
    VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Short item name (matches procurement form)'
    AFTER `pr_id`,
  ADD COLUMN IF NOT EXISTS `unit`
    VARCHAR(20) NOT NULL DEFAULT 'pcs' COMMENT 'Alias for unit_of_measure'
    AFTER `quantity`;

-- Backfill item_name from item_description
UPDATE `purchase_request_items`
  SET `item_name` = COALESCE(NULLIF(`item_description`, ''), 'Item')
  WHERE `item_name` = '' OR `item_name` IS NULL;

-- Backfill unit from unit_of_measure
UPDATE `purchase_request_items`
  SET `unit` = COALESCE(NULLIF(`unit_of_measure`, ''), 'pcs')
  WHERE `unit` = '' OR `unit` IS NULL;

-- ──────────────────────────────────────────────────────────────────────────
-- 3. FIX: audit_logs — add details text column + relax action enum
-- ──────────────────────────────────────────────────────────────────────────
ALTER TABLE `audit_logs`
  ADD COLUMN IF NOT EXISTS `details`
    TEXT DEFAULT NULL COMMENT 'Free-text details logged by activity_log.php'
    AFTER `new_values`,
  MODIFY COLUMN `action`
    VARCHAR(100) NOT NULL COMMENT 'Action label, e.g. create_project, update_po_status';

-- ──────────────────────────────────────────────────────────────────────────
-- 4. FIX: Convert improperly defined "view" tables to real MySQL VIEWs
-- ──────────────────────────────────────────────────────────────────────────
DROP TABLE IF EXISTS `asset_summary_view`;
CREATE OR REPLACE VIEW `asset_summary_view` AS
  SELECT
    a.id,
    a.asset_code,
    a.asset_name,
    a.category,
    a.brand,
    a.model,
    a.status,
    a.condition_rating,
    a.purchase_cost,
    a.current_value,
    a.purchase_cost - a.current_value  AS total_depreciation,
    a.next_maintenance,
    a.assigned_to,
    a.location,
    s.supplier_name,
    (SELECT COUNT(*) FROM maintenance_schedule ms WHERE ms.asset_id = a.id)  AS maintenance_count,
    (SELECT COUNT(*) FROM check_in_out_history ci WHERE ci.asset_id = a.id) AS checkinout_count
  FROM `assets` a
  LEFT JOIN `suppliers` s ON s.id = a.supplier_id;

DROP TABLE IF EXISTS `checkinout_summary_view`;
CREATE OR REPLACE VIEW `checkinout_summary_view` AS
  SELECT
    c.id,
    c.asset_id,
    a.asset_name,
    a.asset_code,
    a.category,
    c.action,
    c.action_date,
    c.performed_by,
    c.notes,
    c.created_at
  FROM `check_in_out_history` c
  JOIN `assets` a ON a.id = c.asset_id;

DROP TABLE IF EXISTS `maintenance_dashboard_view`;
CREATE OR REPLACE VIEW `maintenance_dashboard_view` AS
  SELECT
    m.id,
    m.asset_id,
    a.asset_name,
    a.asset_code,
    a.location,
    m.maintenance_type,
    m.scheduled_date,
    m.status,
    m.estimated_cost,
    m.assigned_to,
    CASE
      WHEN m.scheduled_date < CURDATE() AND m.status = 'scheduled' THEN 'overdue'
      WHEN m.scheduled_date = CURDATE() THEN 'due_today'
      WHEN m.scheduled_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'due_soon'
      ELSE m.status
    END AS computed_status
  FROM `maintenance_schedule` m
  JOIN `assets` a ON a.id = m.asset_id;

-- ──────────────────────────────────────────────────────────────────────────
-- 5. ADD: Missing performance indexes
-- ──────────────────────────────────────────────────────────────────────────
-- assets
ALTER TABLE `assets`
  ADD INDEX IF NOT EXISTS `idx_assets_status`           (`status`),
  ADD INDEX IF NOT EXISTS `idx_assets_next_maintenance` (`next_maintenance`, `status`),
  ADD INDEX IF NOT EXISTS `idx_assets_category`         (`category`);

-- inventory_items
ALTER TABLE `inventory_items`
  ADD INDEX IF NOT EXISTS `idx_inventory_low_stock`  (`quantity`, `reorder_level`, `status`),
  ADD INDEX IF NOT EXISTS `idx_inventory_category`   (`category`),
  ADD INDEX IF NOT EXISTS `idx_inventory_status`     (`status`);

-- purchase_requests
ALTER TABLE `purchase_requests`
  ADD INDEX IF NOT EXISTS `idx_pr_status`            (`status`),
  ADD INDEX IF NOT EXISTS `idx_pr_requested_by`      (`requested_by`),
  ADD INDEX IF NOT EXISTS `idx_pr_priority`          (`priority`, `status`);

-- purchase_orders
ALTER TABLE `purchase_orders`
  ADD INDEX IF NOT EXISTS `idx_po_status`            (`status`),
  ADD INDEX IF NOT EXISTS `idx_po_supplier`          (`supplier_id`, `status`);

-- audit_logs
ALTER TABLE `audit_logs`
  ADD INDEX IF NOT EXISTS `idx_audit_performed_at`   (`performed_by`, `created_at`),
  ADD INDEX IF NOT EXISTS `idx_audit_table_record`   (`table_name`, `record_id`);

-- maintenance_schedule
ALTER TABLE `maintenance_schedule`
  ADD INDEX IF NOT EXISTS `idx_maint_date_status`    (`scheduled_date`, `status`),
  ADD INDEX IF NOT EXISTS `idx_maint_asset`          (`asset_id`, `status`);

-- documents
ALTER TABLE `documents`
  ADD INDEX IF NOT EXISTS `idx_docs_expiry`          (`expiry_date`, `status`),
  ADD INDEX IF NOT EXISTS `idx_docs_type_status`     (`document_type_id`, `status`);

-- users
ALTER TABLE `users`
  ADD INDEX IF NOT EXISTS `idx_users_role_status`    (`role`, `status`),
  ADD INDEX IF NOT EXISTS `idx_users_email`          (`email`);

-- ──────────────────────────────────────────────────────────────────────────
-- 6. ADD: cron_jobs tracking table
-- ──────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `cron_jobs` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `job_name`    VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `last_run`    TIMESTAMP NULL DEFAULT NULL,
  `next_run`    TIMESTAMP NULL DEFAULT NULL,
  `status`      ENUM('idle','running','failed','success') DEFAULT 'idle',
  `last_result` TEXT DEFAULT NULL,
  `run_count`   INT UNSIGNED DEFAULT 0,
  `error_count` INT UNSIGNED DEFAULT 0,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `cron_jobs` (`job_name`, `description`) VALUES
  ('update_overdue_maintenance',    'Mark past-due maintenance_schedule rows as overdue'),
  ('send_document_notifications',   'Process pending document_notifications and send in-app alerts'),
  ('calculate_asset_depreciation',  'Run straight-line/declining-balance depreciation for all active assets'),
  ('generate_low_stock_alerts',     'Detect inventory below reorder_level and create system_notifications');

-- ──────────────────────────────────────────────────────────────────────────
-- 7. ADD: system_notifications — in-app alert feed for all users
-- ──────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `system_notifications` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT DEFAULT NULL        COMMENT 'NULL = broadcast to role_target',
  `role_target` VARCHAR(50) DEFAULT NULL COMMENT 'admin | staff | * = everyone',
  `type`        ENUM('info','warning','error','success') NOT NULL DEFAULT 'info',
  `title`       VARCHAR(255) NOT NULL,
  `message`     TEXT NOT NULL,
  `link`        VARCHAR(500) DEFAULT NULL COMMENT 'Optional page deep-link',
  `source`      VARCHAR(100) DEFAULT NULL COMMENT 'Which cron/module generated this',
  `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user`   (`user_id`, `is_read`),
  INDEX `idx_notif_role`   (`role_target`, `is_read`),
  INDEX `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────────────────
-- 8. ADD: password_resets table for forgot-password flow
-- ──────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `user_id`    INT NOT NULL,
  `token`      VARCHAR(64) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `used`       TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_pr_token`   (`token`),
  INDEX `idx_pr_user`    (`user_id`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────────────────
-- 9. FIX: Hash all existing plaintext passwords with bcrypt
--    (MariaDB 10.4 doesn't have a native bcrypt SQL function;
--     this marker is processed by scripts/hash_passwords.php)
-- ──────────────────────────────────────────────────────────────────────────
-- NOTE: Run  php scripts/hash_passwords.php  after applying this migration.

SET FOREIGN_KEY_CHECKS = 1;

-- ═══════════════════════════════════════════════════════════════════════════
-- END OF PATCH MIGRATION v2.0
-- ═══════════════════════════════════════════════════════════════════════════
