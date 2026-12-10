<?php

// ============================================================
// Protection de la page de gestion
// ============================================================

$local = PHP_SAPI === 'cli-server'
    && in_array(
        $_SERVER['REMOTE_ADDR'] ?? '',
        ['127.0.0.1', '::1'],
        true
    );

if (!$local) {

    $passwordHash = getenv('GESTION_PASSWORD_HASH');
    if (!$passwordHash) {
        $hashPath = __DIR__ . '/../../gestion_password.hash';

        if (is_readable($hashPath)) {
            $passwordHash = trim(file_get_contents($hashPath));
        }
    }

    if (!$passwordHash) {
        http_response_code(403);
        exit('Accès à la gestion non configuré.');
    }

    if (empty($_SERVER['HTTPS']) ||
        $_SERVER['HTTPS'] === 'off') {

        http_response_code(403);
        exit('Connexion HTTPS obligatoire.');
    }

    if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'admin' ||
        !password_verify(
            $_SERVER['PHP_AUTH_PW'] ?? '',
            $passwordHash
        )) {

        header('WWW-Authenticate: Basic realm="Gestion"');
        http_response_code(401);
        exit('Authentification requise.');
    }
}

session_start([
    'cookie_httponly' => true,
    'cookie_secure' => !$local,
    'cookie_samesite' => 'Strict',
    'use_strict_mode' => true
]);

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/connect_pg.php';

$pageTitle = 'Gestion des données - Flotte de Vélos';

// ============================================================
// Configuration des tables et des champs
// ============================================================

// Structure :
// [libellé, type, obligatoire]

$tables = [

    'velos' => [
        'label' => 'Vélos',
        'pk' => 'id_velo',
        'fields' => [
            'marque' =>
                ['Marque', 'text', false],
            'modele' =>
                ['Modèle', 'text', false],
            'dt_mise_en_service' =>
                ['Date de mise en service', 'date', false],
            'etat' =>
                ['État', 'etat', false],
            'niveau_de_charge_baterie' =>
                ['Batterie (%)', 'batterie', false],
            'id_station' =>
                ['Station', 'stations', false]
        ]
    ],

    'stations' => [
        'label' => 'Stations',
        'pk' => 'id_station',
        'fields' => [
            'nom_station' =>
                ['Nom de la station', 'text', false],
            'coordones_gps' =>
                ['Coordonnées GPS', 'gps', false],
            'capacite' =>
                ['Capacité', 'integer', false],
            'id_adresse' =>
                ['Adresse', 'adresses', true]
        ]
    ],

    'adherents' => [
        'label' => 'Adhérents',
        'pk' => 'id_adherent',
        'fields' => [
            'nom_adherent' =>
                ['Nom', 'text', false],
            'prenom' =>
                ['Prénom', 'text', false],
            'email' =>
                ['Email', 'email', false],
            'numero_tel' =>
                ['Téléphone', 'text', false],
            'dt_adhesion' =>
                ["Date d'adhésion", 'date', false],
            'id_adresse' =>
                ['Adresse', 'adresses', true]
        ]
    ],

    'emprunts' => [
        'label' => 'Emprunts',
        'pk' => 'id_emprunt',
        'fields' => [
            'dt_depart' =>
                ['Date de départ', 'date', true],
            'dt_arrive' =>
                ["Date d'arrivée", 'date', false],
            'temps_depart' =>
                ['Heure de départ', 'time', false],
            'temps_arrive' =>
                ["Heure d'arrivée", 'time', false],
            'distance_parcourue' =>
                ['Distance parcourue', 'decimal', false],
            'id_velo' =>
                ['Vélo', 'velos', true],
            'id_station_depart' =>
                ['Station de départ', 'stations', true],
            'id_station_arrive' =>
                ["Station d'arrivée", 'stations', false],
            'id_adherent' =>
                ['Adhérent', 'adherents', true]
        ]
    ],

    'historique_maintenances' => [
        'label' => 'Maintenance',
        'pk' => 'id_maintenance',
        'fields' => [
            'dt_intervention' =>
                ["Date d'intervention", 'date', false],

            'dt_fin_intervention' =>
                ["Date de fin d'intervention", 'date', false],

            'nature_intervention' =>
                ['Nature', 'text', false],

            'duree_intervention' =>
                ['Durée', 'integer', false],

            'id_velo' =>
                ['Vélo', 'velos', true]
        ]
    ],

    'adresses' => [
        'label' => 'Adresses',
        'pk' => 'id_adresse',
        'fields' => [
            'adresse' =>
                ['Adresse', 'text', false],
            'commune' =>
                ['Commune', 'text', false]
        ]
    ]

];

