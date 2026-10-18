-- Step 8: Keep a registration when its schedule slot is deleted
-- (darbotvarkos_id becomes NULL instead of the registration being deleted)
-- Same change as the old fix_foreign_key.sql, updated for the singular table names

USE advokatu_tinklas;

ALTER TABLE registracija
DROP FOREIGN KEY registracija_ibfk_3;

ALTER TABLE registracija
MODIFY COLUMN darbotvarkos_id INT NULL;

ALTER TABLE registracija
ADD CONSTRAINT registracija_ibfk_3
FOREIGN KEY (darbotvarkos_id)
REFERENCES darbotvarka(id)
ON DELETE SET NULL
ON UPDATE CASCADE;
