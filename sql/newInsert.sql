WITH bicicleta AS (
    SELECT id_velo, id_station
    FROM velos
    WHERE etat = 'disponible' AND id_station IS NOT NULL
    ORDER BY id_velo
    LIMIT 1
),
associados AS (
    SELECT id_adherent, ROW_NUMBER() OVER (ORDER BY id_adherent) AS numero
    FROM adherents
    ORDER BY id_adherent
    LIMIT 2
)
INSERT INTO emprunts (
    dt_departure, dt_arrive, distance_parcourue,
    id_velo, id_station_depart, id_station_arrive, id_adherent
)
SELECT CURRENT_DATE - T.dias, CURRENT_DATE - T.dias, T.distancia,
       B.id_velo, B.id_station, B.id_station, A.id_adherent
FROM (VALUES (7, 3.50, 1), (5, 4.20, 1), (2, 2.80, 2))
     AS T(dias, distancia, numero)
JOIN associados A ON A.numero = T.numero
CROSS JOIN bicicleta B
RETURNING id_velo, id_adherent, dt_arrive;

WITH bicicletas AS (
    SELECT id_velo, id_station,
           ROW_NUMBER() OVER (ORDER BY id_velo) AS numero
    FROM velos
    WHERE etat = 'disponible' AND id_station IS NOT NULL
    ORDER BY id_velo
    LIMIT 4
),
associados AS (
    SELECT id_adherent,
           ROW_NUMBER() OVER (ORDER BY id_adherent) AS numero
    FROM adherents
    ORDER BY id_adherent
    LIMIT 3
)
INSERT INTO emprunts (
    dt_departure, dt_arrive, distance_parcourue,
    id_velo, id_station_depart, id_station_arrive, id_adherent
)
SELECT CURRENT_DATE - T.dias, CURRENT_DATE - T.dias, T.distancia,
       B.id_velo, B.id_station, B.id_station, A.id_adherent
FROM (VALUES
    (2, 1, 18, 3.10),
    (2, 1, 13, 4.60),
    (2, 2,  8, 2.80),
    (3, 2, 15, 5.20),
    (3, 3, 10, 1.90),
    (3, 1, 45, 6.40),
    (4, 1, 37, 2.50),
    (4, 3, 34, 4.10)
) AS T(bicicleta, associado, dias, distancia)
JOIN bicicletas B ON B.numero = T.bicicleta
JOIN associados A ON A.numero = T.associado
RETURNING id_velo, id_adherent, dt_arrive;

WITH associados AS (
    SELECT id_adherent,
           ROW_NUMBER() OVER (ORDER BY id_adherent) AS numero
    FROM adherents
    ORDER BY id_adherent
    LIMIT 2
)
INSERT INTO emprunts (
    dt_departure, dt_arrive, distance_parcourue,
    id_velo, id_station_depart, id_station_arrive, id_adherent
)
SELECT T.dia, T.dia, T.distancia,
       B.id_velo, B.id_station, B.id_station, A.id_adherent
FROM (VALUES
    (1, DATE '2026-11-16', 4.20, 1),
    (1, DATE '2026-11-18', 5.60, 1),
    (2, DATE '2026-11-16', 3.20, 2),
    (2, DATE '2026-11-19', 6.80, 1),
    (3, DATE '2026-11-18', 2.50, 2),
    (3, DATE '2026-11-19', 6.50, 2)
) AS T(id_velo, dia, distancia, associado)
JOIN velos B ON B.id_velo = T.id_velo
JOIN associados A ON A.numero = T.associado
RETURNING id_emprunt, id_velo, dt_departure, distance_parcourue;

WITH associados AS (
    SELECT id_adherent,
           ROW_NUMBER() OVER (ORDER BY id_adherent) AS numero
    FROM adherents
    ORDER BY id_adherent
    LIMIT 8
)
INSERT INTO emprunts (
    dt_departure, dt_arrive, distance_parcourue,
    id_velo, id_station_depart, id_station_arrive, id_adherent
)
SELECT T.dia, T.dia, T.distancia,
       B.id_velo, B.id_station, B.id_station, A.id_adherent
FROM (VALUES
    (4, DATE '2026-11-16', 3.40, 6),
    (4, DATE '2026-11-18', 5.60, 6),
    (5, DATE '2026-11-16', 2.40, 7),
    (5, DATE '2026-11-19', 4.80, 7),
    (6, DATE '2026-11-17', 6.20, 6),
    (6, DATE '2026-11-19', 8.40, 6),
    (7, DATE '2026-11-16', 1.80, 8),
    (7, DATE '2026-11-18', 3.20, 8),
    (8, DATE '2026-11-17', 4.10, 7),
    (8, DATE '2026-11-18', 5.90, 7),
    (9, DATE '2026-11-17', 2.70, 8),
    (9, DATE '2026-11-19', 6.30, 8)
) AS T(id_velo, dia, distancia, associado)
JOIN velos B ON B.id_velo = T.id_velo
JOIN associados A ON A.numero = T.associado
RETURNING id_emprunt, id_velo, dt_departure, distance_parcourue;


WITH associados AS (
    SELECT id_adherent,
           ROW_NUMBER() OVER (ORDER BY id_adherent) AS numero
    FROM adherents
    ORDER BY id_adherent
    LIMIT 7
)
INSERT INTO emprunts (
    dt_departure, dt_arrive, distance_parcourue,
    id_velo, id_station_depart, id_station_arrive, id_adherent
)
SELECT CURRENT_DATE - (20 + G.n),
       CURRENT_DATE - (20 + G.n),
       2.00 + G.n * 0.50,
       B.id_velo, B.id_station, B.id_station, A.id_adherent
FROM (VALUES (1, 7, 6), (2, 5, 7)) AS T(id_velo, quantidade, associado)
JOIN velos B ON B.id_velo = T.id_velo
JOIN associados A ON A.numero = T.associado
CROSS JOIN LATERAL generate_series(1, T.quantidade) AS G(n)
RETURNING id_emprunt, id_velo, dt_departure;