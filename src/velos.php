<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Vélos - Flotte de Vélos';

// ============================================================
// Fonction d'exécution des requêtes
// ============================================================

function executerRequete($conn, $sql, $params = [])
{
    if (empty($params)) {
        $result = @pg_query($conn, $sql);
    } else {
        $result = @pg_query_params($conn, $sql, $params);
    }

    if (!$result) {
        error_log(pg_last_error($conn));
    }

    return $result;
}


// ============================================================
// Fonction d'affichage des tableaux
// ============================================================

function afficherTableau($result, $colonnes)
{
    if (!$result) {
        echo '<p class="empty-message">
                Erreur lors de la requête.
              </p>';
        return;
    }

    if (pg_num_rows($result) === 0) {
        echo '<p class="empty-message">
                Aucun résultat trouvé.
              </p>';
        return;
    }

    echo '<div class="table-container">';
    echo '<table class="data-table">';
    echo '<thead><tr>';

    foreach ($colonnes as $titre) {
        echo '<th>' . htmlspecialchars($titre) . '</th>';
    }

    echo '</tr></thead>';
    echo '<tbody>';

    while ($ligne = pg_fetch_assoc($result)) {

        echo '<tr>';

        foreach ($colonnes as $champ => $titre) {
            echo '<td>';
            echo htmlspecialchars($ligne[$champ] ?? '—');
            echo '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}


// ============================================================
// Liste des stations pour le formulaire
// ============================================================

$sqlStations = "
    SELECT id_station, nom_station
    FROM stations
    ORDER BY id_station ASC
";

$resultStations = executerRequete($conn, $sqlStations);


// ============================================================
// Consultation 2 :
// Liste des vélos disponibles dans une station donnée, classés par niveau de charge décroissant.
// ============================================================

$idStation = filter_input(
    INPUT_GET,
    'id_station',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$resultDisponibles = null;

if ($idStation !== null && $idStation !== false) {

    $sqlDisponibles = "
        SELECT v.*
        FROM velos v
        WHERE v.id_station = $1
            AND v.etat = 'disponible'
        ORDER BY v.niveau_de_charge_baterie DESC
    ";

    $resultDisponibles = executerRequete(
        $conn,
        $sqlDisponibles,
        [$idStation]
    );
}


// ============================================================
// Consultation 4 :
// Liste des vélos actuellement en cours d'utilisation, avec leur station de départ et l'heure de début de l'emprunt.
// ============================================================

$sqlUtilisation = "
    select velos.id_velo, velos.marque, velos.modele, velos.dt_mise_en_service, velos.etat, emprunts.dt_depart, emprunts.id_station_depart, stations.nom_station, stations.coordones_gps, stations.capacite, stations.id_adresse 
    from emprunts natural join velos inner join stations on emprunts.id_station_depart = stations.id_station
    where velos.etat = 'en emprunt'
";

$resultUtilisation = executerRequete(
    $conn,
    $sqlUtilisation
);


// ============================================================
// Consultation 7 :
// Liste des vélos n'ayant jamais été empruntés.
// ============================================================

$sqlJamaisEmpruntes = "
    SELECT *
    FROM velos
    WHERE id_velo IN (
        SELECT id_velo
        FROM velos

        EXCEPT

        SELECT id_velo
        FROM emprunts
    )
    ORDER BY id_velo ASC
";


$resultJamaisEmpruntes = executerRequete(
    $conn,
    $sqlJamaisEmpruntes
);


// ============================================================
// Liste complète des vélos
// ============================================================

$sqlVelos = "
    SELECT v.*, s.nom_station
    FROM velos v
    LEFT JOIN stations s
        ON v.id_station = s.id_station
    ORDER BY v.id_velo
";

$resultVelos = executerRequete($conn, $sqlVelos);


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Vélos</h1>

    <p>
        Consultation et suivi des vélos de la flotte.
    </p>

</section>


<!-- Navigation dans la page -->

<section class="panel">

    <div class="actions">

        <a class="button" href="#tous">
            Tous les vélos
        </a>

        <a class="button" href="#disponibles">
            Vélos disponibles
        </a>

        <a class="button" href="#utilisation">
            Vélos en cours d'utilisation
        </a>

        <a class="button" href="#jamais-empruntes">
            Vélos jamais empruntés
        </a>

    </div>

</section>


<!-- ========================================================
     Consultation 2
     ======================================================== -->

<section class="panel" id="disponibles">

    <h2>Vélos disponibles par station</h2>

    <p>
        Liste des vélos disponibles dans une station donnée, classés par niveau de charge décroissant.
    </p>

    <form method="GET"
          action="velos.php#disponibles"
          class="filter-form">

        <label for="id_station">
            Sélectionner une station :
        </label>

        <select name="id_station"
                id="id_station"
                required>

            <option value="">
                Choisir une station
            </option>

            <?php

            if ($resultStations) {

                while ($station = pg_fetch_assoc($resultStations)) {

            ?>

                <option
                    value="<?= (int) $station['id_station'] ?>"
                    <?= $idStation === (int) $station['id_station']
                        ? 'selected'
                        : '' ?>
                >
                    <?= (int) $station['id_station'] ?> -
                    <?= htmlspecialchars($station['nom_station'] ?? '') ?>
                </option>

            <?php

                }

            }

            ?>

        </select>

        <button type="submit" class="button">
            Rechercher
        </button>

    </form>

    <?php

    if ($idStation === false) {

        echo '<p class="empty-message">
                Identifiant de station invalide.
              </p>';

    } elseif ($resultDisponibles !== null) {

        afficherTableau($resultDisponibles, [
            'id_velo' => 'ID',
            'marque' => 'Marque',
            'modele' => 'Modèle',
            'etat' => 'État',
            'niveau_de_charge_baterie' => 'Batterie (%)',
            'id_station' => 'Station'
        ]);

    }

    ?>

</section>


<!-- ========================================================
     Consultation 4
     ======================================================== -->

<section class="panel" id="utilisation">

    <h2>Vélos en cours d'utilisation</h2>

    <p>
        Liste des vélos actuellement empruntés, avec leur station de départ et l'heure de début de l'emprunt.
    </p>

    <?php

    afficherTableau($resultUtilisation, [
        'id_velo' => 'ID',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'etat' => 'État',
        'station_depart' => 'Station de départ',
        'dt_depart' => 'Date de départ',
        'temps_depart' => 'Heure de départ'
    ]);

    ?>

</section>


<!-- ========================================================
     Consultation 7
     ======================================================== -->

<section class="panel" id="jamais-empruntes">

    <h2>Vélos jamais empruntés</h2>

    <p>
        Liste des vélos n'ayant jamais été empruntés.
    </p>

    <?php

    afficherTableau($resultJamaisEmpruntes, [
        'id_velo' => 'ID',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'dt_mise_en_service' => 'Mise en service',
        'etat' => 'État',
        'niveau_de_charge_baterie' => 'Batterie (%)'
    ]);

    ?>

</section>


<!-- ========================================================
     Liste complète des vélos
     ======================================================== -->

<section class="panel" id="tous">

    <h2>Liste complète des vélos</h2>

    <?php if ($resultVelos) { ?>

        <p>
            Nombre total de vélos :
            <?= pg_num_rows($resultVelos) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultVelos, [
        'id_velo' => 'ID',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'dt_mise_en_service' => 'Mise en service',
        'etat' => 'État',
        'niveau_de_charge_baterie' => 'Batterie (%)',
        'nom_station' => 'Station'
    ]);

    ?>

</section>

<?php

require_once __DIR__ . '/footer.php';

?>