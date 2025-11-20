use padel_app

SELECT id, level FROM booking;

UPDATE booking
SET level = NULL;


UPDATE booking
SET level = NULL
WHERE level IS NULL
   OR level = ''
   OR level = 'NULL';

ALTER TABLE booking 
MODIFY level INT NULL;

UPDATE booking
SET level = 0
WHERE level = 'NULL' OR level = '' OR level IS NULL;

ALTER TABLE booking MODIFY level INT NULL;

UPDATE booking
SET level = NULL
WHERE level = 0;

SELECT id, level FROM booking;
