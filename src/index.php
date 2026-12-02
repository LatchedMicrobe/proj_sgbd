<?php

require_once __DIR__ . '/connect_pg.php';

// Nombre total de vélos
$result = pg_query($conn,
    "SELECT COUNT(*) AS total FROM velos");

$nbVelos = pg_fetch_result($result, 0, 'total');


// Nombre total de stations
$result = pg_query($conn,
    "SELECT COUNT(*) AS total FROM stations");

$nbStations = pg_fetch_result($result, 0, 'total');


// Nombre de vélos avec une batterie supérieure à 50%
$result = pg_query($conn,
    "SELECT COUNT(*) AS total
     FROM velos
     WHERE niveau_de_charge_baterie > 50");

$nbVelosCharges = pg_fetch_result($result, 0, 'total');


// Nombre de vélos présents dans une station
$result = pg_query($conn,
    "SELECT COUNT(*) AS total
     FROM velos
     WHERE id_station IS NOT NULL");

$nbVelosStation = pg_fetch_result($result, 0, 'total');


$pageTitle = 'Accueil - Flotte de Vélos';

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Tableau de bord</h1>

    <p>Bienvenue sur la plateforme de gestion de la flotte de vélos électriques.</p>

</section>

<section class="dashboard">

    <div class="stat-card">
        <h3>Nombre de vélos</h3>

        <span class="stat-value">
            <?= $nbVelos ?>
        </span>

        <p>Vélos enregistrés</p>
    </div>

    <div class="stat-card">
        <h3>Nombre de stations</h3>

        <span class="stat-value">
            <?= $nbStations ?>
        </span>

        <p>Stations enregistrées</p>
    </div>

    <div class="stat-card">
        <h3>Batterie supérieure à 50%</h3>

        <span class="stat-value">
            <?= $nbVelosCharges ?>
        </span>

        <p>Vélos suffisamment chargés</p>
    </div>

    <div class="stat-card">
        <h3>Vélos en station</h3>

        <span class="stat-value">
            <?= $nbVelosStation ?>
        </span>

        <p>Vélos associés à une station</p>
    </div>

</section>

<section class="panel">

    <h2>Actions rapides</h2>

    <div class="actions">

        <a class="button" href="velos.php">
            Consulter les vélos
        </a>

        <a class="button" href="stations.php">
            Consulter les stations
        </a>

        <a class="button" href="statistiques.php">
            Voir les statistiques
        </a>

    </div>

</section>

<section class="panel">

    <h2>À propos du projet</h2>

    <p>
        Cette application permet de consulter, gérer et analyser les données relatives à une flotte de vélos électriques.
    </p>

    <div class="connection-status">
        Connexion à la base de données réussie.
    </div>

</section>

<?php

require_once __DIR__ . '/footer.php';

?>