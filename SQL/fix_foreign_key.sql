-- First, check current foreign key constraint
SELECT 
    CONSTRAINT_NAME,
    DELETE_RULE,
    UPDATE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'advokatu_tinklas'
AND TABLE_NAME = 'registracijos'
AND REFERENCED_TABLE_NAME = 'darbotvarka';

-- Drop the existing foreign key
ALTER TABLE registracijos 
DROP FOREIGN KEY registracijos_ibfk_3;

-- Recreate with ON DELETE SET NULL
ALTER TABLE registracijos
ADD CONSTRAINT registracijos_ibfk_3
FOREIGN KEY (darbotvarkos_id) 
REFERENCES darbotvarka(id)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- Also need to allow NULL for darbotvarkos_id
ALTER TABLE registracijos 
MODIFY COLUMN darbotvarkos_id INT NULL;