// ============================================================
// États autorisés par la contrainte chk_velo
// ============================================================

$etats = [
    'disponible',
    'en emprunt',
    'en maintenance',
    'en panne'
];

// ============================================================
// Fonctions utilitaires
// ============================================================

function h($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function executerRequete($conn, $sql, $params = [])
{
    try {

        $result = empty($params)
            ? @pg_query($conn, $sql)
            : @pg_query_params($conn, $sql, $params);

        if (!$result) {
            error_log(pg_last_error($conn));
        }

        return $result;

    } catch (Throwable $e) {

        error_log($e->getMessage());

        return false;
    }
}

// ============================================================
// Validation des champs
// ============================================================

function validerChamp($value, $champ, $tables, $etats)
{
    [$label, $type, $required] = $champ;

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            "$label : valeur invalide."
        );
    }

    $value = trim($value);

    if ($value === '') {

        if ($required) {
            throw new InvalidArgumentException(
                "$label : champ obligatoire."
            );
        }

        return null;
    }

// Clés étrangères

    if (isset($tables[$type])) {

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($id === false) {
            throw new InvalidArgumentException(
                "$label : identifiant invalide."
            );
        }

        return $id;
    }

    switch ($type) {

        case 'text':
        case 'email':

            if (preg_match_all('/./us', $value) > 20) {
                throw new InvalidArgumentException(
                    "$label : maximum 20 caractères."
                );
            }

            if ($type === 'email' &&
                !filter_var($value, FILTER_VALIDATE_EMAIL)) {

                throw new InvalidArgumentException(
                    'Adresse email invalide.'
                );
            }

            break;

        case 'integer':
        case 'batterie':

            $nombre = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0,
                        'max_range' => 2147483647
                    ]
                ]
            );

            if ($nombre === false) {
                throw new InvalidArgumentException(
                    "$label : entier positif ou nul attendu."
                );
            }

            if ($type === 'batterie' && $nombre > 100) {
                throw new InvalidArgumentException(
                    'La batterie doit être comprise entre 0 et 100.'
                );
            }

            return $nombre;

        case 'decimal':

// NUMERIC(3,2) : maximum 9.99

            if (!preg_match('/^\d(?:\.\d{1,2})?$/D', $value)) {
                throw new InvalidArgumentException(
                    "$label : nombre compris entre 0 et 9.99."
                );
            }

            return $value;

        case 'date':

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $value
            );

            if (!$date ||
                $date->format('Y-m-d') !== $value ||
                (int) $date->format('Y') < 1) {

                throw new InvalidArgumentException(
                    "$label : date invalide."
                );
            }

            break;

        case 'time':

            if (!preg_match(
                '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d{1,6})?)?$/D',
                $value
            )) {

                throw new InvalidArgumentException(
                    "$label : heure invalide."
                );
            }

            break;

        case 'etat':

            if (!in_array($value, $etats, true)) {
                throw new InvalidArgumentException(
                    'État du vélo invalide.'
                );
            }

            break;

        case 'gps':

// Format : POINT(longitude latitude)

            if (!preg_match(
                '/^POINT\s*\(\s*(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s*\)$/iD',
                $value,
                $coords
            )) {

                throw new InvalidArgumentException(
                    'Format GPS attendu : POINT(longitude latitude).'
                );
            }

            $longitude = (float) $coords[1];
            $latitude = (float) $coords[2];

            if ($longitude < -180 || $longitude > 180 ||
                $latitude < -90 || $latitude > 90) {

                throw new InvalidArgumentException(
                    'Coordonnées GPS invalides.'
                );
            }

            return 'POINT(' . $coords[1] . ' '
                            . $coords[2] . ')';
    }

    return $value;
}

// ============================================================
// Sélection de la table
// ============================================================

$table = $_GET['table'] ?? 'velos';

