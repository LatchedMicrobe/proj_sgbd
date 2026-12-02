# Projet SGBD — Gestion d'une flotte de vélos

### Auteurs:
FONSECA LEIRIA DE ANDRADE Luisa

VARGAS Ilan

PONTES DE OLIVEIRA LIMA Rodrigo

## 1. Introduction

Ce projet a pour objectif de concevoir et de développer une base de données permettant la gestion d'une flotte de vélos en libre-service.

Une interface web permet d'interagir avec la base de données, de consulter les informations et d'effectuer différentes opérations de gestion.

## 2. Technologies utilisées

- PostgreSQL : système de gestion de base de données.

- SQL : création, manipulation et consultation des données.

- PHP : communication entre l'interface web et la base de données.

- HTML et CSS : création de l'interface utilisateur.

## 3. Modélisation de la base de données
La conception de la base de données repose sur un modèle conceptuel et un modèle relationnel.

Les documents de modélisation sont disponibles à la racine du projet :

- modeleconceptuel.pdf : modèle conceptuel initial.

- modeleConceptuelCorrigido.pdf : modèle conceptuel corrigé.

- modele_relacional.pdf : modèle relationnel.


## 4. Fonctionnalités

- Gestion des vélos.

- Gestion des stations.

- Gestion des adresses.

- Gestion des adhérents.

- Gestion des emprunts.

- Gestion des interventions de maintenance.

- Consultation des données à travers des requêtes SQL.

- Visualisation des statistiques d'utilisation des vélos.

- Automatisation de certaines opérations à l'aide de triggers.

## 5. Consultations SQL

Les huit consultations demandées dans le sujet sont implémentées dans le fichier sql/select.sql :

1. Liste des stations situées dans une commune donnée, avec leur capacité, le nombre de vélos présents et le nombre de places disponibles.

2.  Liste des vélos disponibles dans une station donnée, classés par niveau de charge décroissant.

3. Liste des stations disposant d'au moins deux vélos disponibles dont le niveau de batterie est supérieur à 50 %.

4. Liste des vélos actuellement en cours d'utilisation, avec leur station de départ et l'heure de début de l'emprunt.

5. Historique des emprunts d'un adhérent, avec les stations de départ et d'arrivée, les dates et les distances parcourues.

6. Liste des adhérents ayant emprunté au moins deux vélos différents au cours d'une même journée.

7. Liste des vélos n'ayant jamais été empruntés.

8. Liste des vélos actuellement en maintenance, avec les informations relatives à leur dernière intervention.

## 6. Statistiques

Les six requêtes statistiques demandées dans le sujet
sont implémentées dans le fichier `sql/statistiques.sql`
et accessibles depuis la page `src/statistiques.php`.

1. **Utilisation des vélos :** nombre total d'emprunts et nombre d'adhérents distincts pour chaque vélo au cours des trente derniers jours.

2. **Distances parcourues :** distance totale et moyenne parcourues par chaque vélo au cours d'une semaine donnée.

3. **Vélos fortement utilisés :** liste des vélos ayant effectué au moins dix trajets au cours des trente derniers jours.

4. **Fréquentation des stations :** nombre de départs et d'arrivées pour chaque station au cours d'un mois donné.

5. **Statistiques de maintenance :** nombre d'interventions et durée totale d'indisponibilité pour chaque vélo au cours de l'année écoulée.

6. **Classement des stations :** les trois stations ayant enregistré le plus grand nombre de départs dans chaque commune au cours des trente derniers jours.

L'interface web permet de sélectionner dynamiquement la semaine et le mois pour les statistiques concernées.

## 7. Triggers

## 8. Scripts SQL

Les scripts SQL sont regroupés dans le répertoire `sql/`.

| Fichier | Description |
|---|---|
| `create.sql` | Création des tables et des contraintes de la base de données. |
| `drop.sql` | Suppression des éléments de la base de données. |
| `insert.sql` | Insertion des données. |
| `select.sql` | Requêtes de consultation demandées dans le sujet. |
| `statistiques.sql` | Requêtes statistiques. |
| `update.sql` | Requêtes de mise à jour des données. |

## 9. Installation et exécution

### Prérequis

- PostgreSQL

- PHP

- Extension PHP permettant la connexion à PostgreSQL

### Configuration de la base de données

- Créer une base de données PostgreSQL.

- Exécuter le script `sql/create.sql` pour créer les tables.

- Exécuter le script `sql/insert.sql` pour insérer les données dans les tables de la base de données.

- Configurer les paramètres de connexion à PostgreSQL dans le fichier `config_db.php`.

- Vérifier la connexion à la base de données.

### Lancement du serveur web

Depuis la racine du projet, exécuter la commande suivante :

```bash
php -S localhost:8000 -t src
```

Puis ouvrir l'adresse suivante dans un navigateur :

http://localhost:8000

Pour arrêter le serveur, utiliser Ctrl + C.

## 10. Interface web

L'interface web est composée des pages suivantes :

| Page | Description |
|---|---|
| `index.php` | Page d'accueil. |
| `velos.php` | Gestion et consultation des vélos. |
| `stations.php` | Gestion et consultation des stations. |
| `adherents.php` | Gestion et consultation des adhérents. |
| `emprunts.php` | Gestion et consultation des emprunts. |
| `maintenances.php` | Gestion et consultation des interventions de maintenance. |
| `gestion.php` | Interface de gestion. |
| `statistiques.php` | Consultation des statistiques. |

Les fichiers suivants sont utilisés pour le fonctionnement général de l'application :

| Fichier | Description |
|---|---|
| `connect_pg.php` | Connexion à la base de données PostgreSQL. |
| `header.php` | En-tête commun des pages web. |
| `footer.php` | Pied de page commun des pages web. |
| `config_db.php` | Configuration de la connexion à la base de données. |
| `css/` | Feuilles de style de l'interface web. |

## 11. Opérations de mise à jour

Les opérations de mise à jour de la base de données sont regroupées dans le fichier `sql/update.sql`.

Elles permettent de modifier les données de la base tout en respectant les contraintes d'intégrité et les règles de gestion définies.

## 12. Structure du projet

```text
/
├── README.md
├── rapport.pdf
├── modeleconceptuel.pdf
├── modeleConceptuelCorrigido.pdf
├── modele_relacional.pdf
├── sql/
│   ├── create.sql
│   ├── drop.sql
│   ├── insert.sql
│   ├── select.sql
│   ├── statistiques.sql
│   └── update.sql
└── src/
    ├── index.php
    ├── velos.php
    ├── stations.php
    ├── adherents.php
    ├── emprunts.php
    ├── maintenances.php
    ├── statistiques.php
    ├── gestion.php
    ├── connect_pg.php
    ├── config_db.php
    ├── header.php
    ├── footer.php
    └── css/
```
