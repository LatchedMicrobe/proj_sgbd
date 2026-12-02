<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Stations - Flotte de Vélos';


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
// Liste des communes pour le formulaire
// ============================================================

$sqlCommunes = "
    SELECT DISTINCT a.commune
    FROM adresses a
    JOIN stations s ON s.id_adresse = a.id_adresse
    WHERE a.commune IS NOT NULL
    ORDER BY a.commune ASC
";

$resultCommunes = executerRequete($conn, $sqlCommunes);


// ============================================================
// Consultation 1 :
// Liste des stations situées dans une commune donnée,
// avec leur capacité, le nombre de vélos présents
// et le nombre de places disponibles.
// ============================================================

$commune = filter_input(INPUT_GET, 'commune', FILTER_UNSAFE_RAW);

$resultParCommune = null;
$communeInvalide = false;

if ($commune !== null) {

    if (!is_string($commune) ||
        trim($commune) === '' ||
        mb_strlen($commune) > 20) {

        $communeInvalide = true;

    } else {

        $sqlParCommune = "
            SELECT s.id_station, s.nom_station, s.capacite, COUNT(v.id_velo) AS nombre_velos, (s.capacite - COUNT(v.id_velo)) AS nombre_places_disponibles
            FROM stations s 
            JOIN adresses a ON s.id_adresse = a.id_adresse
            LEFT JOIN velos v ON s.id_station = v.id_station
            WHERE a.commune = $1
            GROUP BY s.id_station
            ";

        $resultParCommune = executerRequete(
            $conn,
            $sqlParCommune,
            [$commune]
        );
    }
}


// ============================================================
// Consultation 3 :
// Liste des stations disposant d'au moins deux vélos
// disponibles dont le niveau de batterie est supérieur à 50.
// ============================================================

$sqlStationsDisponibles = "
    SELECT s.*
    FROM stations s
    WHERE 2 <= (
        SELECT COUNT(v.id_velo)
        FROM velos v
        WHERE niveau_de_charge_baterie > 50 AND v.id_station = s.id_station AND v.etat = 'disponible'
        )
";

$resultStationsDisponibles = executerRequete(
    $conn,
    $sqlStationsDisponibles
);


// ============================================================
// Liste complète des stations
// ============================================================

$sqlStations = "
    SELECT s.id_station,
           s.nom_station,
           a.commune,
           a.adresse,
           s.capacite,
           COUNT(v.id_velo) AS nombre_velos,
           (s.capacite - COUNT(v.id_velo))
               AS nombre_places_disponibles
    FROM stations s
    JOIN adresses a
        ON s.id_adresse = a.id_adresse
    LEFT JOIN velos v
        ON s.id_station = v.id_station
    GROUP BY s.id_station, a.commune, a.adresse
    ORDER BY s.id_station ASC
";

$resultStations = executerRequete($conn, $sqlStations);


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Stations</h1>

    <p>
        Consultation des stations, de leur capacité
        et de la disponibilité des vélos.
    </p>

</section>


<!-- Navigation dans la page -->

<section class="panel">

    <div class="actions">

        <a class="button" href="#toutes">
            Toutes les stations
        </a>

        <a class="button" href="#commune">
            Stations par commune
        </a>

        <a class="button" href="#disponibles">
            Stations avec vélos disponibles
        </a>

    </div>

</section>


<!-- ========================================================
     Consultation 1
     ======================================================== -->

<section class="panel" id="commune">

    <h2>Stations par commune</h2>

    <p>
        Liste des stations situées dans une commune donnée,
        avec leur capacité, le nombre de vélos présents
        et le nombre de places disponibles.
    </p>

    <form method="GET"
      action="stations.php#commune"
      class="filter-form">

        <label for="commune-select">
            Sélectionner une commune :
        </label>

        <select name="commune"
                id="commune-select"
                required>

            <option value="">
                Choisir une commune
            </option>

            <?php

            if ($resultCommunes) {

                while ($ligne = pg_fetch_assoc($resultCommunes)) {

            ?>

                <option
                    value="<?= htmlspecialchars($ligne['commune']) ?>"
                    <?= $commune === $ligne['commune']
                        ? 'selected'
                        : '' ?>
                >
                    <?= htmlspecialchars($ligne['commune']) ?>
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

    if ($communeInvalide) {

        echo '<p class="empty-message">
                Commune invalide.
              </p>';

    } elseif ($resultParCommune !== null) {

        afficherTableau($resultParCommune, [
            'id_station' => 'ID',
            'nom_station' => 'Nom de la station',
            'capacite' => 'Capacité',
            'nombre_velos' => 'Vélos présents',
            'nombre_places_disponibles' => 'Places disponibles'
        ]);

    }

    ?>

</section>


<!-- ========================================================
     Consultation 3
     ======================================================== -->

<section class="panel" id="disponibles">

    <h2>Stations avec vélos disponibles</h2>

    <p>
        Liste des stations disposant d'au moins deux vélos
        disponibles dont le niveau de batterie est supérieur
        à 50%.
    </p>

    <?php

    afficherTableau($resultStationsDisponibles, [
        'id_station' => 'ID',
        'nom_station' => 'Nom de la station',
        'capacite' => 'Capacité',
        'id_adresse' => 'ID adresse'
    ]);

    ?>

</section>


<!-- ========================================================
     Liste complète des stations
     ======================================================== -->

<section class="panel" id="toutes">

    <h2>Liste complète des stations</h2>

    <?php if ($resultStations) { ?>

        <p>
            Nombre total de stations :
            <?= pg_num_rows($resultStations) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultStations, [
        'id_station' => 'ID',
        'nom_station' => 'Nom de la station',
        'commune' => 'Commune',
        'adresse' => 'Adresse',
        'capacite' => 'Capacité',
        'nombre_velos' => 'Vélos présents',
        'nombre_places_disponibles' => 'Places disponibles'
    ]);

    ?>

</section>

<?php

require_once __DIR__ . '/footer.php';

?>