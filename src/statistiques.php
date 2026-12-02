<?php

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Statistiques - Flotte de Vélos';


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
// Statistique 1 :
// Utilisation des vélos : pour chaque vélo, le nombre total d'emprunts et le nombre d'adhérents distincts l'ayant utilisé au cours des trente derniers jours.
// ============================================================

$sqlUtilisation = "
    SELECT B.*,
       COUNT(id_emprunt) AS numero_total_emprunts,
       COUNT(DISTINCT E.id_adherent) AS numero_adherents
    FROM velos B LEFT JOIN emprunts E
    ON B.id_velo = E.id_velo
    WHERE E.dt_depart BETWEEN CURRENT_DATE - 30 AND CURRENT_DATE
    GROUP BY B.id_velo
";

$resultUtilisation = executerRequete(
    $conn,
    $sqlUtilisation
);


// ============================================================
// Statistique 2 :
// Distances parcourues : pour chaque vélo, la distance totale et la distance moyenne parcourues au cours d'une semaine donnée.
// ============================================================

$dateSemaine = filter_input(
    INPUT_GET,
    'date_semaine',
    FILTER_UNSAFE_RAW
);

$resultDistances = null;
$dateInvalide = false;

$dateDebut = null;
$dateFin = null;

if ($dateSemaine !== null) {

    $date = is_string($dateSemaine)
        ? DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dateSemaine
          )
        : false;

    if (!$date || $date->format('Y-m-d') !== $dateSemaine) {

        $dateInvalide = true;

    } else {

        $dateDebut = $date
            ->modify('monday this week')
            ->format('Y-m-d');

        $dateFin = $date
            ->modify('sunday this week')
            ->format('Y-m-d');

        $sqlDistances = "
            SELECT B.id_velo,
                   B.marque,
                   B.modele,
                   COALESCE(
                       SUM(E.distance_parcourue), 0
                   ) AS distance_totale,
                   ROUND(
                       AVG(E.distance_parcourue), 2
                   ) AS distance_moyenne
            FROM velos B
            LEFT JOIN emprunts E
                ON B.id_velo = E.id_velo
                AND E.dt_depart BETWEEN $1::date
                                    AND $2::date
            GROUP BY B.id_velo
            ORDER BY B.id_velo ASC
        ";

        $resultDistances = executerRequete(
            $conn,
            $sqlDistances,
            [$dateDebut, $dateFin]
        );
    }
}


// ============================================================
// Statistique 3 :
// Vélos fortement utilisés : liste des vélos ayant effectué au moins dix trajets au cours des trente derniers jours, classés par nombre décroissant de trajets.
// ============================================================

$sqlVelosUtilises = "
    SELECT B.*,
           COUNT(E.id_emprunt) AS numero_trajets
    FROM velos B JOIN emprunts E
    ON B.id_velo = E.id_velo
    WHERE E.dt_depart BETWEEN CURRENT_DATE - 30 AND CURRENT_DATE
    GROUP BY B.id_velo
    HAVING COUNT(E.id_emprunt) >= 10
    ORDER BY numero_trajets DESC
";

$resultVelosUtilises = executerRequete(
    $conn,
    $sqlVelosUtilises
);


// ============================================================
// Statistique 4 :
// Fréquentation des stations : pour chaque station,
// le nombre de départs et d'arrivées au cours d'un mois donné.
// ============================================================

// TODO : Récupérer et valider le mois sélectionné.

// TODO : Implémenter la requête SQL.

// TODO : Exécuter la requête avec les paramètres.


// ============================================================
// Statistique 5 :
// Statistiques de maintenance : pour chaque vélo ayant fait
// l'objet d'au moins une intervention au cours de l'année
// écoulée, le nombre d'interventions et la durée totale
// d'indisponibilité.
// ============================================================

// TODO : Implémenter la requête SQL.

// TODO : Exécuter la requête.


// ============================================================
// Statistique 6 :
// Classement des stations : pour chaque commune, les trois
// stations ayant enregistré le plus grand nombre de départs
// au cours des trente derniers jours, avec leur nombre
// de départs respectif.
// ============================================================

// TODO : Implémenter la requête SQL.

// TODO : Exécuter la requête.


// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Statistiques</h1>

    <p>
        Analyse de l'utilisation des vélos, des distances parcourues, de la fréquentation des stations et de la maintenance.
    </p>

</section>


<!-- ========================================================
     Navigation dans la page
     ======================================================== -->

