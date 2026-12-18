<?php
declare(strict_types=1);

return static function (TestRunner $t, TestContext $ctx): void {
    $t->test('le formulaire CB et les champs de carte sont affichés', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->requete('GET', '/paiement.php', [], $sid);
        assert_same(200, $reponse['status'], 'Statut HTTP');
        foreach (['titulaire_carte', 'numero_carte', 'expiration_carte', 'cvv_carte', 'garder_carte'] as $champ) {
            assert_contains('name="' . $champ . '"', $reponse['body'], 'Champ de carte manquant');
        }
        assert_contains('Retrait en magasin', $reponse['body'], 'Mode de livraison retrait');
        assert_not_contains('paiement-alert-erreur', $reponse['body'], 'Aucune erreur attendue');
    });

    $t->test('accepte une carte de 16 chiffres sans contrôle de Luhn', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);
        $avantCartes = $ctx->nbCartes($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '1234567890123456']);
        assert_same(302, $reponse['status'], 'La commande doit être validée');
        assert_contains('paiement.php?cmd=', $reponse['location'], 'Redirection confirmation');

        $commande = $ctx->derniereCommande($idClient);
        assert_true($commande !== false, 'Commande absente');
        assert_same('VALIDEE', $commande['statut'], 'Statut de la commande');
        assert_same($avantCartes, $ctx->nbCartes($idClient), 'Aucune carte ne doit être enregistrée sans case cochée');
    });

    $t->test('accepte un numéro avec espaces et tirets', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '1234-5678 9012 3456']);
        assert_same(302, $reponse['status'], 'Numéro formaté refusé');
        assert_same(1, $ctx->nbCommandes($idClient), 'Commande non créée');
    });

    $t->test('accepte une expiration compacte sans slash (0629)', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);
        $expiration = (new DateTime('+2 years'))->format('my');

        $reponse = $ctx->postCommande($sid, ['expiration_carte' => $expiration]);
        assert_same(302, $reponse['status'], 'Expiration compacte refusée');
        assert_same(1, $ctx->nbCommandes($idClient), 'Commande non créée');
    });

    $t->test('accepte un CVV de 4 chiffres', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['cvv_carte' => '1234']);
        assert_same(302, $reponse['status'], 'CVV 4 chiffres refusé');
    });

    $t->test('refuse un numéro de 15 chiffres', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '123456789012345']);
        assert_same(200, $reponse['status'], 'La page doit rester affichée avec erreur');
        assert_contains('exactement 16 chiffres', $reponse['body'], 'Message d\'erreur attendu');
        assert_same(0, $ctx->nbCommandes($idClient), 'Aucune commande ne doit être créée');
    });

    $t->test('refuse un numéro de 17 chiffres', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '12345678901234567']);
        assert_same(200, $reponse['status']);
        assert_contains('exactement 16 chiffres', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('refuse un numéro contenant des lettres', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '1234abcd5678efgh']);
        assert_same(200, $reponse['status']);
        assert_contains('exactement 16 chiffres', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('refuse un titulaire vide', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['titulaire_carte' => '   ']);
        assert_same(200, $reponse['status']);
        assert_contains('titulaire de la carte est obligatoire', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('refuse une carte expirée', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['expiration_carte' => '01/20']);
        assert_same(200, $reponse['status']);
        assert_contains('Carte bancaire expirée', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('refuse une date d\'expiration invalide', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['expiration_carte' => '13/30']);
        assert_same(200, $reponse['status']);
        assert_contains('format MM/AA', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });

    $t->test('refuse un CVV invalide', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['cvv_carte' => '12']);
        assert_same(200, $reponse['status']);
        assert_contains('CVV doit contenir 3 ou 4 chiffres', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
    });
};
