<?php

$pageTitle = $pageTitle ?? 'Flotte de Vélos';
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$pages = [
    'index.php' => 'Accueil',
    'velos.php' => 'Vélos',
    'stations.php' => 'Stations',
    'adherents.php' => 'Adhérents',
    'emprunts.php' => 'Emprunts',
    'maintenances.php' => 'Maintenance',
    'statistiques.php' => 'Statistiques',
    'gestion.php' => 'Gestion des données',
    'update.php' => 'Opérations'
];

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <div class="layout">

        <aside class="sidebar">

            <div class="logo">
                <h2>Flotte de Vélos</h2>
                <p>Gestion de la flotte</p>
            </div>

            <nav class="navigation">

                <?php foreach ($pages as $url => $label) { ?>

                    <a href="<?= $url ?>"
                       class="<?= $currentPage === $url
                           ? 'active' : '' ?>">

                        <?= htmlspecialchars($label) ?>

                    </a>

                <?php } ?>

            </nav>

        </aside>

        <main class="main-content">