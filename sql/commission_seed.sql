-- sql/commission_seed.sql

-- DEMO DATA: Ensure enough paid events, demo clients, and participations exist across governorates
INSERT IGNORE INTO users (username, email, password, role, can_write) VALUES
('demo_farmer_1', 'demo.farmer1@agrieco.tn', '$2y$10$rMHw0qTnNENfYdDIskcTYegID6WeKsmg.BoiFrvc/t53f7Wc7AOKO', 'agriculteur', 1),
('demo_client_1', 'demo.client1@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_2', 'demo.client2@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_3', 'demo.client3@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_4', 'demo.client4@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_5', 'demo.client5@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_6', 'demo.client6@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('demo_client_7', 'demo.client7@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1);

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'workshops-training' LIMIT 1),
    'Solar Drip Irrigation Engineering Bootcamp',
    'Full-day practical engineering course on sizing solar pumps, automated drip manifolds, and soil tensiometers for Tunisian orchards.',
    'Tunis',
    'Technopole Borj Cedria, Pavillon AgriTech',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:00:00'), INTERVAL 2 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 17:00:00'), INTERVAL 2 DAY),
    0, 180.00, 40, '+216 71 410 200', 'approved', 1, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Solar Drip Irrigation Engineering Bootcamp');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'fairs-exhibitions' LIMIT 1),
    'Cap Bon Organic Olive Oil Pavilion',
    'Producer tasting and trade exhibition featuring cold-pressed organic olive oil mills, laboratory quality scoring, and export buyers.',
    'Nabeul',
    'Parc des Expositions de Nabeul',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 10:00:00'), INTERVAL 5 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 18:00:00'), INTERVAL 5 DAY),
    0, 150.00, 80, '+216 72 285 400', 'approved', 1, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Cap Bon Organic Olive Oil Pavilion');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'farm-open-days' LIMIT 1),
    'Regenerative Agroforestry & Compost Masterclass',
    'Guided tour of syntropic olive and almond groves with hands-on thermal composting demonstrations and farm-to-table lunch.',
    'Sousse',
    'Domaine Zitoun El Khir, Route de Kondar Km 8',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:30:00'), INTERVAL 7 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 16:30:00'), INTERVAL 7 DAY),
    0, 120.00, 35, '+216 73 220 310', 'approved', 0, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Regenerative Agroforestry & Compost Masterclass');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'equipment-materials' LIMIT 1),
    'Precision Soil Sensor & Drone Field Demo',
    'Live field testing of low-cost moisture probes, multispectral crop scouting drones, and biological pest control sprayers.',
    'Béja',
    'Station Expérimentale Agricole de Béja',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:00:00'), INTERVAL 10 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 15:00:00'), INTERVAL 10 DAY),
    0, 220.00, 30, '+216 78 450 910', 'approved', 1, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Precision Soil Sensor & Drone Field Demo');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'seed-plant-exchange' LIMIT 1),
    'Heirloom Wheat & Legume Seed Certification Clinic',
    'Technical workshop on cleaning, germinating, and storing drought-tolerant Durum wheat and fava bean landraces.',
    'Bizerte',
    'Pôle Agricole de Mateur',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 10:00:00'), INTERVAL 12 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 16:00:00'), INTERVAL 12 DAY),
    0, 95.00, 45, '+216 72 465 120', 'approved', 0, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Heirloom Wheat & Legume Seed Certification Clinic');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'markets-direct-sales' LIMIT 1),
    'Zaghouan Aromatic Herbs & Honey Producers Summit',
    'B2B and direct-to-consumer summit for wild rosemary distillers, organic beekeepers, and sustainable packaging suppliers.',
    'Zaghouan',
    'Espace Culturel & Agricole de Zaghouan',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:00:00'), INTERVAL 15 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 17:00:00'), INTERVAL 15 DAY),
    0, 140.00, 50, '+216 72 675 300', 'approved', 0, 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Zaghouan Aromatic Herbs & Honey Producers Summit');

-- Pending event for moderation queue realism
INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured
)
SELECT
    COALESCE((SELECT id FROM users WHERE role = 'agriculteur' ORDER BY id ASC LIMIT 1), 1),
    (SELECT id FROM event_categories WHERE slug = 'community-meetings' LIMIT 1),
    'Winter Water-Sharing Cooperative Assembly',
    'Regional farmer meeting to coordinate shared rainwater harvesting reservoirs and seasonal irrigation scheduling.',
    'Tunis',
    'Maison de l Agriculture, Tunis',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 11:00:00'), INTERVAL 3 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 14:00:00'), INTERVAL 3 DAY),
    1, NULL, 60, '+216 71 300 450', 'pending', 0
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Winter Water-Sharing Cooperative Assembly');

-- DEMO DATA: Cross-join client users with paid events to populate participations
INSERT IGNORE INTO event_participations (event_id, user_id, status, registered_at)
SELECT e.id, u.id, 'registered', NOW()
FROM events e
JOIN users u ON u.role = 'client'
WHERE e.is_free = 0 AND e.price > 0;

-- 1) Varied commission rates on paid events (8 % / 10 % / 12 %)
UPDATE events
   SET commission_rate = CASE MOD(id, 3) WHEN 0 THEN 8.00 WHEN 1 THEN 10.00 ELSE 12.00 END
 WHERE is_free = 0;

-- 2) One payment per participation on a paid event
INSERT INTO event_payments
  (participation_id, event_id, user_id, ticket_price, commission_rate,
   commission_amount, organizer_net, payment_status, paid_at, created_at)
SELECT
  ep.id, e.id, ep.user_id, e.price, e.commission_rate,
  ROUND(e.price * e.commission_rate / 100, 2),
  ROUND(e.price - ROUND(e.price * e.commission_rate / 100, 2), 2),
  CASE MOD(ep.id, 10) WHEN 0 THEN 'refunded' WHEN 1 THEN 'pending' WHEN 2 THEN 'pending' ELSE 'paid' END,
  CASE WHEN MOD(ep.id, 10) IN (1, 2) THEN NULL
       ELSE LEAST(NOW(),
              TIMESTAMP(CURDATE() - INTERVAL (DAYOFMONTH(CURDATE()) - 1) DAY
                                  - INTERVAL MOD(ep.id, 8) MONTH
                                  + INTERVAL MOD(ep.id * 7, 27) DAY)
              + INTERVAL (9 + MOD(ep.id, 10)) HOUR)
  END,
  LEAST(NOW(),
    TIMESTAMP(CURDATE() - INTERVAL (DAYOFMONTH(CURDATE()) - 1) DAY
                        - INTERVAL MOD(ep.id, 8) MONTH
                        + INTERVAL MOD(ep.id * 7, 27) DAY)
    + INTERVAL (9 + MOD(ep.id, 10)) HOUR)
FROM event_participations ep
JOIN events e ON e.id = ep.event_id
WHERE e.is_free = 0 AND e.price > 0
  AND NOT EXISTS (SELECT 1 FROM event_payments x WHERE x.participation_id = ep.id);
