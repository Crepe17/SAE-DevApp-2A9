# Tests – fonctionnalité paiement

Tests d'intégration du tunnel de paiement (`src/paiement.php`), sans dépendance externe (pas de PHPUnit).

## Prérequis

- PHP 8.1+ avec extensions `pdo_mysql` et `curl`
- Clients MySQL/MariaDB en ligne de commande (`mysqldump` et `mysql`)
- Base `imaginaire` créée et alimentée (par défaut)

## Lancer les tests

Depuis la racine du dépôt :

```bash
php tests/paiement/run.php
```

Le script :

1. crée une base temporaire `imaginaire_test_paiement_<pid>` et y clone la base source ;
2. copie `src/` dans un dossier temporaire dont seul le `connect.inc.php` pointe vers la base de test ;
3. démarre le serveur PHP intégré sur cette copie ;
4. exécute tous les fichiers `test_*.php` du dossier ;
5. supprime la base de test et les fichiers temporaires à la fin.

La base réelle et le `src/connect.inc.php` du dépôt ne sont jamais modifiés. Les identifiants MySQL utilisés par le lanceur sont ceux du projet (`127.0.0.1`, `root` / `root`, base `imaginaire`).

## Contenu

| Fichier | Ce qui est testé |
|---|---|
| `test_validation_carte.php` | Formulaire de carte, 16 chiffres (sans Luhn), espaces/tirets, expiration `MM/AA` et compacte, CVV, cas d'erreur |
| `test_commande_et_paiement.php` | Création de commande CB, carte gardée ou non, PayPal, virement, mode invalide, quantité, panier vide, accès non connecté |
| `test_livraison_retrait.php` | Retrait en magasin uniquement, refus des autres modes, création d'adresse de retrait automatique, adresses d'un autre client, confidentialité de la confirmation |
| `test_affichage_erreurs.php` | Les erreurs de validation sont bien affichées sur la page paiement dans un bloc `role="alert"` |
