-- Step 5: Insert Sample Schedules (Optional)
-- USE THIS FIFTH (optional - creates some available time slots)
-- Updated: Singular table names
-- NOTE: The advokato_id values assume IDs 1, 2, 3 from step 4
-- Adjust if your lawyer IDs are different!

USE advokatu_tinklas;

-- First, verify lawyer IDs
SELECT 'Verifying lawyer IDs before creating schedules...' as Status;
SELECT 
    a.id as advokato_id,
    CONCAT(v.vardas, ' ', v.pavarde) as Name
FROM advokatas a
JOIN vartotojas v ON a.vartotojo_id = v.id
ORDER BY a.id;

-- Schedule for Jonas Petraitis (advokato_id = 1)
-- Creates slots for today and tomorrow
INSERT INTO darbotvarka (advokato_id, data, laikas_nuo, laikas_iki, uzimta) VALUES
(1, CURDATE() + INTERVAL 0 DAY, '09:00:00', '09:30:00', FALSE),
(1, CURDATE() + INTERVAL 0 DAY, '09:30:00', '10:00:00', FALSE),
(1, CURDATE() + INTERVAL 0 DAY, '10:00:00', '10:30:00', FALSE),
(1, CURDATE() + INTERVAL 0 DAY, '11:00:00', '11:30:00', FALSE),
(1, CURDATE() + INTERVAL 0 DAY, '14:00:00', '14:30:00', FALSE),
(1, CURDATE() + INTERVAL 0 DAY, '15:00:00', '15:30:00', FALSE),
(1, CURDATE() + INTERVAL 1 DAY, '09:00:00', '09:30:00', FALSE),
(1, CURDATE() + INTERVAL 1 DAY, '10:00:00', '10:30:00', FALSE),
(1, CURDATE() + INTERVAL 1 DAY, '14:00:00', '14:30:00', FALSE);

-- Schedule for Ona Kazlauskienė (advokato_id = 2)
INSERT INTO darbotvarka (advokato_id, data, laikas_nuo, laikas_iki, uzimta) VALUES
(2, CURDATE() + INTERVAL 0 DAY, '10:00:00', '10:30:00', FALSE),
(2, CURDATE() + INTERVAL 0 DAY, '11:00:00', '11:30:00', FALSE),
(2, CURDATE() + INTERVAL 0 DAY, '15:00:00', '15:30:00', FALSE),
(2, CURDATE() + INTERVAL 1 DAY, '09:00:00', '09:30:00', FALSE),
(2, CURDATE() + INTERVAL 1 DAY, '13:00:00', '13:30:00', FALSE);

-- Schedule for Petras Jonaitis (advokato_id = 3)
INSERT INTO darbotvarka (advokato_id, data, laikas_nuo, laikas_iki, uzimta) VALUES
(3, CURDATE() + INTERVAL 0 DAY, '09:00:00', '09:30:00', FALSE),
(3, CURDATE() + INTERVAL 0 DAY, '10:00:00', '10:30:00', FALSE),
(3, CURDATE() + INTERVAL 1 DAY, '14:00:00', '14:30:00', FALSE),
(3, CURDATE() + INTERVAL 1 DAY, '15:00:00', '15:30:00', FALSE);

-- Verify schedule inserts
SELECT 'Schedules created successfully!' as Status;
SELECT 
    a.id as advokato_id,
    CONCAT(v.vardas, ' ', v.pavarde) as Lawyer,
    COUNT(*) as TimeSlots,
    SUM(CASE WHEN d.uzimta = 0 THEN 1 ELSE 0 END) as Available,
    SUM(CASE WHEN d.uzimta = 1 THEN 1 ELSE 0 END) as Occupied
FROM advokatas a
JOIN vartotojas v ON a.vartotojo_id = v.id
LEFT JOIN darbotvarka d ON a.id = d.advokato_id
GROUP BY a.id, v.vardas, v.pavarde
ORDER BY a.id;

-- Show sample schedule details
SELECT 'Sample schedule for next 2 days:' as Info;
SELECT 
    CONCAT(v.vardas, ' ', v.pavarde) as Lawyer,
    d.data as Date,
    d.laikas_nuo as TimeFrom,
    d.laikas_iki as TimeTo,
    CASE WHEN d.uzimta = 0 THEN 'Available' ELSE 'Occupied' END as Status
FROM darbotvarka d
JOIN advokatas a ON d.advokato_id = a.id
JOIN vartotojas v ON a.vartotojo_id = v.id
WHERE d.data >= CURDATE() AND d.data <= CURDATE() + INTERVAL 1 DAY
ORDER BY d.data, d.laikas_nuo
LIMIT 10;