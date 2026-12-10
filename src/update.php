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
        pg_query($conn, 'ROLLBACK');
        return false;
    }

    return $result;
}


// ============================================================
// Opération 1 : Recharger un vélo
// Le velo a besoin d'être dans une station
// ============================================================

$sqlRechargerVelo = "
    UPDATE velos
        SET niveau_de_charge_baterie = 100
        WHERE id_velo = 0
            AND id_station IS NOT NULL
";


// ============================================================
// Opération 2 : Envoyer un vélo en maintenance
// Le velo ne peut pas etre en emprunt
// Le passage à l'état 'en maintenance' est automatique (trigger)
// ============================================================

$sqlEnvoyerMaintenance = "
    INSERT INTO historique_maintenances
        (dt_intervention, nature_intervention, id_velo)
    VALUES (CURRENT_DATE, 'révision', 1)
";


// ============================================================
// Opération 3 : Sortir un vélo de maintenance
// Le retour à l'état 'disponible' est automatique (trigger)
// ============================================================

$sqlSortirMaintenance = "
    UPDATE historique_maintenances
        SET dt_fin_intervention = CURRENT_DATE,
            duree_intervention  = CURRENT_DATE - dt_intervention
        WHERE id_velo = 1
            AND dt_fin_intervention IS NULL
";


// ============================================================
// Opération 4 : Changer la capacité d'une station
// La capacité doit rester supérieure au nombre de vélos stationnés
// ============================================================

$sqlCapaciteStation = "
    UPDATE stations s
        SET capacite = 10
        WHERE s.id_station = 0
            AND (SELECT COUNT(*)
                   FROM velos v
                  WHERE v.id_station = s.id_station) <= 10
";


// ============================================================
// Opération 5 : Changer le nom d'un adhérent
// ============================================================

$sqlNomAdherent = "
    UPDATE adherents
        SET nom_adherent = 'Pierre'
        WHERE id_adherent = 0
";


// ============================================================
// Opération 6 : Changer l'email d'un adhérent
// ============================================================

$sqlEmailAdherent = "
    UPDATE adherents
        SET email = 'pierre@enseirb-matmeca.fr'
        WHERE id_adherent = 0
";


// ============================================================
// Opération 7 : Changer l'adresse d'un adhérent
// ============================================================

$sqlAdresseAdherent = "
    WITH nouvelle_adresse AS (
        INSERT INTO adresses (adresse, commune)
        VALUES ('12 rue Pasteur', 'Talence')
        RETURNING id_adresse
    )
    UPDATE adherents
        SET id_adresse = (SELECT id_adresse FROM nouvelle_adresse)
        WHERE id_adherent = 0
";


// ============================================================
// Opération 8 : Créer un emprunt
// Le passage à l'état 'en emprunt' est automatique (trigger) ;
// on libère la station ici car la table velos ne le fait pas seule.
// ============================================================

$sqlCreerEmprunt = "
    WITH velo_depart AS (
        SELECT id_velo, id_station
        FROM velos
        WHERE id_velo = 5
            AND etat = 'disponible'
            AND id_station IS NOT NULL
        FOR UPDATE
    ),
    nouvel_emprunt AS (
        INSERT INTO emprunts
            (dt_depart, temps_depart, id_velo, id_station_depart, id_adherent)
        SELECT CURRENT_DATE, LOCALTIME, id_velo, id_station, 7
        FROM velo_depart
        RETURNING id_velo
    )
    UPDATE velos v
        SET id_station = NULL
        FROM nouvel_emprunt n
        WHERE v.id_velo = n.id_velo
";


// ============================================================
// Opération 9 : Finaliser un emprunt
// La station d'arrivée doit avoir de la place ;
// le retour à l'état 'disponible' est automatique (trigger).
// ============================================================



// ============================================================
// Liste des opérations disponibles
// ============================================================

