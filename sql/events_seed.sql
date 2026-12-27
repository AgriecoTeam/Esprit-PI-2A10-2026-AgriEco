-- Optional seed data for AgriEco Events module
-- Test accounts:
--   farmer@agrieco.tn / Farmer@1234 (agriculteur)
--   client@agrieco.tn / Client@1234 (client)
--   restricted@agrieco.tn / Client@1234 (client, read-only can_write=0)

INSERT IGNORE INTO users (username, email, password, role, can_write) VALUES
('farmer_ali', 'farmer@agrieco.tn', '$2y$10$rMHw0qTnNENfYdDIskcTYegID6WeKsmg.BoiFrvc/t53f7Wc7AOKO', 'agriculteur', 1),
('client_sara', 'client@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 1),
('client_readonly', 'restricted@agrieco.tn', '$2y$10$WlSSj/m6AHRTjRboNi0nTeg8VzsMTW1XgxWmcWLbsp4jAUcfSlt52', 'client', 0);

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'fairs-exhibitions' LIMIT 1),
    'Cap Bon Citrus & Organic Harvest Fair',
    'Join local Cap Bon growers for a full-day celebration of seasonal citrus, cold-pressed olive oils, and certified organic produce directly from family farms.',
    'Nabeul',
    'Avenue Habib Bourguiba, Dar Chaabane El Fehri',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:00:00'), INTERVAL 2 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 17:00:00'), INTERVAL 2 DAY),
    1,
    NULL,
    120,
    '+216 72 280 110',
    'approved',
    1,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Cap Bon Citrus & Organic Harvest Fair');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'workshops-training' LIMIT 1),
    'Drip Irrigation & Water-Saving Workshop',
    'Hands-on field training covering solar-powered drip irrigation setup, soil moisture monitoring, and drought-resilient crop planning for smallholders.',
    'Béja',
    'Domaine El Khir, Route de Tabarka Km 6',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 10:00:00'), INTERVAL 4 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 15:30:00'), INTERVAL 4 DAY),
    0,
    25.00,
    25,
    '+216 78 450 320',
    'approved',
    1,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Drip Irrigation & Water-Saving Workshop');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'seed-plant-exchange' LIMIT 1),
    'Heirloom Tomato & Olive Sapling Swap',
    'Bring your saved local vegetable seeds and cuttings to exchange with fellow growers. Includes a short talk on seed germination and preservation.',
    'Zaghouan',
    'Maison des Jeunes Agricole, Centre Ville',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 09:30:00'), INTERVAL 6 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 13:30:00'), INTERVAL 6 DAY),
    1,
    NULL,
    40,
    NULL,
    'approved',
    0,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Heirloom Tomato & Olive Sapling Swap');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'farm-open-days' LIMIT 1),
    'Agroforestry Farm Open Day & Tasting',
    'Walk through our regenerative olive and almond groves, learn how cover crops restore soil fertility, and enjoy a farm-to-table tasting.',
    'Sousse',
    'Ferme Zitoun Vert, Route de Kondar Km 9',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 10:00:00'), INTERVAL 9 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 16:00:00'), INTERVAL 9 DAY),
    0,
    15.00,
    1,
    '+216 73 210 490',
    'approved',
    1,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Agroforestry Farm Open Day & Tasting');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'markets-direct-sales' LIMIT 1),
    'Tunis Weekend Direct-From-Farm Market',
    'Meet 20+ certified local farmers selling seasonal greens, artisanal honey, free-range eggs, and grains with zero middlemen.',
    'Tunis',
    'Parc du Belvédère, Entrée Principale',
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 08:30:00'), INTERVAL 1 DAY),
    DATE_ADD(DATE_FORMAT(NOW(), '%Y-%m-%d 14:00:00'), INTERVAL 1 DAY),
    1,
    NULL,
    NULL,
    '+216 71 840 220',
    'approved',
    0,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    NOW()
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Tunis Weekend Direct-From-Farm Market');

INSERT INTO events (
    organizer_id, category_id, title, description, governorate, address,
    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
    status, is_featured, reviewed_by, reviewed_at
)
SELECT
    (SELECT id FROM users WHERE email = 'farmer@agrieco.tn' LIMIT 1),
    (SELECT id FROM event_categories WHERE slug = 'community-meetings' LIMIT 1),
    'Autumn Composting & Cooperative Forum',
    'Archived seasonal meeting reviewing shared composting hubs, bulk organic fertilizer procurement, and winter crop coordination.',
    'Bizerte',
    'Complexe Agricole de Mateur',
    DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d 09:00:00'), INTERVAL 10 DAY),
    DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-%d 13:00:00'), INTERVAL 10 DAY),
    1,
    NULL,
    60,
    NULL,
    'approved',
    0,
    (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1),
    DATE_SUB(NOW(), INTERVAL 15 DAY)
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title = 'Autumn Composting & Cooperative Forum');
