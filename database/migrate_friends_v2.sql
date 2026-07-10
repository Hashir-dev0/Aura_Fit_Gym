-- AuraFit Friends v2: link accepted invites to registered users + challenge invites
USE aurafit_gym;

-- Link accepted invite to the user who registered with the invite code
ALTER TABLE friend_invites
  ADD COLUMN IF NOT EXISTS accepted_by_user_id INT UNSIGNED DEFAULT NULL,
  ADD CONSTRAINT fk_fi_accepted FOREIGN KEY (accepted_by_user_id) REFERENCES users(id) ON DELETE SET NULL;

-- Friend-to-friend challenge invites (one user challenges another to a community challenge)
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
