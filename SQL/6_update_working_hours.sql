USE advokatu_tinklas;

-- Add new columns for working hours
ALTER TABLE adv_kontora
ADD COLUMN darbo_pradzia TIME DEFAULT '09:00:00' COMMENT 'Darbo pradžia',
ADD COLUMN darbo_pabaiga TIME DEFAULT '18:00:00' COMMENT 'Darbo pabaiga',
ADD COLUMN dirba_pirmadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN dirba_antradieni BOOLEAN DEFAULT TRUE,
ADD COLUMN dirba_treciadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN dirba_ketvirtadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN dirba_penktadieni BOOLEAN DEFAULT TRUE,
ADD COLUMN dirba_sestadieni BOOLEAN DEFAULT FALSE,
ADD COLUMN dirba_sekmadieni BOOLEAN DEFAULT FALSE;

-- Update existing firms with default values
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