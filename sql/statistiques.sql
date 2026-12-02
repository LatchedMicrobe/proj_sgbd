-- ============================================================
--  Statistique 1:
--  Utilisation des vélos : pour chaque vélo, le nombre total d’emprunts et le nombre d’adhérents distincts l’ayant utilisé au cours des trente derniers jours.
-- ============================================================
SELECT B.*,
       COUNT(id_emprunt) AS numero_total_emprunts,
       COUNT(DISTINCT E.id_adherent) AS numero_adherents
FROM velos B LEFT JOIN emprunts E
    ON B.id_velo = E.id_velo
    AND E.dt_depart >= CURRENT_TIMESTAMP - INTERVAL '30 days'
    AND E.dt_depart <= CURRENT_TIMESTAMP
GROUP BY B.id_velo;


-- ============================================================
--  Statistique 2:
--  Distances parcourues : pour chaque vélo, la distance totale et la distance moyenne parcourues au cours d’une semaine donnée.
-- ============================================================
SELECT B.*,
       SUM(e.distance_parcourue) AS distance_totale,
       AVG(E.distance_parcourue) AS distance_moyenne
FROM velos B LEFT JOIN emprunts E
ON B.id_velo = E.id_velo 
AND E.dt_depart >= DATE '2026-11-16' 
AND E.dt_depart < DATE '2026-11-23'
GROUP BY B.id_velo
ORDER BY B.id_velo ASC;


-- ============================================================
--  Statistique 3:
--  Vélos fortement utilisés : la liste des vélos ayant effectué au moins dix trajets au cours des trente derniers jours, classés par nombre décroissant de trajets.
-- ============================================================
SELECT B.*,
       COUNT(E.id_emprunt) AS numero_trajets
FROM velos B
JOIN emprunts E
    ON B.id_velo = E.id_velo
WHERE E.dt_depart >= CURRENT_TIMESTAMP - INTERVAL '30 days'
    AND E.dt_depart <= CURRENT_TIMESTAMP
GROUP BY B.id_velo
HAVING COUNT(E.id_emprunt) >= 10
ORDER BY numero_trajets DESC, B.id_velo ASC;


-- ============================================================
--  Statistique 4:
--  Station frequentation: for each station, number of departments and arrival in a selected months
-- ============================================================
SELECT S.id_station,
       S.nom_station,
       COALESCE(SUM(E.nb_depart), 0) AS nb_depart,
       COALESCE(SUM(E.nb_arrive), 0) AS nb_arrive
FROM stations S
LEFT JOIN (
    SELECT id_station_depart AS id_station,
           COUNT(*) AS nb_depart,
           0 AS nb_arrive
    FROM emprunts
    WHERE dt_depart >= DATE '2026-11-01'
        AND dt_depart < DATE '2026-12-01'
    GROUP BY id_station_depart

    UNION ALL

    SELECT id_station_arrive AS id_station,
           0 AS nb_depart,
           COUNT(*) AS nb_arrive
    FROM emprunts
    WHERE dt_arrive >= DATE '2026-11-01'
        AND dt_arrive < DATE '2026-12-01'
    GROUP BY id_station_arrive

) E ON S.id_station = E.id_station
GROUP BY S.id_station, S.nom_station
ORDER BY S.id_station ASC;

-- ============================================================
--  Statistique 5:
--  Maintenance statistics; for each bike that had an intervention this year, number of intervention and total time of indisponibility
-- ============================================================
SELECT id_velo,
       COUNT(*) AS nb_intervention,
       SUM(duree_intervention) AS duree_total_intervention
FROM historique_maintenances
WHERE dt_intervention >= CURRENT_DATE - INTERVAL '1 year'
    AND dt_intervention <= CURRENT_DATE
GROUP BY id_velo
ORDER BY id_velo ASC;

-- ============================================================
--  Statistique 6:
--  Station ranking: pour chaque commune, les trois stations ayant enregistré le plus grand nombre de départs au cours des trente derniers jours, avec leur nombre de départs respectif.
-- ============================================================
WITH Departures AS (
    SELECT A.commune,
           S.id_station,
           S.nom_station,
           COUNT(*) AS nb_departs
    FROM emprunts E
    INNER JOIN stations S
        ON E.id_station_depart = S.id_station
    INNER JOIN adresses A
        ON S.id_adresse = A.id_adresse
    WHERE E.dt_depart >= CURRENT_TIMESTAMP - INTERVAL '30 days'
        AND E.dt_depart <= CURRENT_TIMESTAMP
    GROUP BY A.commune, S.id_station, S.nom_station
)

SELECT commune,
       id_station,
       nom_station,
       nb_departs
FROM Departures d1
WHERE (
    SELECT COUNT(*)
    FROM Departures d2
    WHERE d2.commune = d1.commune
        AND (
            d2.nb_departs > d1.nb_departs
            OR (
                d2.nb_departs = d1.nb_departs
                AND d2.id_station < d1.id_station
            )
        )
) < 3
ORDER BY commune, nb_departs DESC, id_station ASC;
