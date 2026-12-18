# Projet E-Commerce : Imaginaire (Scrum / Agile)

Plateforme d'e-commerce dédiée à la vente de produits dérivés officiels du monde des jeux vidéo et du rétrogaming.

SAE BUT Informatique 2e année — Groupe 2A3

## Présentation du projet

Le projet Imaginaire consiste à développer un site d'e-commerce sur mesure pour une entreprise toulousaine. Le site permet de consulter le catalogue, de suivre les stocks en temps réel, de gérer les comptes clients, de constituer une liste de souhaits et de déposer des avis vérifiés. Le paiement est en place (simulé) et la console d'administration est prévue pour les prochains sprints.

Le projet est mené en mode Agile (Scrum) avec GitHub (Issues, Projects, Milestones).

Le dépôt contient aussi la partie Programmation système (script Python d'ordonnancement) et son interface Java (JavaFX).

## Équipe (MOE)

| Rôle | Membre | GitHub |
|------|--------|--------|
| Scrum Master / Développeur | Morado Antoine | [@Crepe17](https://github.com/Crepe17) |
| Product Owner / Développeur | Mdéré Khaled | [@Negrus976](https://github.com/Negrus976) |
| Développeur | Pierrot Gabriel | [@gabriel-pierrot](https://github.com/gabriel-pierrot) |
| Développeur | Moumtaz Wail | [@wawa3133](https://github.com/wawa3133) |

## Stack technique

* Serveur web : Apache (XAMPP/WAMP) ou serveur intégré de PHP pour le développement
* Langages : PHP 8, HTML5, CSS3 (JavaScript facultatif)
* Base de données : MySQL 8 (base `imaginaire`), accès en PDO avec requêtes préparées
* Versioning et gestion de projet : Git, GitHub (Issues, Projects, Milestones)
* Design : responsive (ordinateur, tablette, smartphone)

## Arborescence du dépôt

```text
.
├── docs/                       # Documentation technique, tests Python, chiffrage
├── java/                       # Interface JavaFX qui lance le script Python
├── python/                     # Programmation système
│   ├── Code/                   # Algorithmes (FIFO, Round Robin), lecture/écriture des fichiers
│   ├── Inputs/                 # Jeux de test d'entrée
│   ├── Outputs/                # Résultats de chaque jeu de test
│   └── README.md               # Présentation de la partie programmation système
├── src/                        # Code source du site web
│   ├── css/                    # Feuilles de style (style, catalogue, produit)
│   ├── includes/               # header, footer, traitement de la connexion
│   ├── assets/                 # Images des produits (non versionné)
│   ├── connect.inc.php         # Connexion PDO à la base imaginaire
│   ├── index.php               # Accueil
│   ├── catalogue.php           # Catalogue : recherche, filtres licence et note, tri
│   ├── produit.php             # Fiche produit : tailles, stock, souhaits, avis
│   ├── souhaits.php            # Liste de souhaits du client
│   ├── inscription.php         # Création de compte (mot de passe hashé)
│   ├── connexion.php           # Connexion (session + cookie)
│   ├── compte.php              # Espace client : informations et historique des commandes
│   ├── panier.php              # Panier
│   ├── paiement.php            # Paiement : livraison, mode de paiement, carte CB, code promo et confirmation
│   └── Apropos.php             # Page À propos
├── tests/                      # Tests d'intégration par fonctionnalité (ex. tests/paiement)
└── README.md
```

Les scripts SQL (création des tables `Init.sql`, triggers, procédures, données de test) ne sont pas versionnés (`*.sql` dans le `.gitignore`). Ils sont partagés au sein de l'équipe.

## Base de données

La base `imaginaire` (MySQL 8, InnoDB, utf8mb4) est organisée en quatre parties :

* Catalogue : `produit`, `marque`, `licence`, `categorie`, `taille`, `coloris`, `variante_produit`, `stock`, `image_produit`
* Clients : `client`, `adresse`, `liste_souhait`
* Commandes : `commande`, `ligne_commande`, `paiement`, `livraison`, `mode_livraison`, `code_promo`
* Avis : `avis`, `photo_avis`, `reponse_avis`

Un produit possède des variantes (taille + coloris), et chaque variante a son propre stock.

## Avancement des User Stories

| User Story | Page(s) | État |
|------------|---------|------|
| Authentification : inscription, connexion, session et cookie | `inscription.php`, `connexion.php`, `compte.php` | Terminée |
| Filtrer le catalogue par licence et par note des acheteurs | `catalogue.php` | Terminée |
| Gestion des stocks : affichage des ruptures, bouton d'achat désactivé | `catalogue.php`, `produit.php` | Terminée |
| Choix des tailles avec contrôle du stock | `produit.php` | Terminée |
| Liste de souhaits (ajout, retrait, consultation) | `produit.php`, `souhaits.php` | Terminée |
| Avis clients vérifiés (note sur 5 + commentaire après réception) | `produit.php` | Terminée |
| Recherche avancée (texte, licence, catégorie, prix, taille, note, stock, tri) | `catalogue.php`, `includes/recherche.php` | Terminée |
| Filtre par marque dans le catalogue | `catalogue.php` (critère SQL déjà géré dans `includes/recherche.php`) | En cours |
| Panier et paiement (CB, PayPal, virement) | `panier.php`, `paiement.php` | Terminée |
| Espace client (adresses, historique des commandes) | `compte.php` | En cours — informations client et historique des commandes terminés, gestion des adresses restante |
| Console d'administration (produits, stocks, promotions) | à créer | À faire |

Règles mises en place :

* Toutes les requêtes qui utilisent une saisie de l'utilisateur sont des requêtes préparées (`prepare()` + `execute()`).
* Les mots de passe sont hashés avec `password_hash()` et vérifiés avec `password_verify()`.
* Le stock est revérifié côté serveur avant chaque ajout au panier.
* Un avis n'est accepté que si le client a reçu le produit (commande `VALIDEE` et livraison `LIVREE`), une seule fois par produit.

## Organisation des sprints

Le projet est découpé en sprints de 2 semaines, suivis avec l'onglet Projects (tableau Kanban) et les Milestones de GitHub.

Colonnes du SprintBoard :

1. US du sprint : User Stories retenues pour le sprint en cours.
2. À faire : tâches techniques (Issues) d'une durée maximale d'un jour.
3. En cours : tâches prises en charge par un développeur.
4. Terminée : tâches développées, testées et validées.

## Télétravail

* 12/11/2026 — Télétravail
* 20/11/2026 — Télétravail
* Mardi 01/12/2026 — 14h00 à 17h15
* Lundi 07/12/2026 — 14h00 à 17h15
* Mercredi 09/12/2026 — 14h00 à 17h15
* Jeudi 17/12/2026 — Toute la matinée

## Installation et lancement en local

Prérequis : PHP 8 (extension `pdo_mysql` activée) et MySQL 8. MariaDB n'est pas compatible avec `Init.sql`, qui utilise un index fonctionnel propre à MySQL 8.

1. Cloner le dépôt :
   ```bash
   git clone https://github.com/Crepe17/SAE-DevApp-2A9.git
   cd SAE-DevApp-2A9
   ```

2. Créer la base de données puis importer les tables :
   ```bash
   mysql -u root -p -e "CREATE DATABASE imaginaire CHARACTER SET utf8mb4;"
   mysql -u root -p imaginaire < Init.sql
   ```
   Importer ensuite un jeu de données de test pour avoir des produits, des clients et des avis.

3. Vérifier les identifiants dans `src/connect.inc.php` (par défaut : hôte `127.0.0.1`, utilisateur `root`, mot de passe `root`).

3. Importer la base de données :
   Exécuter les scripts situés dans le dossier `sql/` dans l'instance MySQL.
   
4. Lancer le site :
   ```bash
   cd src
   php -S localhost:8000
   ```
   Puis ouvrir http://localhost:8000. Avec XAMPP/WAMP, on peut aussi copier `src/` dans `htdocs`.

5. Images (facultatif) : placer les photos dans `src/assets/` et les déclarer dans la table `image_produit` :
   ```sql
   INSERT INTO image_produit (id_produit, url, ordre) VALUES (1, 'lego-luigi.jpg', 1);
   ```

## Tests

Les tests d'intégration sont rangés par fonctionnalité dans `tests/`. Pour lancer ceux du paiement depuis la racine du dépôt :

```bash
php tests/paiement/run.php
```

Le script clone la base `imaginaire` dans une base temporaire, utilise une copie de `src/` et supprime tout à la fin : la base réelle n'est pas modifiée.

## Evaluation des Sprints SAE - cf. LP

![](https://docs.google.com/spreadsheets/d/e/2PACX-1vTc3HJJ9iSI4aa2I9a567wX1AUEmgGrQsPl7tHGSAJ_Z-lzWXwYhlhcVIhh5vCJxoxHXYKjSLetP6NS/pubchart?oid=1968100180&format=image)
