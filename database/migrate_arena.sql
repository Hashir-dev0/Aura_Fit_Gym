-- AuraFit Arena: global challenges, timed tasks, friend invites
USE aurafit_gym;

CREATE TABLE IF NOT EXISTS community_challenges (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT DEFAULT NULL,
  exercise_type VARCHAR(50) NOT NULL DEFAULT 'pushups',
  target_reps INT UNSIGNED NOT NULL,
  duration_seconds INT UNSIGNED NOT NULL,
  ai_generated TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  expires_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_status (status),
  INDEX idx_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS challenge_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  challenge_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('active', 'completed', 'expired') NOT NULL DEFAULT 'active',
  reps_completed INT UNSIGNED NOT NULL DEFAULT 0,
  started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at TIMESTAMP NULL DEFAULT NULL,
  elapsed_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (challenge_id) REFERENCES community_challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_status (user_id, status),
  INDEX idx_challenge (challenge_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS friend_invites (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inviter_id INT UNSIGNED NOT NULL,
  friend_email VARCHAR(180) NOT NULL,
  invite_code VARCHAR(32) NOT NULL,
  status ENUM('pending', 'accepted') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (inviter_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_inviter (inviter_id),
  INDEX idx_code (invite_code)
) ENGINE=InnoDB;
