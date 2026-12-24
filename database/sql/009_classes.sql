-- Run AFTER 008. Classes customers can book with the sessions they already own.
--
-- classes      = the kind of class, set up once (e.g. "HIIT", coach, usual capacity)
-- class_slots  = one row per date and time it runs (e.g. HIIT, 30 Dec 2026, 3pm to 4pm, 10 seats)
-- bookings     = who booked which slot, and for how many people
--
-- Rules the PHP code keeps (not the database):
--   1 seat = 1 session, taken from memberships.sessions_used when booking.
--   Seats booked in a slot (status 'booked') can never go over class_slots.capacity.
--   The customer can cancel the whole booking only 24 hours or more before starts_at; sessions are returned.

CREATE TABLE classes (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name             VARCHAR(120) NOT NULL,
  description      TEXT NULL,
  coach            VARCHAR(120) NULL,
  default_capacity SMALLINT UNSIGNED NOT NULL DEFAULT 10,   -- copied into each new slot, can be changed per slot
  is_active        TINYINT(1) NOT NULL DEFAULT 1,           -- 0 = hidden, no new slots
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE class_slots (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id   INT UNSIGNED NOT NULL,
  starts_at  DATETIME NOT NULL,                             -- Malaysia time, like the rest of the app
  ends_at    DATETIME NOT NULL,
  capacity   SMALLINT UNSIGNED NOT NULL,                    -- most people allowed (e.g. 10)
  status     ENUM('open','cancelled') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (class_id) REFERENCES classes(id),
  UNIQUE KEY uq_class_start (class_id, starts_at),         -- the same class cannot start twice at the same time
  INDEX idx_starts (starts_at),                             -- the calendar looks slots up by date
  CHECK (ends_at > starts_at),
  CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slot_id       INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,                      -- the account that booked
  membership_id INT UNSIGNED NOT NULL,                      -- where the sessions came from, so they go back there
  seats         TINYINT UNSIGNED NOT NULL DEFAULT 1,        -- owner + friends; also the sessions used
  friend_names  VARCHAR(255) NULL,                          -- optional, for the admin
  status        ENUM('booked','cancelled','slot_cancelled') NOT NULL DEFAULT 'booked',
                -- booked         = active, seats taken, sessions used
                -- cancelled      = customer cancelled (24h or more before), sessions returned
                -- slot_cancelled = admin cancelled the whole slot, sessions returned
  cancelled_at  DATETIME NULL,
  cancelled_by  INT UNSIGNED NULL,                          -- the customer or the admin
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id)       REFERENCES class_slots(id),
  FOREIGN KEY (user_id)       REFERENCES users(id),
  FOREIGN KEY (membership_id) REFERENCES memberships(id),
  FOREIGN KEY (cancelled_by)  REFERENCES users(id),
  -- No UNIQUE (slot_id, user_id): after cancelling, the customer may book the same slot again as a new row.
  -- "Only one active booking per slot" is checked in PHP, under the same lock that protects the last seat.
  INDEX idx_slot_status (slot_id, status),                  -- seats left in a slot
  INDEX idx_user_status (user_id, status),                  -- "My bookings"
  CHECK (seats > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
