<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Emprunts - Flotte de Vélos';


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
// Liste des adhérents pour le formulaire
// ============================================================

$sqlAdherents = "
    SELECT id_adherent,
           nom_adherent,
           prenom
    FROM adherents
    ORDER BY id_adherent ASC
";

$resultAdherents = executerRequete(
    $conn,
    $sqlAdherents
);


// ============================================================
// Consultation 5 :
// Historique des emprunts d'un adhérent, avec les stations de départ et d'arrivée, les dates et les distances parcourues.
// ============================================================

$idAdherent = filter_input(
    INPUT_GET,
    'id_adherent',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$resultHistorique = null;

if ($idAdherent !== null && $idAdherent !== false) {

    $sqlHistorique = "
        SELECT e.*,
               sd.nom_station AS station_depart_nom,
               sa.nom_station AS station_arrive_nom
        FROM emprunts e
        JOIN stations sd
            ON e.id_station_depart = sd.id_station
        LEFT JOIN stations sa
            ON e.id_station_arrive = sa.id_station
        WHERE e.id_adherent = $1
        ORDER BY e.dt_depart DESC,
                 e.temps_depart DESC NULLS LAST
    ";

    $resultHistorique = executerRequete(
        $conn,
        $sqlHistorique,
        [$idAdherent]
    );
}


// ============================================================
// Liste des emprunts en cours
// ============================================================

$sqlEmpruntsEnCours = "
    SELECT e.id_emprunt,
           e.id_velo,
           e.id_adherent,
           a.nom_adherent,
           a.prenom,
           sd.nom_station AS station_depart_nom,
           e.dt_depart,
           e.temps_depart
    FROM emprunts e
    JOIN adherents a
        ON e.id_adherent = a.id_adherent
    JOIN stations sd
        ON e.id_station_depart = sd.id_station
    WHERE e.dt_arrive IS NULL
    ORDER BY e.dt_depart DESC,
             e.temps_depart DESC NULLS LAST
";

$resultEmpruntsEnCours = executerRequete(
    $conn,
    $sqlEmpruntsEnCours
);


// ============================================================
// Liste complète des emprunts
// ============================================================

$sqlEmprunts = "
    SELECT e.*,
           sd.nom_station AS station_depart_nom,
           sa.nom_station AS station_arrive_nom,
           CASE
               WHEN e.dt_arrive IS NULL THEN 'En cours'
               ELSE 'Terminé'
           END AS statut
    FROM emprunts e
    JOIN stations sd
        ON e.id_station_depart = sd.id_station
    LEFT JOIN stations sa
        ON e.id_station_arrive = sa.id_station
    ORDER BY e.id_emprunt ASC
";

$resultEmprunts = executerRequete(
    $conn,
    $sqlEmprunts
);


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Emprunts</h1>

    <p>
        Consultation de l'historique des emprunts
        et suivi des trajets en cours.
    </p>

</section>


<!-- Navigation dans la page -->

<section class="panel">

    <div class="actions">

        <a class="button" href="#tous">
            Tous les emprunts
        </a>

        <a class="button" href="#historique">
            Historique par adhérent
        </a>

        <a class="button" href="#en-cours">
            Emprunts en cours
        </a>

    </div>

</section>


<!-- ========================================================
     Consultation 5
     ======================================================== -->

<section class="panel" id="historique">

    <h2>Historique des emprunts d'un adhérent</h2>

    <p>
        Consultez les emprunts d'un adhérent,
        avec les stations de départ et d'arrivée,
        les dates, les heures et les distances parcourues.
    </p>

    <form method="GET"
          action="emprunts.php#historique"
          class="filter-form">

        <label for="id_adherent">
            Sélectionner un adhérent :
        </label>

        <select name="id_adherent"
                id="id_adherent"
                required>

            <option value="">
                Choisir un adhérent
            </option>

            <?php

            if ($resultAdherents) {

                while (
                    $adherent = pg_fetch_assoc($resultAdherents)
                ) {

            ?>

                <option
                    value="<?= (int) $adherent['id_adherent'] ?>"

                    <?= $idAdherent === (int) $adherent['id_adherent']
                        ? 'selected'
                        : '' ?>
                >

                    <?= (int) $adherent['id_adherent'] ?> -

                    <?= htmlspecialchars(
                        $adherent['prenom'] ?? ''
                    ) ?>

                    <?= htmlspecialchars(
                        $adherent['nom_adherent'] ?? ''
                    ) ?>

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

    if ($idAdherent === false) {

        echo '<p class="empty-message">
                Identifiant d\'adhérent invalide.
              </p>';

    } elseif ($resultHistorique !== null) {

        afficherTableau($resultHistorique, [
            'id_emprunt' => 'ID emprunt',
            'id_velo' => 'ID vélo',
            'station_depart_nom' => 'Station de départ',
            'station_arrive_nom' => "Station d'arrivée",
            'dt_depart' => 'Date de départ',
            'temps_depart' => 'Heure de départ',
            'dt_arrive' => "Date d'arrivée",
            'temps_arrive' => "Heure d'arrivée",
            'distance_parcourue' => 'Distance'
        ]);

    }

    ?>

</section>


<!-- ========================================================
     Emprunts en cours
     ======================================================== -->

<section class="panel" id="en-cours">

    <h2>Emprunts en cours</h2>

    <p>
        Liste des emprunts qui ne sont pas encore terminés.
    </p>

    <?php if ($resultEmpruntsEnCours) { ?>

        <p>
            Nombre d'emprunts en cours :
            <?= pg_num_rows($resultEmpruntsEnCours) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultEmpruntsEnCours, [
        'id_emprunt' => 'ID emprunt',
        'id_velo' => 'ID vélo',
        'id_adherent' => 'ID adhérent',
        'nom_adherent' => 'Nom',
        'prenom' => 'Prénom',
        'station_depart_nom' => 'Station de départ',
        'dt_depart' => 'Date de départ',
        'temps_depart' => 'Heure de départ'
    ]);

    ?>

</section>


<!-- ========================================================
     Liste complète des emprunts
     ======================================================== -->

<section class="panel" id="tous">

    <h2>Liste complète des emprunts</h2>

    <?php if ($resultEmprunts) { ?>

        <p>
            Nombre total d'emprunts :
            <?= pg_num_rows($resultEmprunts) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultEmprunts, [
        'id_emprunt' => 'ID emprunt',
        'id_velo' => 'ID vélo',
        'id_adherent' => 'ID adhérent',
        'station_depart_nom' => 'Station de départ',
        'station_arrive_nom' => "Station d'arrivée",
        'dt_depart' => 'Date de départ',
        'temps_depart' => 'Heure de départ',
        'dt_arrive' => "Date d'arrivée",
        'temps_arrive' => "Heure d'arrivée",
        'distance_parcourue' => 'Distance',
        'statut' => 'Statut'
    ]);

    ?>

</section>

<?php

require_once __DIR__ . '/footer.php';

?>