<section class="panel">

    <div class="actions">

        <a class="button" href="#utilisation">
            Utilisation des vélos
        </a>

        <a class="button" href="#distances">
            Distances parcourues
        </a>

        <a class="button" href="#velos-utilises">
            Vélos fortement utilisés
        </a>

        <a class="button" href="#frequentation">
            Fréquentation des stations
        </a>

        <a class="button" href="#maintenance">
            Statistiques de maintenance
        </a>

        <a class="button" href="#classement">
            Classement des stations
        </a>

    </div>

</section>


<!-- ========================================================
     Statistique 1
     ======================================================== -->

<section class="panel" id="utilisation">

    <h2>Utilisation des vélos</h2>

    <p>
        Pour chaque vélo, le nombre total d'emprunts et le nombre d'adhérents distincts l'ayant utilisé au cours des trente derniers jours.
    </p>

    <?php

    afficherTableau($resultUtilisation, [
        'id_velo' => 'ID vélo',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'numero_total_emprunts' => "Nombre d'emprunts",
        'numero_adherents' => 'Adhérents distincts'
    ]);

    ?>

</section>


<!-- ========================================================
     Statistique 2
     ======================================================== -->

<section class="panel" id="distances">

    <h2>Distances parcourues</h2>

    <p>
        Pour chaque vélo, la distance totale et la distance moyenne parcourues au cours d'une semaine donnée.
    </p>

    <form method="GET"
          action="statistiques.php#distances"
          class="filter-form">

        <label for="date_semaine">
            Sélectionner un jour de la semaine :
        </label>

        <input
            type="date"
            name="date_semaine"
            id="date_semaine"
            value="<?= htmlspecialchars(
                is_string($dateSemaine)
                    ? $dateSemaine
                    : ''
            ) ?>"
            required
        >

        <button type="submit" class="button">
            Rechercher
        </button>

    </form>

    <?php

    if ($dateInvalide) {

        echo '<p class="empty-message">
                Date invalide.
              </p>';

    } elseif ($resultDistances !== null) {

    ?>

        <p>
            Semaine du
            <?= htmlspecialchars($dateDebut) ?>
            au
            <?= htmlspecialchars($dateFin) ?>
        </p>

        <?php

        afficherTableau($resultDistances, [
            'id_velo' => 'ID vélo',
            'marque' => 'Marque',
            'modele' => 'Modèle',
            'distance_totale' => 'Distance totale',
            'distance_moyenne' => 'Distance moyenne'
        ]);

        ?>

    <?php } ?>

</section>


<!-- ========================================================
     Statistique 3
     ======================================================== -->

<section class="panel" id="velos-utilises">

    <h2>Vélos fortement utilisés</h2>

    <p>
        Liste des vélos ayant effectué au moins dix trajets au cours des trente derniers jours, classés par nombre décroissant de trajets.
    </p>

    <?php if ($resultVelosUtilises) { ?>

        <p>
            Nombre de vélos fortement utilisés :
            <?= pg_num_rows($resultVelosUtilises) ?>
        </p>

    <?php } ?>

    <?php

    afficherTableau($resultVelosUtilises, [
        'id_velo' => 'ID vélo',
        'marque' => 'Marque',
        'modele' => 'Modèle',
        'numero_trajets' => 'Nombre de trajets'
    ]);

    ?>

</section>


<!-- ========================================================
     Statistique 4
     ======================================================== -->

<section class="panel" id="frequentation">

    <h2>Fréquentation des stations</h2>

    <p>
        Pour chaque station, le nombre de départs
        et d'arrivées au cours d'un mois donné.
    </p>

    <!-- TODO : Ajouter le formulaire de sélection du mois -->

    <!-- TODO : Afficher les résultats de la requête -->

    <p class="pending-message">
        Fonctionnalité en cours de développement.
    </p>

</section>


<!-- ========================================================
     Statistique 5
     ======================================================== -->

<section class="panel" id="maintenance">

    <h2>Statistiques de maintenance</h2>

    <p>
        Pour chaque vélo ayant fait l'objet d'au moins une intervention au cours de l'année écoulée, le nombre d'interventions et la durée totale d'indisponibilité.
    </p>

    <!-- TODO : Afficher les résultats de la requête -->

    <p class="pending-message">
        Fonctionnalité en cours de développement.
    </p>

</section>


<!-- ========================================================
     Statistique 6
     ======================================================== -->

<section class="panel" id="classement">

    <h2>Classement des stations</h2>

    <p>
        Pour chaque commune, les trois stations ayant enregistré le plus grand nombre de départs au cours des trente derniers jours, avec leur nombre de départs respectif.
    </p>

    <!-- TODO : Afficher les résultats de la requête -->

    <p class="pending-message">
        Fonctionnalité en cours de développement.
    </p>

</section>


<?php

require_once __DIR__ . '/footer.php';

?>