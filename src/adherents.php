<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Adhérents - Flotte de Vélos';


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
// Consultation 6 :
// Liste des adhérents ayant emprunté au moins deux vélos différents au cours d'une même journée.
// ============================================================

$sqlAdherentsActifs = "
    select emprunt.*, station_arrive.nom as station_arrive_nom, station_arrive.coordones_gps as station_arrive_coordones_gps, station_arrive.capacite as station_arrive_capacite, station_arrive.id_adresse as station_arrive_id_adresse,station_depart.nom as station_depart_nom, station_depart.coordones_gps as station_depart_coordones_gps, station_depart.capacite as station_depart_capacite, station_depart.id_adresse as station_depart_id_adresse
    from emprunts emprunt inner join stations station_arrive on emprunt.id_station_arrive = station_arrive.id_station inner join stations station_depart on emprunt.id_station_depart = station_depart.id_station
    where emprunt.id_adherent = 1
";

$resultAdherentsActifs = executerRequete(
    $conn,
    $sqlAdherentsActifs
);


// ============================================================
// Liste complète des adhérents
// ============================================================

$sqlAdherents = "
    SELECT a.id_adherent,
           a.nom_adherent,
           a.prenom,
           a.dt_adhesion
    FROM adherents a
    ORDER BY a.id_adherent ASC
";

$resultAdherents = executerRequete(
    $conn,
    $sqlAdherents
);


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Adhérents</h1>

    <p>
        Consultation des adhérents et suivi de leur utilisation des vélos.
    </p>

</section>


<!-- Navigation dans la page -->

<section class="panel">

    <div class="actions">

        <a class="button" href="#tous">
            Tous les adhérents
        </a>

        <a class="button" href="#actifs">
            Adhérents ayant emprunté plusieurs vélos
        </a>

    </div>

</section>


<!-- ========================================================
     Consultation 6
     ======================================================== -->

<section class="panel" id="actifs">

    <h2>Adhérents ayant emprunté plusieurs vélos</h2>

    <p>
        Liste des adhérents ayant emprunté au moins deux vélos différents au cours d'une même journée.
    </p>

    <?php

    afficherTableau($resultAdherentsActifs, [
        'id_adherent' => 'ID',
        'nom_adherent' => 'Nom',
        'prenom' => 'Prénom',
        'dt_depart' => 'Date',
        'nombre_velos' => 'Nombre de vélos différents'
    ]);

    ?>

</section>


<!-- ========================================================
     Liste complète des adhérents
     ======================================================== -->

<section class="panel" id="tous">

    <h2>Liste complète des adhérents</h2>

    <?php if ($resultAdherents) { ?>

        <p>
            Nombre total d'adhérents :
            <?= pg_num_rows($resultAdherents) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultAdherents, [
        'id_adherent' => 'ID',
        'nom_adherent' => 'Nom',
        'prenom' => 'Prénom',
        'dt_adhesion' => "Date d'adhésion"
    ]);

    ?>

</section>

<?php

require_once __DIR__ . '/footer.php';

?>