-- Recovery & Readiness System
-- Run: mysql -u root -p < database/migrate_recovery.sql

USE aurafit_gym;

CREATE TABLE IF NOT EXISTS recovery_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  log_date DATE NOT NULL,

  -- Self-reported inputs
  sleep_hours DECIMAL(3, 1) NOT NULL DEFAULT 0,
  sleep_quality TINYINT UNSIGNED NOT NULL DEFAULT 3,
  energy_level TINYINT UNSIGNED NOT NULL DEFAULT 3,
  stress_level TINYINT UNSIGNED NOT NULL DEFAULT 3,
  soreness_level TINYINT UNSIGNED NOT NULL DEFAULT 3,
  previous_intensity TINYINT UNSIGNED NOT NULL DEFAULT 3,

  -- Smartwatch / wearable data (optional)
  resting_heart_rate TINYINT UNSIGNED DEFAULT NULL,
  hrv DECIMAL(5, 1) DEFAULT NULL,
  steps INT UNSIGNED DEFAULT NULL,
  calories_burned INT UNSIGNED DEFAULT NULL,
  smartwatch_source VARCHAR(40) DEFAULT NULL,

  -- Calculated outputs
  recovery_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  readiness_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('green', 'yellow', 'red') NOT NULL DEFAULT 'yellow',

  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY uk_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_date (user_id, log_date DESC)
) ENGINE=InnoDB;

-- Smartwatch connections (stores OAuth tokens / connection state)
CREATE TABLE IF NOT EXISTS smartwatch_connections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  provider ENUM('apple_health', 'fitbit', 'garmin', 'google_fit', 'samsung_health') NOT NULL,
  access_token TEXT DEFAULT NULL,
  refresh_token TEXT DEFAULT NULL,
  token_expires_at TIMESTAMP NULL DEFAULT NULL,
  connected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_sync_at TIMESTAMP NULL DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,

  UNIQUE KEY uk_user_provider (user_id, provider),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
