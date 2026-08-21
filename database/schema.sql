-- AuraFit Gym Master Database Schema
-- Merged schema containing core users, profile, progress, recovery logs, 
-- smartwatch oauth connections, community challenges, friendship invites, 
-- and WebRTC multiplayer session signaling tables.
-- Run: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS aurafit_gym
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE aurafit_gym;

-- 1. Users (members)
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  membership_plan ENUM('none', 'basic', 'regular', 'premium') NOT NULL DEFAULT 'none',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email)
) ENGINE=InnoDB;

-- 2. Class schedule (filterable by category)
CREATE TABLE IF NOT EXISTS schedule_classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_name ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  time_slot VARCHAR(20) NOT NULL,
  class_name VARCHAR(100) NOT NULL,
  category ENUM('all','flexibility','cardio','hiit','bodybuilding','crossfit') NOT NULL DEFAULT 'all',
  INDEX idx_category (category),
  INDEX idx_day (day_name)
) ENGINE=InnoDB;

-- 3. Member fitness profile & AI-generated plans
CREATE TABLE IF NOT EXISTS user_profiles (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  gender ENUM('male', 'female') DEFAULT NULL,
  height_cm DECIMAL(5, 2) DEFAULT NULL,
  weight_kg DECIMAL(5, 2) DEFAULT NULL,
  bmi DECIMAL(4, 2) DEFAULT NULL,
  bmi_category VARCHAR(30) DEFAULT NULL,
  fitness_goal VARCHAR(80) DEFAULT NULL,
  body_type_goal VARCHAR(80) DEFAULT NULL,
  workout_environment ENUM('home', 'gym') DEFAULT NULL,
  experience_level ENUM('beginner', 'intermediate', 'pro') DEFAULT NULL,
  ai_recommendation TEXT DEFAULT NULL,
  onboarding_completed TINYINT(1) NOT NULL DEFAULT 0,
  workout_plan JSON DEFAULT NULL,
  meal_plan JSON DEFAULT NULL,
  plan_generated_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Daily workout & meal completion tracking
CREATE TABLE IF NOT EXISTS daily_progress (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  progress_date DATE NOT NULL,
  completed_exercises JSON NOT NULL DEFAULT '[]',
  completed_meals JSON NOT NULL DEFAULT '[]',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_user_date (user_id, progress_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Gamification leaderboard
CREATE TABLE IF NOT EXISTS aurafit_leaderboard (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  last_perfect_date DATE DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_points (total_points DESC)
) ENGINE=InnoDB;

-- 6. Daily points award log
CREATE TABLE IF NOT EXISTS daily_points_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  progress_date DATE NOT NULL,
  completion_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  streak_bonus_awarded TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_user_date (user_id, progress_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Contact messages
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Recovery & readiness daily check-in logs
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

-- 9. Smartwatch connections (stores OAuth tokens / connection state)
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

-- 10. Wearable sync logs for audit trail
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

-- 11. Community challenges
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

-- 12. Challenge attempts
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

-- 13. Friend invite tokens
CREATE TABLE IF NOT EXISTS friend_invites (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  inviter_id INT UNSIGNED NOT NULL,
  friend_email VARCHAR(180) NOT NULL,
  invite_code VARCHAR(32) NOT NULL,
  status ENUM('pending', 'accepted') NOT NULL DEFAULT 'pending',
  accepted_by_user_id INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (inviter_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (accepted_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_inviter (inviter_id),
  INDEX idx_code (invite_code)
) ENGINE=InnoDB;

-- 14. Friend challenge invites (one user challenges another)
CREATE TABLE IF NOT EXISTS friend_challenge_invites (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  from_user_id INT UNSIGNED NOT NULL,
  to_user_id INT UNSIGNED NOT NULL,
  challenge_id INT UNSIGNED NOT NULL,
  status ENUM('pending', 'accepted', 'declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (challenge_id) REFERENCES community_challenges(id) ON DELETE CASCADE,
  INDEX idx_to_user (to_user_id, status),
  INDEX idx_from_user (from_user_id)
) ENGINE=InnoDB;

-- 15. WebRTC sessions for 1v1 multi-player live battles
CREATE TABLE IF NOT EXISTS webrtc_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_code VARCHAR(10) NOT NULL UNIQUE,
  host_user_id INT UNSIGNED NOT NULL,
  guest_user_id INT UNSIGNED DEFAULT NULL,
  offer TEXT,
  answer TEXT,
  host_candidates TEXT,
  guest_candidates TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (host_user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (guest_user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_room (room_code)
) ENGINE=InnoDB;

-- 16. Seed class schedule data
INSERT INTO schedule_classes (day_name, time_slot, class_name, category) VALUES
('Monday', '6:00 AM', 'Morning Yoga', 'flexibility'),
('Monday', '8:00 AM', 'Strength Basics', 'bodybuilding'),
('Monday', '10:00 AM', 'Spin Class', 'cardio'),
('Monday', '4:00 PM', 'HIIT Burn', 'hiit'),
('Monday', '6:00 PM', 'CrossFit WOD', 'crossfit'),
('Monday', '8:00 PM', 'Evening Cardio', 'cardio'),
('Tuesday', '6:00 AM', 'Stretch & Flow', 'flexibility'),
('Tuesday', '8:00 AM', 'Power Lifting', 'bodybuilding'),
('Tuesday', '10:00 AM', 'Boxing Cardio', 'cardio'),
('Tuesday', '6:00 PM', 'Tabata HIIT', 'hiit'),
('Tuesday', '8:00 PM', 'Functional Fit', 'crossfit'),
('Wednesday', '6:00 AM', 'Pilates Core', 'flexibility'),
('Wednesday', '8:00 AM', 'Chest & Back', 'bodybuilding'),
('Wednesday', '10:00 AM', 'Rowing Intervals', 'cardio'),
('Wednesday', '4:00 PM', 'MetCon HIIT', 'hiit'),
('Wednesday', '6:00 PM', 'Olympic Lifting', 'crossfit'),
('Thursday', '6:00 AM', 'Mobility Hour', 'flexibility'),
('Thursday', '8:00 AM', 'Leg Day', 'bodybuilding'),
('Thursday', '10:00 AM', 'Dance Cardio', 'cardio'),
('Thursday', '6:00 PM', 'Sprint HIIT', 'hiit'),
('Thursday', '8:00 PM', 'Team WOD', 'crossfit'),
('Friday', '6:00 AM', 'Sunrise Stretch', 'flexibility'),
('Friday', '8:00 AM', 'Push & Pull', 'bodybuilding'),
('Friday', '10:00 AM', 'Stair Climber', 'cardio'),
('Friday', '4:00 PM', 'Friday Burn', 'hiit'),
('Friday', '6:00 PM', 'Open Gym', 'crossfit'),
('Saturday', '8:00 AM', 'Weekend Yoga', 'flexibility'),
('Saturday', '10:00 AM', 'Full Body HIIT', 'hiit'),
('Saturday', '12:00 PM', 'Saturday Sweat', 'cardio'),
('Saturday', '4:00 PM', 'Beast Mode BB', 'bodybuilding'),
('Saturday', '6:00 PM', 'Community WOD', 'crossfit');