if (!is_string($table) || !isset($tables[$table])) {
    $table = 'velos';
}

$config = $tables[$table];

$pk = $config['pk'];
$fields = $config['fields'];

$message = $_SESSION['gestion_message'] ?? '';
unset($_SESSION['gestion_message']);

$erreur = '';

// ============================================================
// Ajout rapide d'une adresse
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'ajouter_adresse') {

    header('Content-Type: application/json; charset=UTF-8');

    try {

        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)) {

            throw new InvalidArgumentException(
                'Formulaire invalide.'
            );
        }

        $adresse = validerChamp(
            $_POST['adresse'] ?? '',
            ['Adresse', 'text', true],
            $tables,
            $etats
        );

        $commune = validerChamp(
            $_POST['commune'] ?? '',
            ['Commune', 'text', true],
            $tables,
            $etats
        );

        $sql = "
            INSERT INTO adresses (adresse, commune)
            VALUES ($1, $2)
            RETURNING id_adresse, adresse, commune
        ";

        $result = executerRequete(
            $conn,
            $sql,
            [$adresse, $commune]
        );

        if (!$result) {

            throw new RuntimeException(
                "Impossible d'ajouter l'adresse."
            );
        }

        $nouvelleAdresse = pg_fetch_assoc($result);

        echo json_encode([
            'success' => true,
            'adresse' => $nouvelleAdresse
        ]);

    } catch (InvalidArgumentException | RuntimeException $e) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }

    exit;
}

// ============================================================
// Traitement des formulaires : INSERT, UPDATE, DELETE
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $transaction = false;

    try {

        $token = $_POST['csrf_token'] ?? '';

        if (!is_string($token) ||
            !hash_equals($_SESSION['csrf_token'], $token)) {

            throw new InvalidArgumentException(
                'Formulaire invalide.'
            );
        }

        $action = $_POST['action'] ?? '';

        if (!in_array(
            $action,
            ['insert', 'update', 'delete'],
            true
        )) {

            throw new InvalidArgumentException(
                'Action invalide.'
            );
        }

        $id = filter_input(
            INPUT_POST,
            'id',
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]
            ]
        );

        if ($action !== 'insert' &&
            ($id === false || $id === null)) {

            throw new InvalidArgumentException(
                'Identifiant invalide.'
            );
        }

// ====================================================
// Protection des opérations non couvertes par les triggers
// ====================================================

        $champFin = null;
        $ancien = null;

        if ($table === 'emprunts') {
            $champFin = 'dt_arrive';
        } elseif ($table === 'historique_maintenances') {
            $champFin = 'dt_fin_intervention';
        }

        if ($champFin !== null && $action !== 'insert') {

            // Verrouiller l'enregistrement pendant sa modification.
            if (!executerRequete($conn, 'BEGIN')) {
                throw new RuntimeException(
                    'Impossible de démarrer la transaction.'
                );
            }

            $transaction = true;

            $sqlAncien = "SELECT id_velo, $champFin
                          FROM $table
                          WHERE $pk = $1
                          FOR UPDATE";

            $resultAncien = executerRequete(
                $conn,
                $sqlAncien,
                [$id]
            );

            if (!$resultAncien) {
                throw new RuntimeException(
                    'Impossible de lire cet enregistrement.'
                );
            }

            $ancien = pg_fetch_assoc($resultAncien);

            if (!$ancien) {
                throw new RuntimeException(
                    'Enregistrement introuvable.'
                );
            }

            if ($action === 'delete' &&
                $ancien[$champFin] === null) {

                throw new InvalidArgumentException(
                    "Terminez l'opération avant de la supprimer."
                );
            }
        }

