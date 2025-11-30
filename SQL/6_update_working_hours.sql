-- Add structured working hours to adv_kontora table (OPTIONAL)
-- Run this in phpMyAdmin to add detailed working hours
-- Updated: Singular table name

USE advokatu_tinklas;

-- Check if columns already exist before adding
SELECT 'Checking if working hours columns exist...' as Status;
SELECT 
    COLUMN_NAME, 
    DATA_TYPE 
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = 'advokatu_tinklas' 
    AND TABLE_NAME = 'adv_kontora'
    AND COLUMN_NAME LIKE 'darbo_%';

-- Add new columns for working hours (only if they don't exist)
-- NOTE: If you get errors about duplicate columns, these already exist - skip this step!
ALTER TABLE adv_kontora
ADD COLUMN IF NOT EXISTS darbo_pradzia TIME DEFAULT '09:00:00' COMMENT 'Darbo pradžia',
ADD COLUMN IF NOT EXISTS darbo_pabaiga TIME DEFAULT '18:00:00' COMMENT 'Darbo pabaiga',
ADD COLUMN IF NOT EXISTS dirba_pirmadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS dirba_antradieni BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS dirba_treciadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS dirba_ketvirtadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS dirba_penktadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN IF NOT EXISTS dirba_sestadieni BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS dirba_sekmadieni BOOLEAN DEFAULT FALSE;

-- Update existing firms with default values (you can change these)
UPDATE adv_kontora SET 
    darbo_pradzia = '09:00:00',
    darbo_pabaiga = '18:00:00',
    dirba_pirmadieni = TRUE,
    dirba_antradieni = TRUE,
    dirba_treciadieni = TRUE,
    dirba_ketvirtadieni = TRUE,
    dirba_penktadieni = TRUE,
    dirba_sestadieni = FALSE,
    dirba_sekmadieni = FALSE
WHERE darbo_pradzia IS NULL OR darbo_pabaiga IS NULL;

-- Verify the changes
SELECT 'Working hours updated successfully!' as Status;
SELECT 
    id, 
    pavadinimas, 
    darbo_pradzia, 
    darbo_pabaiga, 
    CASE 
        WHEN dirba_pirmadieni AND dirba_penktadieni AND NOT dirba_sestadieni 
        THEN 'Mon-Fri'
        ELSE 'Custom'
    END as WorkDays
FROM adv_kontora;