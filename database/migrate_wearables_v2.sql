-- Wearable Integration v2 — Enhanced schema
-- Run: mysql -u root -p < database/migrate_wearables_v2.sql

USE aurafit_gym;

-- Add new columns to smartwatch_connections for real OAuth + sync
ALTER TABLE smartwatch_connections
  ADD COLUMN IF NOT EXISTS encrypted_token TEXT DEFAULT NULL AFTER refresh_token,
  ADD COLUMN IF NOT EXISTS encryption_iv VARCHAR(64) DEFAULT NULL AFTER encrypted_token,
  ADD COLUMN IF NOT EXISTS scopes_granted TEXT DEFAULT NULL AFTER encryption_iv,
  ADD COLUMN IF NOT EXISTS sync_frequency_minutes INT UNSIGNED NOT NULL DEFAULT 15 AFTER scopes_granted,
  ADD COLUMN IF NOT EXISTS last_sync_data JSON DEFAULT NULL AFTER sync_frequency_minutes,
  ADD COLUMN IF NOT EXISTS data_quality ENUM('high','partial','none') NOT NULL DEFAULT 'none' AFTER last_sync_data,
  ADD COLUMN IF NOT EXISTS sync_error TEXT DEFAULT NULL AFTER data_quality,
  ADD COLUMN IF NOT EXISTS oauth_state VARCHAR(128) DEFAULT NULL AFTER sync_error;

-- If the table doesn't exist yet (fresh install), create full schema
CREATE TABLE IF NOT EXISTS smartwatch_connections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  provider ENUM('apple_health','fitbit','garmin','google_fit','samsung_health') NOT NULL,
  access_token TEXT DEFAULT NULL,
  refresh_token TEXT DEFAULT NULL,
  encrypted_token TEXT DEFAULT NULL,
  encryption_iv VARCHAR(64) DEFAULT NULL,
  scopes_granted TEXT DEFAULT NULL,
  token_expires_at TIMESTAMP NULL DEFAULT NULL,
  sync_frequency_minutes INT UNSIGNED NOT NULL DEFAULT 15,
  last_sync_data JSON DEFAULT NULL,
  data_quality ENUM('high','partial','none') NOT NULL DEFAULT 'none',
  sync_error TEXT DEFAULT NULL,
  oauth_state VARCHAR(128) DEFAULT NULL,
  connected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_sync_at TIMESTAMP NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uk_user_provider (user_id, provider),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Wearable sync log for audit trail
CREATE TABLE IF NOT EXISTS wearable_sync_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  provider VARCHAR(40) NOT NULL,
  sync_type ENUM('auto','manual','initial') NOT NULL DEFAULT 'auto',
  status ENUM('success','error','partial') NOT NULL DEFAULT 'success',
  metrics_synced JSON DEFAULT NULL,
  error_message TEXT DEFAULT NULL,
  duration_ms INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_provider (user_id, provider),
  INDEX idx_created (created_at DESC)
) ENGINE=InnoDB;