// ====================================================
// DELETE
// ====================================================

        if ($action === 'delete') {

            $sql = "DELETE FROM $table
                    WHERE $pk = $1";

            $result = executerRequete(
                $conn,
                $sql,
                [$id]
            );

            $message = 'Enregistrement supprimé avec succès.';

        } else {

            $colonnes = [];
            $params = [];
            $placeholders = [];
            $assignations = [];

            $i = 1;

            foreach ($fields as $nom => $champ) {

                $value = validerChamp(
                    $_POST[$nom] ?? '',
                    $champ,
                    $tables,
                    $etats
                );

                $colonnes[] = $nom;
                $params[] = $value;

                $placeholder = '$' . $i;

                if ($champ[1] === 'gps') {

                    $placeholder =
                        "ST_GeogFromText('SRID=4326;' || "
                        . $placeholder . "::text)";
                }

                $placeholders[] = $placeholder;

                $assignations[] =
                    $nom . ' = ' . $placeholder;

                $i++;
            }

// Validation supplémentaire des emprunts

            if ($table === 'emprunts') {

                $depart = $params[
                    array_search('dt_depart', $colonnes)
                ];

                $arrive = $params[
                    array_search('dt_arrive', $colonnes)
                ];

                if ($arrive !== null && $arrive < $depart) {

                    throw new InvalidArgumentException(
                        "La date d'arrivée précède le départ."
                    );
                }

                $heureDepart = $params[
                    array_search('temps_depart', $colonnes)
                ];

                $heureArrive = $params[
                    array_search('temps_arrive', $colonnes)
                ];

                if ($arrive === $depart &&
                    $heureDepart !== null &&
                    $heureArrive !== null &&
                    strtotime($heureArrive) < strtotime($heureDepart)) {

                    throw new InvalidArgumentException(
                        "L'heure d'arrivée précède le départ."
                    );
                }
            }

// Validation supplémentaire des maintenances

            if ($table === 'historique_maintenances') {

                $debut = $params[
                    array_search('dt_intervention', $colonnes)
                ];

                $fin = $params[
                    array_search('dt_fin_intervention', $colonnes)
                ];

                if ($fin !== null &&
                    ($debut === null || $fin < $debut)) {

                    throw new InvalidArgumentException(
                        "La date de fin doit être postérieure ou égale à la date d'intervention."
                    );
                }
            }

// Validation des opérations non couvertes par les triggers

            if ($champFin !== null) {

                $fin = $params[
                    array_search($champFin, $colonnes)
                ];

                $velo = $params[
                    array_search('id_velo', $colonnes)
                ];

                if ($action === 'insert' && $fin !== null) {

                    throw new InvalidArgumentException(
                        'Laissez la date de fin vide à la création. '
                        . 'Modifiez ensuite le dossier pour le terminer.'
                    );
                }

                if ($action === 'update') {

                    if ((int) $ancien['id_velo'] !== (int) $velo) {
                        throw new InvalidArgumentException(
                            "Le vélo associé ne peut pas être modifié."
                        );
                    }

                    if ($ancien[$champFin] !== null && $fin === null) {
                        throw new InvalidArgumentException(
                            'Une opération terminée ne peut pas être rouverte.'
                        );
                    }
                }
            }

            if ($table === 'velos' && $action === 'insert') {

                $etat = $params[array_search('etat', $colonnes)];

                if (in_array($etat, ['en emprunt', 'en maintenance'], true)) {
                    throw new InvalidArgumentException(
                        "Créez un emprunt ou une maintenance pour obtenir cet état."
                    );
                }
            }

// ================================================
// INSERT
// Les triggers PostgreSQL contrôlent les emprunts et les
// maintenances et mettent automatiquement à jour l'état.
// ================================================

            if ($action === 'insert') {

                $listeColonnes = implode(', ', $colonnes);

                $listeValeurs = implode(', ', $placeholders);

                $sql = "
                    INSERT INTO $table ($listeColonnes)
                    VALUES ($listeValeurs)
                ";

                $result = executerRequete(
                    $conn,
                    $sql,
                    $params
                );

                $message = 'Enregistrement ajouté avec succès.';

// ================================================
// UPDATE
// La date de fin déclenche la remise à disposition du vélo.
// Les transitions d'état sont contrôlées par PostgreSQL.
// ================================================

            } else {

                $listeAssignations = implode(
                    ', ',
                    $assignations
                );

                $params[] = $id;

                $sql = "UPDATE $table
                        SET $listeAssignations
                        WHERE $pk = " . '$' . $i;

                $result = executerRequete(
                    $conn,
                    $sql,
                    $params
                );

                $message = 'Enregistrement modifié avec succès.';
            }
        }

