
-- ============================================================
--  Velos
-- ============================================================

-- Recharger velo
-- Le velo a besoin d'être dans une station
UPDATE Velos
    SET niveau_de_charge_baterie = 100
    WHERE id_velo = 0
        AND id_station IS NOT null
;

-- Envoyer velo en maintenance
-- Le velo ne peut pas etre en emprunt
-- Ouvrir historique de manutention avec duree de l'intervention précise
WITH v AS (
    UPDATE velos SET etat = 'en maintenance'
    WHERE id_velo = 1 
        AND etat <> 'en emprunt'
    RETURNING id_velo
)
INSERT INTO historique_maintenances (dt_intervention, nature_intervention, id_velo)
SELECT (CURRENT_DATE, 'révision', id_velo FROM v)
;

-- Sortie de maintenance
WITH v AS (
    UPDATE velos SET etat = 'disponible'
    WHERE id_velo = 1 
        AND etat = 'en maintenance'
    RETURNING id_velo
)
UPDATE historique_maintenances h
    SET dt_fin_intervention = CURRENT_DATE,
        duree_intervention  = CURRENT_DATE - h.dt_intervention
    FROM v
    WHERE h.id_velo = v.id_velo 
        AND h.dt_fin_intervention IS NULL
;

-- ============================================================
--  Stations
-- ============================================================

-- Change station capacite
-- La capacité d'une station doit etre superieur au nombre de velos stationne
UPDATE Stations s
    SET capacite = 10
    WHERE  s.id_station = 0
    AND  (SELECT COUNT(*) 
            FROM velos v
            WHERE v.id_station = s.id_station) <= 10
; 

-- ============================================================
--  Adherents
-- ============================================================

-- Changer nom
UPDATE adherents
    SET nom_adherent = 'Pierre'
    WHERE id_adherent = 0
; 

-- Changer email
UPDATE adherents
    SET email = 'pierre@enseib-matmeca.fr'
    WHERE id_adherent = 0
; 

-- Changer adresse
WITH nouvelle_adresse AS (
    INSERT INTO adresses (adresse, commune)
    VALUES ('12 rue Pasteur', 'Talence')
    RETURNING id_adresse
)
UPDATE adherents
    SET    id_adresse = (SELECT id_adresse FROM nouvelle_adresse)
    WHERE  id_adherent = 0
;
 
-- ============================================================
--  Emprunts
-- ============================================================

-- Cretion de l emprunt
WITH v AS (
    UPDATE velos v
    SET etat = 'en emprunt', id_station = NULL
    FROM velos ancien
    WHERE v.id_velo = ancien.id_velo
      AND v.id_velo = 5
      AND v.etat = 'disponible'
      AND v.id_station IS NOT NULL
    RETURNING v.id_velo, ancien.id_station
)
INSERT INTO emprunts(dt_depart, temps_depart, id_velo, id_station_depart, id_adherent)
SELECT (CURRENT_DATE, LOCALTIME, id_velo, id_station, 7 FROM v);

-- Finalisation de l'emprunt
-- La station doit avoir de l espace
-- Le velo doit etre en emprunt dans le moment
WITH e AS (
    UPDATE emprunts
    SET dt_arrive = CURRENT_DATE,
        temps_arrive = LOCALTIME,
        id_station_arrive = 4,
        distance_parcourue = 3.75
    WHERE id_velo = 5
      AND dt_arrive IS NULL
      AND (SELECT COUNT(*) FROM velos WHERE id_station = 4)
          < (SELECT capacite FROM stations WHERE id_station = 4)
    RETURNING id_velo, id_station_arrive
)
UPDATE velos v
    SET etat = 'disponible', id_station = e.id_station_arrive
    FROM e
    WHERE v.id_velo = e.id_velo
;
