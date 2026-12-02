-- ============================================================
--   Consultation 1:
--   Liste des stations situées dans une commune donnée, avec leur capacité, le nombre de vélos
-- ============================================================
SELECT s.id_station, s.nom_station, s.capacite, COUNT(v.id_velo) AS nombre_velos, (s.capacite - COUNT(v.id_velo)) AS nombre_places_disponibles
FROM stations s 
JOIN adresses a ON s.id_adresse = a.id_adresse
LEFT JOIN velos v ON s.id_station = v.id_station
WHERE a.commune = 'Paris'
GROUP BY s.id_station;


-- ============================================================
--   Consultation 2:
--   Liste des vélos disponibles dans une station donnée, classés par niveau de charge décroissant.
-- ============================================================
SELECT v.*
FROM velos v
WHERE v.id_station = 2
    AND v.etat = 'disponible'
ORDER BY v.niveau_de_charge_baterie DESC;


-- ============================================================
--   Consultation 3:
--   Liste des stations disposant d’au moins deux vélos disponibles dont le niveau de batterie est supérieur à 50
-- ============================================================
SELECT s.*
FROM stations s
WHERE 2 <= (
            SELECT COUNT(v.id_velo)
            FROM velos v
            WHERE niveau_de_charge_baterie > 50 AND v.id_station = s.id_station AND v.etat = 'disponible'
           );


-- ============================================================
--   Consultation 4:
--   Liste des vélos actuellement en cours d’utilisation, avec leur station de départ et l’heure de début de l’emprunt.
-- ============================================================
SELECT v.id_velo,
       v.marque,
       v.modele,
       v.dt_mise_en_service,
       v.etat,
       e.dt_depart,
       e.id_station_depart,
       s.nom_station,
       s.coordones_gps,
       s.capacite,
       s.id_adresse
FROM emprunts e
JOIN velos v ON e.id_velo = v.id_velo
JOIN stations s ON e.id_station_depart = s.id_station
WHERE v.etat = 'en emprunt'
    AND e.dt_arrive IS NULL;


-- ============================================================
--   Consultation 5:
--   Historique des emprunts d’un adhérent, avec les stations de départ et d’arrivée, les dates et les distances parcourues.
-- ============================================================
select emprunt.*, station_arrive.nom_station as station_arrive_nom, station_arrive.coordones_gps as station_arrive_coordones_gps, station_arrive.capacite as station_arrive_capacite, station_arrive.id_adresse as station_arrive_id_adresse,station_depart.nom_station
 as station_depart_nom, station_depart.coordones_gps as station_depart_coordones_gps, station_depart.capacite as station_depart_capacite, station_depart.id_adresse as station_depart_id_adresse
from emprunts emprunt inner join stations station_arrive on emprunt.id_station_arrive = station_arrive.id_station inner join stations station_depart on emprunt.id_station_depart = station_depart.id_station
where emprunt.id_adherent = 1;


-- ============================================================
--   Consultation 6:
--   Liste des adhérents ayant emprunté au moins deux vélos différents au cours d’une même journée.
-- ============================================================
SELECT DISTINCT a.id_adherent,
       a.nom_adherent,
       a.prenom
FROM adherents a
JOIN emprunts e ON a.id_adherent = e.id_adherent
GROUP BY a.id_adherent,
         a.nom_adherent,
         a.prenom,
         e.dt_depart::DATE
HAVING COUNT(DISTINCT e.id_velo) >= 2;


-- ============================================================
--   Consultation 7:
--   Liste des vélos n’ayant jamais été empruntés.
-- ============================================================
SELECT id_velo
FROM velos
EXCEPT
SELECT id_velo
FROM velos
    NATURAL JOIN emprunts
;


-- ============================================================
--   Consultation 8:
--   Liste des vélos actuellement en maintenance, avec les informations relatives à leur dernière intervention
-- ============================================================
SELECT id_velo, dt_intervention, nature_intervention, duree_intervention 
FROM velos
    NATURAL JOIN historique_maintenances
WHERE etat = 'en maintenance'
    AND dt_intervention = (
        SELECT MAX(dt_intervention)
        FROM historique_maintenances h
        WHERE h.id_velo = velos.id_velo
    )
;