// Vérification du résultat

        if (!$result) {

            $erreur = pg_last_error($conn);

            if (strpos($erreur, 'Velo non disponible ou batterie insuffisante') !== false) {

                throw new RuntimeException(
                    "Le vélo est indisponible ou sa batterie est insuffisante (minimum 25 %)."
                );

            } elseif (strpos($erreur, 'Current etat does not allow a maintenance') !== false) {

                throw new RuntimeException(
                    "L'état actuel du vélo ne permet pas une maintenance."
                );

            } elseif (strpos($erreur, 'Transition not allowed') !== false) {

                throw new RuntimeException(
                    "Ce changement d'état n'est pas autorisé."
                );

            } elseif (strpos($erreur, 'uq_adherent_emprunt_cours') !== false) {

                throw new RuntimeException(
                    "Cet adhérent possède déjà un emprunt en cours."
                );

            } elseif (strpos($erreur, 'uq_velo_emprunt_cours') !== false) {

                throw new RuntimeException(
                    "Ce vélo possède déjà un emprunt en cours."
                );

            } elseif (strpos($erreur, 'uq_velo_maintenance_cours') !== false) {

                throw new RuntimeException(
                    "Ce vélo est déjà en maintenance."
                );

            } else {

                throw new RuntimeException(
                    "Opération impossible. Vérifiez les données et les contraintes de la base."
                );
            }
        }

        if (pg_affected_rows($result) === 0) {
            throw new RuntimeException(
                'Enregistrement introuvable.'
            );
        }

        if ($transaction) {

            if (!executerRequete($conn, 'COMMIT')) {
                throw new RuntimeException(
                    "Impossible de valider l'opération."
                );
            }

            $transaction = false;
        }

// Redirection après succès

        $_SESSION['gestion_message'] = $message;

        header(
            'Location: gestion.php?table='
            . urlencode($table),
            true,
            303
        );

        exit;

    } catch (InvalidArgumentException | RuntimeException $e) {

        if ($transaction) {
            executerRequete($conn, 'ROLLBACK');
        }

        $erreur = $e->getMessage();
    }
}

// ============================================================
// Préparation des colonnes à afficher
// ============================================================

$selectColonnes = [$pk];

foreach ($fields as $nom => $champ) {

    if ($champ[1] === 'gps') {

        $selectColonnes[] =
            "ST_AsText($nom::geometry) AS $nom";

    } else {

        $selectColonnes[] = $nom;
    }
}

$selectSQL = implode(', ', $selectColonnes);

// ============================================================
// Récupération d'un enregistrement à modifier
// ============================================================

$idEdit = filter_input(
    INPUT_GET,
    'edit',
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 2147483647
        ]
    ]
);

$editData = null;

if ($idEdit !== null && $idEdit !== false) {

    $sql = "SELECT $selectSQL
            FROM $table
            WHERE $pk = $1";

    $resultEdit = executerRequete(
        $conn,
        $sql,
        [$idEdit]
    );

    if ($resultEdit) {
        $editData = pg_fetch_assoc($resultEdit) ?: null;
    }

    if (!$editData && !$erreur) {
        $erreur = 'Enregistrement introuvable.';
    }
}

// ============================================================
// Récupération des clés étrangères
// ============================================================

$requetesOptions = [

    'velos' => "
        SELECT id_velo AS id,
               CONCAT(marque, ' ', modele) AS label
        FROM velos
        ORDER BY id_velo ASC
    ",

    'stations' => "
        SELECT id_station AS id,
               nom_station AS label
        FROM stations
        ORDER BY id_station ASC
    ",

    'adherents' => "
        SELECT id_adherent AS id,
               CONCAT(prenom, ' ', nom_adherent) AS label
        FROM adherents
        ORDER BY id_adherent ASC
    ",

    'adresses' => "
        SELECT id_adresse AS id,
               CONCAT(adresse, ' - ', commune) AS label
        FROM adresses
        ORDER BY id_adresse ASC
    "

];

$options = [];

foreach ($fields as $nom => $champ) {

    $type = $champ[1];

    if (isset($requetesOptions[$type]) &&
        !isset($options[$type])) {

        $resultOptions = executerRequete(
            $conn,
            $requetesOptions[$type]
        );

        $options[$type] = $resultOptions
            ? pg_fetch_all($resultOptions)
            : [];
    }
}

// ============================================================
// Liste complète des enregistrements
// ============================================================

