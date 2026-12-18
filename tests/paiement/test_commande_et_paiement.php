<?php
declare(strict_types=1);

return static function (TestRunner $t, TestContext $ctx): void {
    $t->test('CB sans garder la carte crée la commande sans lier de carte', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $adresseId = $ctx->adresseParDefaut($idClient);
        $sid = $ctx->creerSession($idClient);
        $stockAvant = $ctx->stockVariante($ctx->varianteId);
        $cartesAvant = $ctx->nbCartes($idClient);

        $reponse = $ctx->postCommande($sid);
        assert_same(302, $reponse['status'], 'Redirection de confirmation attendue');
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);
        assert_contains('cmd=' . $idCommande, $reponse['location']);

        $commande = $ctx->derniereCommande($idClient);
        assert_true($commande !== false, 'Commande absente');
        assert_same('VALIDEE', $commande['statut']);
        assert_same((int) $ctx->retraitId, (int) $commande['id_mode_livraison']);
        assert_same((float) 0, (float) $commande['frais_port'], 'Retrait : frais de port nuls');
        assert_same((float) $ctx->prixUnitaire, (float) $commande['total_ttc'], 'Total TTC');
        assert_same($adresseId, (int) $commande['id_adresse_livraison'], 'Adresse par défaut utilisée');

        $paiement = $ctx->paiementDeCommande($idCommande);
        assert_true($paiement !== false, 'Paiement absent');
        assert_same('VALIDE', $paiement['statut']);
        assert_same($ctx->cbId, (int) $paiement['id_mode_paiement']);
        assert_same(null, $paiement['id_carte'], 'Aucune carte liée sans consentement');
        assert_matches('/^SIM-[0-9A-F]{12}$/', (string) $paiement['reference_transaction'], 'Référence simulée');
        assert_true($paiement['date_paiement'] !== null, 'Date de paiement renseignée');

        $lignes = $ctx->lignesDeCommande($idCommande);
        assert_same(1, count($lignes), 'Une ligne de commande');
        assert_same($ctx->varianteId, (int) $lignes[0]['id_variante']);
        assert_same(1, (int) $lignes[0]['quantite']);
        assert_same((float) $ctx->prixUnitaire, (float) $lignes[0]['prix_unitaire_ttc']);

        $livraison = $ctx->livraisonDeCommande($idCommande);
        assert_true($livraison !== false, 'Livraison absente');
        assert_same('EN_PREPARATION', $livraison['statut']);
        assert_true($livraison['date_livraison_estimee'] !== null, 'Date de livraison estimée');

        assert_same($stockAvant - 1, $ctx->stockVariante($ctx->varianteId), 'Stock décrémenté de 1');
        assert_same($cartesAvant, $ctx->nbCartes($idClient), 'Aucune carte enregistrée');

        $confirmation = $ctx->requete('GET', '/paiement.php?cmd=' . $idCommande . '&ok=1', [], $sid);
        assert_same(200, $confirmation['status']);
        assert_contains('Commande confirmée', $confirmation['body']);
        assert_contains('Merci, votre commande est enregistrée', $confirmation['body']);
        assert_not_contains('carte ••••', $confirmation['body'], 'Pas de carte affichée sans enregistrement');

        $panier = $ctx->requete('GET', '/panier.php', [], $sid);
        assert_contains('Votre panier est vide', $panier['body'], 'Le panier doit être vidé après validation');
    });

    $t->test('CB avec « garder cette carte » enregistre et lie la carte', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);
        $cartesAvant = $ctx->nbCartes($idClient);
        $expiration = (new DateTime('+3 years'))->format('m/y');
        [$moisAttendu, $anneeAttendue] = array_map('intval', explode('/', $expiration));
        $anneeAttendue += $anneeAttendue < 100 ? 2000 : 0;

        $reponse = $ctx->postCommande($sid, [
            'numero_carte' => '1234567812345678',
            'expiration_carte' => $expiration,
            'garder_carte' => '1',
        ]);
        assert_same(302, $reponse['status'], 'Commande avec carte gardée');
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);

        assert_same($cartesAvant + 1, $ctx->nbCartes($idClient), 'La carte doit être enregistrée');
        $carte = $ctx->derniereCarte($idClient);
        assert_true($carte !== false, 'Carte absente');
        assert_same('5678', $carte['quatre_derniers']);
        assert_same($moisAttendu, (int) $carte['mois_expiration']);
        assert_same($anneeAttendue, (int) $carte['annee_expiration']);
        assert_same(1, (int) $carte['consentement']);
        assert_true($carte['date_consentement'] !== null, 'Date de consentement renseignée');
        assert_true(str_starts_with((string) $carte['token_paiement'], 'tok_'), 'Jeton de paiement généré');

        $valeursCarte = implode(' ', array_map('strval', $carte));
        assert_not_contains('1234567812345678', $valeursCarte, 'Le numéro complet ne doit jamais être stocké');

        $paiement = $ctx->paiementDeCommande($idCommande);
        assert_true($paiement !== false);
        assert_same((int) $carte['id_carte'], (int) $paiement['id_carte'], 'Paiement lié à la carte');
        assert_same('VALIDE', $paiement['statut']);

        $confirmation = $ctx->requete('GET', '/paiement.php?cmd=' . $idCommande . '&ok=1', [], $sid);
        assert_contains('carte •••• 5678', $confirmation['body'], 'Derniers chiffres affichés');
    });

    $t->test('PayPal valide la commande sans information de carte', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);
        $cartesAvant = $ctx->nbCartes($idClient);

        $reponse = $ctx->postCommande($sid, [
            'id_mode_paiement' => $ctx->paypalId,
            'titulaire_carte' => null,
            'numero_carte' => null,
            'expiration_carte' => null,
            'cvv_carte' => null,
        ]);
        assert_same(302, $reponse['status'], 'Paiement PayPal accepté');
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);

        $commande = $ctx->derniereCommande($idClient);
        assert_same('VALIDEE', $commande['statut']);
        $paiement = $ctx->paiementDeCommande($idCommande);
        assert_same('VALIDE', $paiement['statut']);
        assert_same($ctx->paypalId, (int) $paiement['id_mode_paiement']);
        assert_same(null, $paiement['id_carte']);
        assert_matches('/^SIM-[0-9A-F]{12}$/', (string) $paiement['reference_transaction']);
        assert_same($cartesAvant, $ctx->nbCartes($idClient));
    });

    $t->test('Virement laisse la commande et le paiement en attente', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, [
            'id_mode_paiement' => $ctx->virementId,
            'titulaire_carte' => null,
            'numero_carte' => null,
            'expiration_carte' => null,
            'cvv_carte' => null,
        ]);
        assert_same(302, $reponse['status']);
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);

        $commande = $ctx->derniereCommande($idClient);
        assert_same('EN_ATTENTE_PAIEMENT', $commande['statut']);
        $paiement = $ctx->paiementDeCommande($idCommande);
        assert_same('EN_ATTENTE', $paiement['statut']);
        assert_same($ctx->virementId, (int) $paiement['id_mode_paiement']);
        assert_same(null, $paiement['id_carte']);
        assert_same(null, $paiement['reference_transaction']);
        assert_same(null, $paiement['date_paiement']);

        $confirmation = $ctx->requete('GET', '/paiement.php?cmd=' . $idCommande . '&ok=1', [], $sid);
        assert_contains('en attente', $confirmation['body']);
    });

    $t->test('un mode de paiement invalide est refusé', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['id_mode_paiement' => 999999]);
        assert_same(200, $reponse['status']);
        assert_contains('Mode de paiement invalide', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('quantité 2 : total, ligne et stock sont corrects', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient, [$ctx->varianteId => 2]);
        $stockAvant = $ctx->stockVariante($ctx->varianteId);

        $reponse = $ctx->postCommande($sid);
        assert_same(302, $reponse['status']);
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);

        $commande = $ctx->derniereCommande($idClient);
        assert_same((float) $ctx->prixUnitaire * 2, (float) $commande['total_ttc'], 'Total pour 2 articles');
        $lignes = $ctx->lignesDeCommande($idCommande);
        assert_same(2, (int) $lignes[0]['quantite']);
        assert_same($stockAvant - 2, $ctx->stockVariante($ctx->varianteId), 'Stock décrémenté de 2');
    });

    $t->test('un panier vide redirige vers le panier', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient, []);

        $get = $ctx->requete('GET', '/paiement.php', [], $sid);
        assert_same(200, $get['status']);
        assert_contains('Votre panier est vide', $get['body']);

        $post = $ctx->postCommande($sid);
        assert_same(302, $post['status']);
        assert_contains('panier.php', $post['location']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('un visiteur non connecté est redirigé vers la connexion', static function () use ($ctx) {
        $get = $ctx->requete('GET', '/paiement.php');
        assert_same(302, $get['status']);
        assert_contains('connexion.php', $get['location']);

        $post = $ctx->postCommande('session-inexistante');
        assert_same(302, $post['status']);
        assert_contains('connexion.php', $post['location']);
    });
};
