<?php
declare(strict_types=1);

return static function (TestRunner $t, TestContext $ctx): void {
    $t->test('une erreur de carte est affichée sur la page dans un bloc alerte', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['numero_carte' => '123456789012345']);
        assert_same(200, $reponse['status'], 'La page paiement doit rester affichée');
        assert_contains('class="paiement-alert paiement-alert-erreur" role="alert"', $reponse['body'], 'Bloc alerte attendu');
        assert_contains('Le numéro de carte doit contenir exactement 16 chiffres.', $reponse['body']);
        assert_contains('Valider la commande', $reponse['body'], 'Le formulaire doit rester utilisable');
    });

    $t->test('une erreur de livraison est affichée sur la page', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['id_mode_livraison' => $ctx->autreLivraisonId]);
        assert_same(200, $reponse['status']);
        assert_contains('class="paiement-alert paiement-alert-erreur" role="alert"', $reponse['body']);
        assert_contains('Seul le retrait en magasin est disponible pour le moment.', $reponse['body']);
    });

    $t->test('une erreur de paiement n\'enregistre pas la commande ni ne vide le panier', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['cvv_carte' => '12']);
        assert_same(200, $reponse['status']);
        assert_contains('Le CVV doit contenir 3 ou 4 chiffres.', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient), 'Aucune commande ne doit être créée');

        $panier = $ctx->requete('GET', '/panier.php', [], $sid);
        assert_contains('Figurine', $panier['body'], 'Le panier doit être conservé après une erreur');
        assert_not_contains('Votre panier est vide', $panier['body']);
    });
};
