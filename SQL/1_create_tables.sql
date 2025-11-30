-- Lawyers Network Database Structure
-- Step 1: Create Tables Only
-- USE THIS FIRST
-- Updated: Singular table names (vartotojas, advokatas, etc.)

USE advokatu_tinklas;

-- 1. Users table (SINGULAR: vartotojas)
CREATE TABLE IF NOT EXISTS vartotojas (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    vardas VARCHAR(50) NOT NULL,
    pavarde VARCHAR(50) NOT NULL,
    el_pastas VARCHAR(100) NOT NULL UNIQUE,
    slaptazodis VARCHAR(255) NOT NULL,
    telefonas VARCHAR(20),
    role ENUM('klientas', 'advokatas', 'administratorius') DEFAULT 'klientas',
    registracijos_data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_el_pastas (el_pastas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Law firms table (SINGULAR: adv_kontora)
CREATE TABLE IF NOT EXISTS adv_kontora (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    pavadinimas VARCHAR(100) NOT NULL,
    adresas VARCHAR(200) NOT NULL,
    miestas VARCHAR(50) NOT NULL,
    tel_numeris VARCHAR(20),
    el_pastas VARCHAR(100),
    aprasymas TEXT,
    darbo_laikas VARCHAR(200),
    INDEX idx_miestas (miestas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Service categories table (SINGULAR: paslaugu_grupe)
CREATE TABLE IF NOT EXISTS paslaugu_grupe (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    pavadinimas VARCHAR(100) NOT NULL,
    aprasymas TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Lawyers table (SINGULAR: advokatas)
CREATE TABLE IF NOT EXISTS advokatas (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    vartotojo_id INT(11) NOT NULL,
    kontoros_id INT(11) NOT NULL,
    specialybe VARCHAR(100),
    darbo_stazas INT(11),
    klientu_skaicius INT(11) DEFAULT 0,
    FOREIGN KEY (vartotojo_id) REFERENCES vartotojas(id) ON DELETE CASCADE,
    FOREIGN KEY (kontoros_id) REFERENCES adv_kontora(id) ON DELETE CASCADE,
    INDEX idx_kontoros (kontoros_id),
    INDEX idx_vartotojo (vartotojo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Lawyer services junction table (SINGULAR: advokato_paslauga)
CREATE TABLE IF NOT EXISTS advokato_paslauga (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    advokato_id INT(11) NOT NULL,
    paslaugu_grupes_id INT(11) NOT NULL,
    FOREIGN KEY (advokato_id) REFERENCES advokatas(id) ON DELETE CASCADE,
    FOREIGN KEY (paslaugu_grupes_id) REFERENCES paslaugu_grupe(id) ON DELETE CASCADE,
    UNIQUE KEY unique_advokatas_paslauga (advokato_id, paslaugu_grupes_id),
    INDEX idx_advokato (advokato_id),
    INDEX idx_paslaugos (paslaugu_grupes_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Schedule table (SINGULAR: darbotvarka)
CREATE TABLE IF NOT EXISTS darbotvarka (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    advokato_id INT(11) NOT NULL,
    data DATE NOT NULL,
    laikas_nuo TIME NOT NULL,
    laikas_iki TIME NOT NULL,
    uzimta BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (advokato_id) REFERENCES advokatas(id) ON DELETE CASCADE,
    INDEX idx_advokato_data (advokato_id, data),
    INDEX idx_data (data),
    INDEX idx_uzimta (uzimta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Appointments/Registrations table (SINGULAR: registracija)
CREATE TABLE IF NOT EXISTS registracija (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    kliento_id INT(11) NOT NULL,
    advokato_id INT(11) NOT NULL,
    darbotvarkos_id INT(11) NOT NULL,
    paslaugu_grupes_id INT(11) NOT NULL,
    registracijos_data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statusas ENUM('patvirtinta', 'laukiama', 'atsaukta', 'ivykdyta') DEFAULT 'laukiama',
    pastabos TEXT,
    FOREIGN KEY (kliento_id) REFERENCES vartotojas(id) ON DELETE CASCADE,
    FOREIGN KEY (advokato_id) REFERENCES advokatas(id) ON DELETE CASCADE,
    FOREIGN KEY (darbotvarkos_id) REFERENCES darbotvarka(id) ON DELETE CASCADE,
    FOREIGN KEY (paslaugu_grupes_id) REFERENCES paslaugu_grupe(id) ON DELETE CASCADE,
    INDEX idx_klientas (kliento_id),
    INDEX idx_advokatas (advokato_id),
    INDEX idx_statusas (statusas),
    INDEX idx_data (registracijos_data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. FAQ table (SINGULAR: duk)
CREATE TABLE IF NOT EXISTS duk (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    klausimas TEXT NOT NULL,
    atsakymas TEXT NOT NULL,
    sukurimo_data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atnaujinimo_data TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify tables were created
SELECT 'Tables created successfully!' as Status;
SHOW TABLES;