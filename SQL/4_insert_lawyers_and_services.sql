-- Step 4: Insert Lawyer Information and Their Services
-- USE THIS FOURTH (after inserting users)
-- Updated: Singular table names
-- IMPORTANT: The vartotojo_id values below assume:
-- - Admin is ID 1
-- - Jonas Petraitis is ID 2
-- - Ona Kazlauskienė is ID 3
-- - Petras Jonaitis is ID 4
-- If your IDs are different, CHECK step 3 output and adjust the vartotojo_id values!

USE advokatu_tinklas;

-- First, verify the user IDs from previous step
SELECT 'Verifying user IDs before insert...' as Status;
SELECT id, CONCAT(vardas, ' ', pavarde) as Name, role 
FROM vartotojas 
WHERE role = 'advokatas' 
ORDER BY id;

-- Lawyer details
-- NOTE: Adjust vartotojo_id if your IDs are different (check above query!)
INSERT INTO advokatas (vartotojo_id, kontoros_id, specialybe, darbo_stazas, klientu_skaicius) VALUES
(2, 1, 'Civilinė teisė', 5, 25),      -- Jonas at Teisingumo advokatai
(3, 1, 'Šeimos teisė', 8, 42),         -- Ona at Teisingumo advokatai
(4, 2, 'Verslo teisė', 10, 38);        -- Petras at Verslo teisininkų biuras

-- Verify lawyer inserts and show their IDs
SELECT 'Lawyers inserted successfully!' as Status;
SELECT 
    a.id as advokato_id,
    CONCAT(v.vardas, ' ', v.pavarde) as Name,
    a.specialybe as Specialization,
    k.pavadinimas as Firm
FROM advokatas a
JOIN vartotojas v ON a.vartotojo_id = v.id
JOIN adv_kontora k ON a.kontoros_id = k.id
ORDER BY a.id;

-- IMPORTANT: Note the advokato_id values above for service assignments!
-- Expected:
-- advokato_id 1 = Jonas Petraitis
-- advokato_id 2 = Ona Kazlauskienė
-- advokato_id 3 = Petras Jonaitis

-- Lawyer services (which services each lawyer provides)
-- NOTE: The advokato_id values assume the above inserts created IDs 1, 2, 3
-- If different, check above query and adjust!
INSERT INTO advokato_paslauga (advokato_id, paslaugu_grupes_id) VALUES
-- Jonas Petraitis (advokato_id = 1) offers:
(1, 1),  -- Civilinė teisė
(1, 3),  -- Šeimos teisė
(1, 6),  -- Nekilnojamasis turtas

-- Ona Kazlauskienė (advokato_id = 2) offers:
(2, 3),  -- Šeimos teisė
(2, 1),  -- Civilinė teisė

-- Petras Jonaitis (advokato_id = 3) offers:
(3, 5),  -- Verslo teisė
(3, 4);  -- Darbo teisė

-- Verify service assignments
SELECT 'Lawyer services assigned successfully!' as Status;
SELECT 
    a.id as advokato_id,
    CONCAT(v.vardas, ' ', v.pavarde) as Lawyer,
    GROUP_CONCAT(pg.pavadinimas ORDER BY pg.pavadinimas SEPARATOR ', ') as Services
FROM advokatas a
JOIN vartotojas v ON a.vartotojo_id = v.id
JOIN advokato_paslauga ap ON a.id = ap.advokato_id
JOIN paslaugu_grupe pg ON ap.paslaugu_grupes_id = pg.id
GROUP BY a.id, v.vardas, v.pavarde
ORDER BY a.id;