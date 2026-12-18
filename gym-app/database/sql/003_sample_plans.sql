-- SAMPLE plans for testing only. Replace with your gym's real plans and prices (price_sen = RM x 100).
INSERT INTO plans (name, description, price_sen, sessions, valid_days, max_share, is_active, sort_order) VALUES
('Sample 1 session',  'Single class pass for testing.',  5000,   1,  NULL, 0, 1, 1),
('Sample 5 sessions', 'Five classes, valid 30 days.',    20000,  5,  30,   0, 1, 2),
('Sample 10 sessions','Ten classes, valid 60 days.',     35000,  10, 60,   0, 1, 3);
