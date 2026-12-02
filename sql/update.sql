BEGIN;

ALTER TABLE velos
DROP CONSTRAINT chk_velo;

UPDATE velos
SET etat = 'en emprunt'
WHERE etat = 'en enprunt';

ALTER TABLE velos
ADD CONSTRAINT chk_velo CHECK (
    etat IN (
        'disponible',
        'en emprunt',
        'en maintenance',
        'en panne'
    )
);

COMMIT;