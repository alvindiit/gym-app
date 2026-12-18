-- Run AFTER your first schema. Adds account status, email verification and the code table.
ALTER TABLE users
  ADD COLUMN status ENUM('unverified','active','blocked') NOT NULL DEFAULT 'unverified' AFTER role,
  ADD COLUMN email_verified_at DATETIME NULL AFTER status,
  ADD COLUMN verified_by INT UNSIGNED NULL AFTER email_verified_at;

CREATE TABLE email_codes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  code_hash  CHAR(64) NOT NULL,
  purpose    ENUM('verify_email','reset_password') NOT NULL DEFAULT 'verify_email',
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_purpose (user_id, purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
