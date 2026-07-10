-- AuraFit Gym Database
-- Run: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS aurafit_gym
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE aurafit_gym;

-- Users (members)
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

-- Class schedule (filterable by category)
CREATE TABLE IF NOT EXISTS schedule_classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_name ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  time_slot VARCHAR(20) NOT NULL,
  class_name VARCHAR(100) NOT NULL,
  category ENUM('all','flexibility','cardio','hiit','bodybuilding','crossfit') NOT NULL DEFAULT 'all',
  INDEX idx_category (category),
  INDEX idx_day (day_name)
) ENGINE=InnoDB;

-- Member fitness profile & AI-generated plans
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

-- Daily workout & meal completion tracking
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

-- Gamification leaderboard
CREATE TABLE IF NOT EXISTS aurafit_leaderboard (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  last_perfect_date DATE DEFAULT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_points (total_points DESC)
) ENGINE=InnoDB;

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

-- Contact messages
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Seed schedule data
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