$sqlListe = "SELECT $selectSQL
             FROM $table
             ORDER BY $pk ASC";

$resultListe = executerRequete(
    $conn,
    $sqlListe
);

// ============================================================
// Affichage de la page
// ============================================================

require_once __DIR__ . '/header.php';

?>

<section class="page-header">

    <h1>Gestion des données</h1>

    <p>
        Ajouter, modifier et supprimer les données
        de la flotte de vélos.
    </p>

</section>

<!-- ========================================================
     Sélection de la table
     ======================================================== -->

<section class="panel">

    <h2>Sélectionner une table</h2>

    <div class="actions">

        <?php foreach ($tables as $nom => $info) { ?>

            <a href="gestion.php?table=<?= h($nom) ?>"
               class="button <?= $table === $nom
                   ? 'selected-table'
                   : 'secondary-button' ?>">

                <?= h($info['label']) ?>

            </a>

        <?php } ?>

    </div>

</section>

<!-- ========================================================
     Messages
     ======================================================== -->

<?php if ($message && !$erreur) { ?>

    <div class="success-message">
        <?= h($message) ?>
    </div>

<?php } ?>

<?php if ($erreur) { ?>

    <div class="error-message">
        <?= h($erreur) ?>
    </div>

<?php } ?>

<!-- ========================================================
     Formulaire d'ajout ou de modification
     ======================================================== -->