$operations = [
    'recharger_velo' => [
        'label' => "Recharger le vélo n°0",
        'sql' => $sqlRechargerVelo
    ],
    'maintenance_debut' => [
        'label' => "Envoyer le vélo n°1 en maintenance",
        'sql' => $sqlEnvoyerMaintenance
    ],
    'maintenance_fin' => [
        'label' => "Sortir le vélo n°1 de maintenance",
        'sql' => $sqlSortirMaintenance
    ],
    'capacite_station' => [
        'label' => "Changer la capacité de la station n°0",
        'sql' => $sqlCapaciteStation
    ],
    'adherent_nom' => [
        'label' => "Changer le nom de l'adhérent n°0",
        'sql' => $sqlNomAdherent
    ],
    'adherent_email' => [
        'label' => "Changer l'email de l'adhérent n°0",
        'sql' => $sqlEmailAdherent
    ],
    'adherent_adresse' => [
        'label' => "Changer l'adresse de l'adhérent n°0",
        'sql' => $sqlAdresseAdherent
    ],
    'emprunt_creation' => [
        'label' => "Créer un emprunt pour le vélo n°5",
        'sql' => $sqlCreerEmprunt
    ],
    'emprunt_finalisation' => [
        'label' => "Finaliser l'emprunt du vélo n°5"
    ]
];


// ============================================================
// Traitement du formulaire
// ============================================================

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action'])
    && isset($operations[$_POST['action']])) {

    $action = $_POST['action'];

    // La finalisation nécessite plusieurs commandes dans une même transaction.
    if ($action === 'emprunt_finalisation') {
        $result = finaliserEmprunt($conn);
    } else {
        $result = executerRequete($conn, $operations[$action]['sql']);
    }

    if ($result && pg_affected_rows($result) > 0) {
        $message = $operations[$action]['label'] . ' : opération réussie.';
    } else {
        $message = $operations[$action]['label'] . ' : opération impossible (conditions non remplies ou erreur).';
    }
}


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Opérations</h1>

    <p>
        Opérations de mise à jour issues de sql/update.sql,
        avec des valeurs d'exemple figées pour cette première version.
    </p>

</section>


<?php if ($message) { ?>

    <section class="panel">
        <p><?= htmlspecialchars($message) ?></p>
    </section>

<?php } ?>


<!-- ========================================================
     Vélos
     ======================================================== -->

<section class="panel">

    <h2>Vélos</h2>

    <div class="actions">

        <?php foreach (['recharger_velo', 'maintenance_debut', 'maintenance_fin'] as $cle) { ?>

            <form method="POST" action="update.php">
                <input type="hidden" name="action" value="<?= htmlspecialchars($cle) ?>">
                <button type="submit" class="button">
                    <?= htmlspecialchars($operations[$cle]['label']) ?>
                </button>
            </form>

        <?php } ?>

    </div>

</section>


<!-- ========================================================
     Stations
     ======================================================== -->

<section class="panel">

    <h2>Stations</h2>

    <div class="actions">

        <?php foreach (['capacite_station'] as $cle) { ?>

            <form method="POST" action="update.php">
                <input type="hidden" name="action" value="<?= htmlspecialchars($cle) ?>">
                <button type="submit" class="button">
                    <?= htmlspecialchars($operations[$cle]['label']) ?>
                </button>
            </form>

        <?php } ?>

    </div>

</section>


<!-- ========================================================
     Adhérents
     ======================================================== -->

<section class="panel">

    <h2>Adhérents</h2>

    <div class="actions">

        <?php foreach (['adherent_nom', 'adherent_email', 'adherent_adresse'] as $cle) { ?>

            <form method="POST" action="update.php">
                <input type="hidden" name="action" value="<?= htmlspecialchars($cle) ?>">
                <button type="submit" class="button">
                    <?= htmlspecialchars($operations[$cle]['label']) ?>
                </button>
            </form>

        <?php } ?>

    </div>

</section>


<!-- ========================================================
     Emprunts
     ======================================================== -->

<section class="panel">

    <h2>Emprunts</h2>

    <div class="actions">

        <?php foreach (['emprunt_creation', 'emprunt_finalisation'] as $cle) { ?>

            <form method="POST" action="update.php">
                <input type="hidden" name="action" value="<?= htmlspecialchars($cle) ?>">
                <button type="submit" class="button">
                    <?= htmlspecialchars($operations[$cle]['label']) ?>
                </button>
            </form>

        <?php } ?>

    </div>

</section>


<?php

require_once __DIR__ . '/footer.php';

?>