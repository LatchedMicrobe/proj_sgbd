<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Maintenance - Flotte de Vélos';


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
// Consultation 8 :
// Liste des vélos actuellement en maintenance, avec les
// informations relatives à leur intervention en cours.
// Les triggers T5 et T6 mettent à jour l'état du vélo.
// Une intervention en cours possède une date de fin NULL.
// ============================================================

$sqlMaintenance = "
    SELECT v.id_velo,
           v.marque,
           v.modele,
           v.etat,
           h.dt_intervention,
           h.nature_intervention,
           h.duree_intervention
    FROM velos v
    JOIN historique_maintenances h
        ON h.id_velo = v.id_velo
    WHERE v.etat = 'en maintenance'
      AND h.dt_fin_intervention IS NULL
    ORDER BY v.id_velo ASC
";

$resultMaintenance = executerRequete(
    $conn,
    $sqlMaintenance
);


// ============================================================
// Historique complet des interventions
// ============================================================

$sqlHistorique = "
    SELECT h.id_maintenance,
           h.id_velo,
           v.marque,
           v.modele,
           h.dt_intervention,
           h.dt_fin_intervention,
           h.nature_intervention,
           h.duree_intervention,
           CASE
               WHEN h.dt_fin_intervention IS NULL THEN 'En cours'
               ELSE 'Terminée'
           END AS statut
    FROM historique_maintenances h
    JOIN velos v
        ON h.id_velo = v.id_velo
    ORDER BY h.dt_intervention DESC NULLS LAST,
             h.id_maintenance ASC
";

$resultHistorique = executerRequete(
    $conn,
    $sqlHistorique
);


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Maintenance</h1>

    <p>
        Suivi des vélos en maintenance
        et consultation de l'historique des interventions.
    </p>

</section>


<!-- Navigation dans la page -->

<section class="panel">

    <div class="actions">
        <a class="button" href="#en-maintenance">
            Vélos en maintenance
        </a>

        <a class="button" href="#historique">
            Historique des interventions
        </a>

    </div>

</section>


<!-- ========================================================
     Consultation 8
     ======================================================== -->

<section class="panel" id="en-maintenance">

    <h2>Vélos actuellement en maintenance</h2>
    <p>
        Liste des vélos actuellement en maintenance,
        avec les informations relatives à leur
        intervention en cours.
    </p>

    <?php

    afficherTableau($resultMaintenance, [
        'id_velo' => 'ID vélo',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'etat' => 'État',
        'dt_intervention' => "Date d'intervention",
        'nature_intervention' => "Nature de l'intervention",
        'duree_intervention' => 'Durée'
    ]);

    ?>

</section>

<!-- ========================================================
     Historique complet des interventions
     ======================================================== -->

<section class="panel" id="historique">

    <h2>Historique des interventions</h2>

    <p>
        Liste de toutes les interventions
        enregistrées dans la base de données.
    </p>

    <?php if ($resultHistorique) { ?>
        <p>
            Nombre total d'interventions :
            <?= pg_num_rows($resultHistorique) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultHistorique, [
        'id_maintenance' => 'ID intervention',
        'id_velo' => 'ID vélo',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'dt_intervention' => "Date d'intervention",
        'dt_fin_intervention' => "Date de fin d'intervention",
        'nature_intervention' => "Nature de l'intervention",
        'duree_intervention' => 'Durée',
        'statut' => 'Statut'
    ]);

    ?>

</section>
<?php

require_once __DIR__ . '/footer.php';

?>
