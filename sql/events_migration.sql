-- Idempotent Events module migration for AgriEco

CREATE TABLE IF NOT EXISTS event_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    icon VARCHAR(16) NOT NULL DEFAULT '🌱',
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    governorate VARCHAR(80) NOT NULL,
    address VARCHAR(255) NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    is_free TINYINT(1) NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NULL DEFAULT NULL,
    capacity INT NULL DEFAULT NULL,
    contact_phone VARCHAR(30) NULL DEFAULT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    reviewed_by INT NULL DEFAULT NULL,
    reviewed_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_events_status_start (status, start_datetime),
    INDEX idx_events_category (category_id),
    CONSTRAINT fk_events_organizer FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_events_category FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_participations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('registered', 'cancelled') NOT NULL DEFAULT 'registered',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_event_user (event_id, user_id),
    CONSTRAINT fk_part_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_part_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO event_categories (name, slug, icon, description, is_active) VALUES
('Fairs & Exhibitions', 'fairs-exhibitions', '🌾', 'Seasonal vegetable and fruit shows, harvest fairs and agricultural exhibitions.', 1),
('Community Meetings', 'community-meetings', '🤝', 'Local farmer assemblies, cooperative discussions and community planning sessions.', 1),
('Seed & Plant Exchange', 'seed-plant-exchange', '🌱', 'Heirloom seed swaps, sapling sharing and biodiversity preservation meetups.', 1),
('Equipment & Materials', 'equipment-materials', '🚜', 'Tool sharing, agricultural machinery demos and sustainable equipment exchanges.', 1),
('Workshops & Training', 'workshops-training', '💧', 'Practical training on drip irrigation, composting, organic farming and soil health.', 1),
('Farm Open Days & Visits', 'farm-open-days', '🏡', 'Guided farm tours, field demonstrations and family discovery days.', 1),
('Markets & Direct Sales', 'markets-direct-sales', '🧺', 'Producer-to-consumer farmers markets and seasonal direct-sale gatherings.', 1),
('Donations & Solidarity', 'donations-solidarity', '💚', 'Harvest solidarity drives, surplus sharing and community support initiatives.', 1);