<section class="panel" id="formulaire">

    <h2>

        <?= $editData
            ? 'Modifier un enregistrement'
            : 'Ajouter un enregistrement' ?>

        — <?= h($config['label']) ?>

    </h2>

    <form method="POST"
          action="gestion.php?table=<?= h($table) ?><?= $editData
              ? '&amp;edit=' . (int) $editData[$pk]
              : '' ?>"
          class="crud-form">

        <input type="hidden"
               name="csrf_token"
               value="<?= h($_SESSION['csrf_token']) ?>">

        <input type="hidden"
               name="action"
               value="<?= $editData ? 'update' : 'insert' ?>">

        <?php if ($editData) { ?>

            <input type="hidden"
                   name="id"
                   value="<?= (int) $editData[$pk] ?>">

        <?php } ?>

        <div class="form-grid">

            <?php foreach ($fields as $nom => $champ) {

                [$label, $type, $required] = $champ;

                $value = $editData[$nom] ?? '';

                if ($erreur &&
                    isset($_POST[$nom]) &&
                    is_string($_POST[$nom])) {

                    $value = $_POST[$nom];
                }

            ?>

                <div class="form-group">

                    <label for="<?= h($nom) ?>">

                        <?= h($label) ?>

                        <?= $required ? '*' : '' ?>

                    </label>

<!-- Clés étrangères -->

                    <?php if (isset($options[$type])) { ?>

                        <select
                            name="<?= h($nom) ?>"
                            id="<?= h($nom) ?>"
                            <?= $required ? 'required' : '' ?>
                        >

                            <option value="">
                                Sélectionner
                            </option>

                            <?php foreach (
                                $options[$type] as $option
                            ) { ?>

                                <option
                                    value="<?= h($option['id']) ?>"

                                    <?= (string) $value ===
                                        (string) $option['id']
                                        ? 'selected' : '' ?>
                                >

                                    <?= h($option['id']) ?> -
                                    <?= h($option['label']) ?>

                                </option>

                            <?php } ?>

                        </select>

                            <?php if ($type === 'adresses') { ?>

                                <button
                                    type="button"
                                    class="add-address-button"
                                    id="toggle-address-button"
                                    aria-controls="address-form"
                                    aria-expanded="false"
                                    onclick="toggleAddressForm()"
                                >
                                    <span id="address-icon">+</span>
                                    Ajouter une adresse
                                </button>

                                <div id="address-form"
                                    class="address-form"
                                    hidden>

                                    <h3>Nouvelle adresse</h3>

                                    <div class="form-group">

                                        <label for="nouvelle_adresse">
                                            Adresse *
                                        </label>

                                        <input
                                            type="text"
                                            id="nouvelle_adresse"
                                            maxlength="20"
                                            placeholder="Ex. 10 Rue Victor Hugo"
                                        >

                                    </div>

                                    <div class="form-group">

                                        <label for="nouvelle_commune">
                                            Commune *
                                        </label>

                                        <input
                                            type="text"
                                            id="nouvelle_commune"
                                            maxlength="20"
                                            placeholder="Ex. Bordeaux"
                                        >

                                    </div>

                                    <div id="address-message"
                                        aria-live="polite">
                                    </div>

                                    <div class="actions">

                                        <button
                                            type="button"
                                            class="button"
                                            id="save-address-button"
                                            onclick="ajouterAdresse()"
                                        >
                                            Enregistrer l'adresse
                                        </button>

                                        <button
                                            type="button"
                                            class="button secondary-button"
                                            onclick="toggleAddressForm()"
                                        >
                                            Annuler
                                        </button>

                                    </div>

                                </div>

                            <?php } ?>

<!-- État du vélo -->

                    <?php } elseif ($type === 'etat') { ?>

                        <select
                            name="<?= h($nom) ?>"
                            id="<?= h($nom) ?>"
                            <?= $required ? 'required' : '' ?>
                        >

                            <option value="">
                                Sélectionner
                            </option>

                            <?php foreach ($etats as $etat) { ?>

                                <option
                                    value="<?= h($etat) ?>"
                                    <?= $value === $etat
                                        ? 'selected' : '' ?>
                                >

                                    <?= h(ucfirst($etat)) ?>

                                </option>

                            <?php } ?>

                        </select>

<!-- Autres champs -->

                    <?php } else {

                        $inputType = match ($type) {
                            'integer',
                            'batterie',
                            'decimal' => 'number',

                            'date' => 'date',
                            'time' => 'time',
                            'email' => 'email',

                            default => 'text'
                        };

                    ?>

                        <input
                            type="<?= $inputType ?>"
                            name="<?= h($nom) ?>"
                            id="<?= h($nom) ?>"
                            value="<?= h($value) ?>"

                            <?= $required ? 'required' : '' ?>

                            <?= in_array($type, ['text', 'email'])
                                ? 'maxlength="20"' : '' ?>

                            <?= $type === 'integer'
                                ? 'min="0" step="1"' : '' ?>

                            <?= $type === 'batterie'
                                ? 'min="0" max="100" step="1"' : '' ?>

                            <?= $type === 'decimal'
                                ? 'min="0" max="9.99" step="0.01"' : '' ?>

                            <?= $type === 'time'
                                ? 'step="any"' : '' ?>

                            <?= $type === 'gps'
                                ? 'placeholder="POINT(-0.5792 44.8378)"'
                                : '' ?>
                        >

                        <?php if (
                            ($table === 'emprunts' && $nom === 'dt_arrive') ||
                            ($table === 'historique_maintenances' &&
                             $nom === 'dt_fin_intervention')
                        ) { ?>

                            <small>
                                <?= $editData
                                    ? 'Renseigner pour terminer une opération en cours.'
                                    : 'Laisser vide lors de la création.' ?>
                            </small>

                        <?php } ?>

                        <?php if ($type === 'gps') { ?>

                            <small>
                                Format : POINT(longitude latitude)
                            </small>

                        <?php } ?>

                    <?php } ?>

                </div>

            <?php } ?>

        </div>

        <div class="actions">

            <button type="submit" class="button">

                <?= $editData
                    ? 'Enregistrer les modifications'
                    : 'Ajouter' ?>

            </button>

            <?php if ($editData) { ?>

                <a class="button secondary-button"
                   href="gestion.php?table=<?= h($table) ?>">

                    Annuler

                </a>

            <?php } ?>

        </div>

    </form>

</section>

<!-- ========================================================
     Liste des enregistrements
     ======================================================== -->

