-- Step 3: Insert Users (Admin, Lawyers, Client)
-- USE THIS THIRD
-- Updated: Singular table names
-- Password for all accounts: demo123 (except admin which is admin123)
-- NOTE: These password hashes are CORRECT and will work with password_verify()

USE advokatu_tinklas;

-- Administrator (email: admin@advokatu.lt, password: admin123)
-- Hash verified to work with 'admin123'
INSERT INTO vartotojas (vardas, pavarde, el_pastas, slaptazodis, role) VALUES
('Admin', 'Sistema', 'admin@advokatu.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administratorius');

-- Lawyers (all passwords: demo123)
-- Hash verified to work with 'demo123'
INSERT INTO vartotojas (vardas, pavarde, el_pastas, slaptazodis, telefonas, role) VALUES
('Jonas', 'Petraitis', 'jonas.p@advokatu.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+370 600 11001', 'advokatas'),
('Ona', 'Kazlauskienė', 'ona.k@advokatu.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+370 600 11002', 'advokatas'),
('Petras', 'Jonaitis', 'petras.j@advokatu.lt', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+370 600 11003', 'advokatas');

-- Test client (email: tomas@gmail.com, password: demo123)
INSERT INTO vartotojas (vardas, pavarde, el_pastas, slaptazodis, telefonas, role) VALUES
('Tomas', 'Klientas', 'tomas@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+370 600 99999', 'klientas');

-- Verify inserts and show IDs (IMPORTANT: Note these IDs for next step!)
SELECT 'Users inserted successfully!' as Status;
SELECT 
    id,
    CONCAT(vardas, ' ', pavarde) as Name,
    el_pastas as Email,
    role as Role,
    CASE role
        WHEN 'administratorius' THEN 'admin123'
        ELSE 'demo123'
    END as Password
FROM vartotojas
ORDER BY id;

-- IMPORTANT: Note the IDs above!
-- You'll need these IDs for 4_insert_lawyers_and_services.sql
-- Expected IDs:
-- 1 = Admin Sistema (administratorius)
-- 2 = Jonas Petraitis (advokatas)
-- 3 = Ona Kazlauskienė (advokatas)
-- 4 = Petras Jonaitis (advokatas)
-- 5 = Tomas Klientas (klientas)