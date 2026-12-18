<?php
declare(strict_types=1);

return static function (TestRunner $t, TestContext $ctx): void {
    $t->test('seul le mode retrait en magasin est proposé', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->requete('GET', '/paiement.php', [], $sid);
        assert_contains('Retrait en magasin', $reponse['body']);
        foreach (['Standard', 'Express 24 h', 'Point relais'] as $autreMode) {
            assert_not_contains($autreMode, $reponse['body'], 'Autre mode de livraison affiché');
        }
        assert_same(
            1,
            substr_count($reponse['body'], '<input type="radio" name="id_mode_livraison"'),
            'Un seul choix de livraison attendu'
        );
    });

    $t->test('un autre mode de livraison est refusé', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid, ['id_mode_livraison' => $ctx->autreLivraisonId]);
        assert_same(200, $reponse['status']);
        assert_contains('Seul le retrait en magasin est disponible', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($idClient));
        assert_true($ctx->stockVariante($ctx->varianteId) <= $ctx->stockInitial, 'Stock non modifié');
    });

    $t->test('sans adresse la commande est validée avec une adresse de retrait automatique', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient(false, false);
        assert_same([], $ctx->idsAdresses($idClient), 'Le client ne doit avoir aucune adresse');
        $sid = $ctx->creerSession($idClient);

        $get = $ctx->requete('GET', '/paiement.php', [], $sid);
        assert_contains('Aucune adresse enregistrée', $get['body']);
        assert_contains('<button type="submit" class="btn paiement-valider">', $get['body'], 'Bouton de validation actif');

        $reponse = $ctx->postCommande($sid, ['id_adresse' => 0]);
        assert_same(302, $reponse['status'], 'Commande sans adresse préalable acceptée');

        $commande = $ctx->derniereCommande($idClient);
        assert_true($commande !== false, 'Commande absente');
        assert_same('VALIDEE', $commande['statut']);
        $adresses = $ctx->idsAdresses($idClient);
        assert_same(1, count($adresses), 'Une adresse de retrait créée');
        assert_same($adresses[0], (int) $commande['id_adresse_livraison']);
        assert_same($adresses[0], (int) $commande['id_adresse_facturation']);

        $stmt = $ctx->db->prepare('SELECT * FROM adresse WHERE id_adresse = ?');
        $stmt->execute([$adresses[0]]);
        $adresse = $stmt->fetch(PDO::FETCH_ASSOC);
        assert_same('Retrait en magasin', $adresse['ligne1']);
        assert_same('75000', $adresse['code_postal']);
        assert_same('Paris', $adresse['ville']);
        assert_same('France', $adresse['pays']);
        assert_same(1, (int) $adresse['par_defaut']);
    });

    $t->test('l\'adresse d\'un autre client est refusée', static function () use ($ctx) {
        $clientA = $ctx->nouveauClient();
        $clientB = $ctx->nouveauClient();
        $adresseB = $ctx->adresseParDefaut($clientB);
        $sid = $ctx->creerSession($clientA);

        $reponse = $ctx->postCommande($sid, ['id_adresse' => $adresseB]);
        assert_same(200, $reponse['status']);
        assert_contains('Adresse de livraison invalide', $reponse['body']);
        assert_same(0, $ctx->nbCommandes($clientA));
    });

    $t->test('l\'adresse par défaut du client est utilisée si aucune n\'est envoyée', static function () use ($ctx) {
        $idClient = $ctx->nouveauClient();
        $adresseDefaut = $ctx->adresseParDefaut($idClient);
        $sid = $ctx->creerSession($idClient);

        $reponse = $ctx->postCommande($sid);
        assert_same(302, $reponse['status']);
        $commande = $ctx->derniereCommande($idClient);
        assert_same($adresseDefaut, (int) $commande['id_adresse_livraison']);
    });

    $t->test('la confirmation d\'une commande d\'un autre client n\'est pas accessible', static function () use ($ctx) {
        $clientA = $ctx->nouveauClient();
        $clientB = $ctx->nouveauClient();
        $sidA = $ctx->creerSession($clientA);
        $reponse = $ctx->postCommande($sidA);
        $idCommande = $ctx->idCommandeDepuisLocation($reponse['location']);

        $sidB = $ctx->creerSession($clientB, []);
        $consultation = $ctx->requete('GET', '/paiement.php?cmd=' . $idCommande, [], $sidB);
        assert_same(200, $consultation['status']);
        assert_not_contains('Commande confirmée', $consultation['body'], 'La commande ne doit pas être visible');
        assert_not_contains('Détail de la commande', $consultation['body']);
    });
};