<section class="panel">

    <h2>
        Liste des enregistrements — <?= h($config['label']) ?>
    </h2>

    <?php if (!$resultListe) { ?>

        <p class="empty-message">
            Erreur lors de la requête.
        </p>

    <?php } elseif (pg_num_rows($resultListe) === 0) { ?>

        <p class="empty-message">
            Aucun enregistrement trouvé.
        </p>

    <?php } else { ?>

        <p>
            Nombre total d'enregistrements :
            <?= pg_num_rows($resultListe) ?>
        </p>

        <div class="table-container">

            <table class="data-table">

                <thead>

                    <tr>

                        <th>ID</th>

                        <?php foreach ($fields as $champ) { ?>

                            <th><?= h($champ[0]) ?></th>

                        <?php } ?>

                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php while (
                        $ligne = pg_fetch_assoc($resultListe)
                    ) { ?>

                        <tr>

                            <td>
                                <?= h($ligne[$pk]) ?>
                            </td>

                            <?php foreach (
                                $fields as $nom => $champ
                            ) { ?>

                                <td>
                                    <?= h($ligne[$nom] ?? '—') ?>
                                </td>

                            <?php } ?>

                            <td>

                                <div class="table-actions">

                                    <a
                                        class="button edit-button"
                                        href="gestion.php?table=<?= h($table) ?>&amp;edit=<?= (int) $ligne[$pk] ?>#formulaire"
                                    >

                                        Modifier

                                    </a>

                                    <form
                                        method="POST"
                                        action="gestion.php?table=<?= h($table) ?>"
                                        onsubmit="return confirm('Confirmer la suppression de cet enregistrement ?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= h($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $ligne[$pk] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="button delete-button"
                                        >

                                            Supprimer

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    <?php } ?>

</section>

<script>
function toggleAddressForm() {
    const formulaire = document.getElementById('address-form');
    const bouton = document.getElementById('toggle-address-button');
    formulaire.hidden = !formulaire.hidden;
    document.getElementById('address-icon').textContent = formulaire.hidden ? '+' : '−';
    bouton.setAttribute('aria-expanded', String(!formulaire.hidden));
    if (!formulaire.hidden) {
        document.getElementById('nouvelle_adresse').focus();
    }
}

async function ajouterAdresse() {
    const champAdresse = document.getElementById('nouvelle_adresse');
    const champCommune = document.getElementById('nouvelle_commune');
    const message = document.getElementById('address-message');
    const bouton = document.getElementById('save-address-button');
    const formulaireAdresse = document.getElementById('address-form');
    if (bouton.disabled) return;

    const adresse = champAdresse.value.trim();
    const commune = champCommune.value.trim();
    message.textContent = '';
    message.className = '';

    if (!adresse || !commune || Array.from(adresse).length > 20 || Array.from(commune).length > 20) {
        message.textContent = 'Veuillez remplir les deux champs (20 caractères maximum chacun).';
        message.className = 'address-error';
        return;
    }

    const formulaire = new FormData();
    formulaire.append('action', 'ajouter_adresse');
    formulaire.append('adresse', adresse);
    formulaire.append('commune', commune);
    formulaire.append('csrf_token', document.querySelector('.crud-form input[name="csrf_token"]').value);

    bouton.disabled = true;
    bouton.textContent = 'Enregistrement...';
    try {
        const response = await fetch('gestion.php?table=adresses', {
            method: 'POST',
            body: formulaire
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || "Impossible d'ajouter l'adresse.");
        }

        const selectAdresse = document.getElementById('id_adresse');
        const nouvelleOption = new Option(
            data.adresse.id_adresse + ' - ' + data.adresse.adresse + ' - ' + data.adresse.commune,
            data.adresse.id_adresse
        );
        // Conserver l'ordre numérique des identifiants.
        const suivante = Array.from(selectAdresse.options).find(option =>
            option.value !== '' && Number(option.value) > Number(nouvelleOption.value)
        );
        selectAdresse.add(nouvelleOption, suivante || null);
        selectAdresse.value = data.adresse.id_adresse;
        champAdresse.value = '';
        champCommune.value = '';
        if (!formulaireAdresse.hidden) toggleAddressForm();
        selectAdresse.focus();
    } catch (error) {
        message.textContent = error instanceof SyntaxError
            ? 'Réponse du serveur invalide. Vérifiez le journal PHP.'
            : error.message;
        message.className = 'address-error';
    } finally {
        bouton.disabled = false;
        bouton.textContent = "Enregistrer l'adresse";
    }
}

// La touche Entrée dans les champs d'adresse ne doit pas soumettre le formulaire principal.
const formulaireAdresse = document.getElementById('address-form');
if (formulaireAdresse) {
    formulaireAdresse.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT') {
            event.preventDefault();
            ajouterAdresse();
        }
    });
}
</script>

<?php

require_once __DIR__ . '/footer.php';

?>
