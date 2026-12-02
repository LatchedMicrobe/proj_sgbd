-- ============================================================
--  Statistique 3:
--  Bikes statistics: bike list having done at least 10 routes
--  in the last 30 days, by decreasing number of routes
-- ============================================================
SELECT id_velo
FROM Emprunts
WHERE dt_depart >= CURRENT_DATE - INTERVAL '30 day'
GROUP BY id_velo
ORDER BY COUNT(*)
;

-- ============================================================
--  Statistique 4:
--  Station frequentation: for each station, number of 
--  departments and arrival in a selected months
-- ============================================================
SELECT id_station,
    nom_station
    SUM(nb_depart) as nb_depart, 
    SUM(nb_arrive) as nb_arrive
FROM (
    SELECT id_station_depart as id_station,
        COUNT(id_station_depart) as nb_depart,
        0 as nb_arrivee
    FROM Eprunts
    WHERE dt_depart >= CURRENT_DATE - INTERVAL '1 month'

    UNION ALL

    SELECT id_station_depart as id_station,
        0 as nb_depart,
        COUNT(id_velo_arrive) as nb_arrivee
    FROM Eprunts
    WHERE dt_arrive >= CURRENT_DATE - INTERVAL '1 month'
    )
    NATURAL JOIN Stations
GROUP BY id_station, nom_station
;

-- ============================================================
--  Statistique 5:
--  Maintenance statistics; for each bike that had an 
--  intervention this year, number of intervention and total 
--  time of indisponibility
-- ============================================================
SELECT id_velo, 
    COUNT(*) as nb_intervention, 
    SUM(duree_intervention) as duree_total_intervention
FROM Historique_Maintenances
WHERE dt_intervention >= CURRENT_DATE - INTERVAL '1 year'
GROUP BY id_velo
;

-- ============================================================
--  Statistique 6:
--  Station ranking: pour chaque commune, les trois stations 
--  ayant enregistré le plus grand nombre de départs au cours 
--  des trente derniers jours, avec leur nombre de départs
--  respectif.
-- ============================================================
WITH Departures AS (
    SELECT commune, 
        id_station, 
        nom_station,
        COUNT(*) as nb_departs
    FROM Emprunts
        INNER JOIN Station ON id_station_depart = id_station
        NATURAL JOIN Adresse
    GROUP BY commune, id_station, nom_station
)
SELECT commune, id_station, nom_station, nb_departs
FROM Departures d1 
WHERE (
    SELECT COUNT(*)
    FROM Departures d2
    WHERE d2.commune = d1.commune
        AND d2.nb_depart > d1.nb_depart
    ) < 3
ORDER BY commune, id_station, nom_station, nb_depart DESC

