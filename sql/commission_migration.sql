-- sql/commission_migration.sql
ALTER TABLE events
  ADD COLUMN IF NOT EXISTS commission_rate DECIMAL(5,2) NOT NULL DEFAULT 10.00 AFTER price;

CREATE TABLE IF NOT EXISTS event_payments (
  id                INT           NOT NULL AUTO_INCREMENT,
  participation_id  INT           NOT NULL,
  event_id          INT           NOT NULL,
  user_id           INT           NOT NULL,
  ticket_price      DECIMAL(10,2) NOT NULL,
  commission_rate   DECIMAL(5,2)  NOT NULL,
  commission_amount DECIMAL(10,2) NOT NULL,
  organizer_net     DECIMAL(10,2) NOT NULL,
  payment_status    ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  paid_at           DATETIME NULL DEFAULT NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payment_participation (participation_id),
  KEY idx_payments_paid_status (paid_at, payment_status),
  KEY idx_payments_event (event_id),
  KEY idx_payments_user (user_id),
  CONSTRAINT fk_payment_participation FOREIGN KEY (participation_id) REFERENCES event_participations(id) ON DELETE CASCADE,
  CONSTRAINT fk_payment_event         FOREIGN KEY (event_id)         REFERENCES events(id)               ON DELETE CASCADE,
  CONSTRAINT fk_payment_user          FOREIGN KEY (user_id)          REFERENCES users(id)                ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
