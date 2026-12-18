-- Run this FIRST on an empty database (MariaDB / MySQL). Skip it if you already ran the same tables.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  phone         VARCHAR(30)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE plans (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(120) NOT NULL,
  description    TEXT,
  price_sen      INT UNSIGNED NOT NULL,
  sessions       INT UNSIGNED NOT NULL,
  valid_days     INT UNSIGNED NULL,
  max_share      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  sort_order     INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no     VARCHAR(20) NOT NULL UNIQUE,
  user_id      INT UNSIGNED NOT NULL,
  plan_id      INT UNSIGNED NOT NULL,
  amount_sen   INT UNSIGNED NOT NULL,
  status       ENUM('pending','awaiting_verification','paid','rejected','cancelled','expired')
               NOT NULL DEFAULT 'pending',
  pay_method   ENUM('billplz','manual') NULL,
  expires_at   DATETIME NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (plan_id) REFERENCES plans(id),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       INT UNSIGNED NOT NULL,
  method         ENUM('billplz','manual') NOT NULL,
  billplz_id     VARCHAR(40) NULL UNIQUE,
  amount_sen     INT UNSIGNED NOT NULL,
  receipt_path   VARCHAR(255) NULL,
  status         ENUM('initiated','submitted','confirmed','rejected') NOT NULL DEFAULT 'initiated',
  reject_reason  VARCHAR(255) NULL,
  confirmed_by   INT UNSIGNED NULL,
  confirmed_at   DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (confirmed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE memberships (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id            INT UNSIGNED NOT NULL,
  order_id           INT UNSIGNED NOT NULL UNIQUE,
  plan_id            INT UNSIGNED NOT NULL,
  sessions_total     INT UNSIGNED NOT NULL,
  sessions_used      INT UNSIGNED NOT NULL DEFAULT 0,
  starts_at          DATETIME NOT NULL,
  expires_at         DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id   INT UNSIGNED NULL,
  action     VARCHAR(60) NOT NULL,
  order_id   INT UNSIGNED NULL,
  note       VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
