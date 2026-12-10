<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Opérations - Flotte de Vélos';


// ============================================================
// Fonction d'exécution des requêtes
// ============================================================

function executerRequete($conn, $sql, $params = [])
{
    if (empty($params)) {
        $result = pg_query($conn, $sql);
    } else {
        $result = pg_query_params($conn, $sql, $params);
    }

    if (!$result) {
        error_log('Erreur PostgreSQL : ' . pg_last_error($conn));
    }

    return $result;
}


/**
 * Finalise un emprunt en protégeant la capacité de la station d'arrivée.
 *
 * Le verrou sur la station est conservé jusqu'au COMMIT. Toutes les opérations
 * qui ajoutent un vélo à une station doivent suivre le même protocole.
 */
function finaliserEmprunt($conn)
{
    if (!pg_query($conn, 'BEGIN')) {
        error_log('Impossible de démarrer la transaction : ' . pg_last_error($conn));
        return false;
    }

    // Verrouille la station avant de vérifier sa capacité.
    $station = pg_query_params(
        $conn,
        'SELECT id_station FROM stations WHERE id_station = $1 FOR UPDATE',
        [4]
    );

    if (!$station || pg_num_rows($station) === 0) {
        error_log('Station d\'arrivée introuvable ou erreur : ' . pg_last_error($conn));
        pg_query($conn, 'ROLLBACK');
        return false;
    }

    $sql = "
        WITH emprunt_ferme AS (
            UPDATE emprunts
                SET dt_arrive = CURRENT_DATE,
                    temps_arrive = LOCALTIME,
                    id_station_arrive = 4,
                    distance_parcourue = 3.75
                WHERE id_velo = 5
                    AND dt_arrive IS NULL
                    AND (
                        SELECT COUNT(*)
                        FROM velos
                        WHERE id_station = 4
                    ) < (
                        SELECT capacite
                        FROM stations
                        WHERE id_station = 4
                    )
            RETURNING id_velo, id_station_arrive
        )
        UPDATE velos v
            SET id_station = e.id_station_arrive
            FROM emprunt_ferme e
            WHERE v.id_velo = e.id_velo
    ";

    $result = pg_query($conn, $sql);

    if (!$result) {
        error_log('Erreur lors de la finalisation : ' . pg_last_error($conn));
        pg_query($conn, 'ROLLBACK');
        return false;
    }

    // Aucun vélo mis à jour signifie qu'il n'y avait pas d'emprunt actif
    // ou que la station n'avait plus de place.
    if (pg_affected_rows($result) === 0) {
        pg_query($conn, 'ROLLBACK');
        return false;
    }

    if (!pg_query($conn, 'COMMIT')) {
        error_log('Erreur lors du COMMIT : ' . pg_last_error($conn));