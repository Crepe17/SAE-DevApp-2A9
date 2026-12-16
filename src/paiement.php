<?php
session_start();
require_once 'connect.inc.php';

if (!isset($_SESSION['id_client'])) {
    // Session créée avant le correctif d'inscription : on rattrape l'id_client
    // depuis le nom en session s'il existe.
    if (isset($_SESSION['SImaginaire'])) {
        $stmt = $conn->prepare('SELECT id_client FROM client WHERE nom = ? AND actif = 1');
        $stmt->execute([$_SESSION['SImaginaire']]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $_SESSION['id_client'] = (int) $id;
        }
    }
}

if (!isset($_SESSION['id_client'])) {
    header('Location: connexion.php?msgErreur=' . urlencode('Connectez-vous pour passer commande'));
    exit();
}

$id_client = (int) $_SESSION['id_client'];

function prix_paiement(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

function lignes_du_panier(PDO $conn, array &$panier): array
{
    $ids = array_keys($panier);
    if ($ids === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare(
        "SELECT v.id_variante, v.id_produit, p.nom, p.prix_ttc, p.prix_solde, p.actif,
                t.libelle AS taille,
                COALESCE(s.quantite_actuelle, 0) AS stock,
                i.url AS image
           FROM variante_produit v
           JOIN produit p ON p.id_produit = v.id_produit
           JOIN taille t ON t.id_taille = v.id_taille
           LEFT JOIN stock s ON s.id_variante = v.id_variante
           LEFT JOIN image_produit i ON i.id_produit = v.id_produit AND i.ordre = 1
          WHERE v.id_variante IN ($placeholders)"
    );
    $stmt->execute($ids);

    $lignes = [];
    foreach ($stmt->fetchAll() as $ligne) {
        $id_variante = (int) $ligne['id_variante'];
        if (!$ligne['actif']) {
            unset($panier[$id_variante]);
            continue;
        }
        $quantite = (int) $panier[$id_variante];
        $stock = (int) $ligne['stock'];
        if ($quantite > $stock) {
            $quantite = max($stock, 1);
            $panier[$id_variante] = $quantite;
        }
        $prix = $ligne['prix_solde'] !== null ? (float) $ligne['prix_solde'] : (float) $ligne['prix_ttc'];
        $ligne['quantite'] = $quantite;
        $ligne['prix'] = $prix;
        $ligne['sous_total'] = $prix * $quantite;
        $lignes[] = $ligne;
    }
    return $lignes;
}

function verifier_code(PDO $conn, string $code, float $montant): array
{
    $stmt = $conn->prepare('SELECT id_code_promo, type_reduction, valeur, date_debut, date_fin, montant_min, usage_max
                               FROM code_promo WHERE code = UPPER(TRIM(?))');
    $stmt->execute([$code]);
    $promo = $stmt->fetch();

    if (!$promo) {
        return ['valide' => false, 'message' => 'Code promo inconnu.'];
    }

    $stmt = $conn->prepare("SELECT COUNT(*) FROM commande WHERE id_code_promo = ? AND statut <> 'ANNULEE'");
    $stmt->execute([(int) $promo['id_code_promo']]);
    $utilisations = (int) $stmt->fetchColumn();

    $aujourdhui = (new DateTime())->format('Y-m-d');
    if ($aujourdhui < $promo['date_debut']) {
        return ['valide' => false, 'message' => 'Ce code promo n\'est pas encore actif.'];
    }
    if ($aujourdhui > $promo['date_fin']) {
        return ['valide' => false, 'message' => 'Ce code promo a expiré.'];
    }
    if ($montant < (float) $promo['montant_min']) {
        return ['valide' => false, 'message' => 'Montant minimum requis : ' . prix_paiement((float) $promo['montant_min']) . '.'];
    }
    if ($promo['usage_max'] !== null && $utilisations >= (int) $promo['usage_max']) {
        return ['valide' => false, 'message' => 'Ce code promo a atteint sa limite d\'utilisation.'];
    }

    if ($promo['type_reduction'] === 'POURCENTAGE') {
        $reduction = round($montant * (float) $promo['valeur'] / 100, 2);
    } else {
        $reduction = min((float) $promo['valeur'], $montant);
    }

    return ['valide' => true, 'id' => (int) $promo['id_code_promo'], 'reduction' => $reduction,
            'message' => 'Code appliqué : ' . prix_paiement($reduction) . ' de réduction.'];
}

$_SESSION['panier'] = $_SESSION['panier'] ?? [];
$lignes = lignes_du_panier($conn, $_SESSION['panier']);

$sous_total = 0.0;
foreach ($lignes as $ligne) {
    $sous_total += $ligne['sous_total'];
}

$erreur = '';
$message_promo = '';

// ---------- Application / retrait du code promo ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appliquer_promo'])) {
    $code = trim((string) ($_POST['code'] ?? ''));
    unset($_SESSION['promo']);
    if ($code !== '') {
        $resultat = verifier_code($conn, $code, $sous_total);
        if ($resultat['valide']) {
            $_SESSION['promo'] = ['code' => strtoupper($code), 'id' => $resultat['id']];
            $message_promo = $resultat['message'];
        } else {
            $message_promo = $resultat['message'];
        }
    }
    header('Location: paiement.php' . ($message_promo !== '' ? '?promo=' . urlencode($message_promo) : ''));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retirer_promo'])) {
    unset($_SESSION['promo']);
    header('Location: paiement.php');
    exit();
}

$promo = null;
$remise = 0.0;
if (isset($_SESSION['promo'])) {
    $resultat = verifier_code($conn, $_SESSION['promo']['code'], $sous_total);
    if ($resultat['valide']) {
        $promo = $_SESSION['promo'];
        $promo['reduction'] = $resultat['reduction'];
        $remise = $resultat['reduction'];
    } else {
        unset($_SESSION['promo']);
        $message_promo = $resultat['message'];
    }
}

if (isset($_GET['promo']) && $message_promo === '') {
    $message_promo = (string) $_GET['promo'];
}

// ---------- Confirmation de commande ----------
$commande = null;
if (isset($_GET['cmd'])) {
    $stmt = $conn->prepare(
        "SELECT c.id_commande, c.date_commande, c.statut, c.total_ttc, c.remise, c.frais_port,
                ml.libelle AS livraison, p2.libelle AS paiement, pa.statut AS statut_paiement,
                li.date_livraison_estimee
           FROM commande c
           JOIN mode_livraison ml ON ml.id_mode_livraison = c.id_mode_livraison
           JOIN paiement pa ON pa.id_commande = c.id_commande
           JOIN mode_paiement p2 ON p2.id_mode_paiement = pa.id_mode_paiement
           JOIN livraison li ON li.id_commande = c.id_commande
          WHERE c.id_commande = ? AND c.id_client = ?"
    );
    $stmt->execute([(int) $_GET['cmd'], $id_client]);
    $commande = $stmt->fetch();

    if ($commande) {
        $stmt = $conn->prepare(
            "SELECT lc.quantite, lc.prix_unitaire_ttc, p.nom, t.libelle AS taille
               FROM ligne_commande lc
               JOIN variante_produit v ON v.id_variante = lc.id_variante
               JOIN produit p ON p.id_produit = v.id_produit
               JOIN taille t ON t.id_taille = v.id_taille
              WHERE lc.id_commande = ?"
        );
        $stmt->execute([(int) $commande['id_commande']]);
        $commande['lignes'] = $stmt->fetchAll();
    }
}

// ---------- Création de la commande ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'commande') {
    if ($lignes === []) {
        header('Location: panier.php');
        exit();
    }

    $id_adresse = (int) ($_POST['id_adresse'] ?? 0);
    $id_mode_livraison = (int) ($_POST['id_mode_livraison'] ?? 0);
    $id_mode_paiement = (int) ($_POST['id_mode_paiement'] ?? 0);

    // Vérification de l'adresse de livraison
    $stmt = $conn->prepare('SELECT id_adresse FROM adresse WHERE id_adresse = ? AND id_client = ? AND type_adresse = \'LIVRAISON\'');
    $stmt->execute([$id_adresse, $id_client]);
    if (!$stmt->fetchColumn()) {
        $erreur = 'Adresse de livraison invalide.';
    }

    // Mode de livraison
    $stmt = $conn->prepare('SELECT libelle, delai_max_jours, cout, seuil_gratuite FROM mode_livraison WHERE id_mode_livraison = ?');
    $stmt->execute([$id_mode_livraison]);
    $livraison = $stmt->fetch();
    if (!$livraison && $erreur === '') {
        $erreur = 'Mode de livraison invalide.';
    }

    // Mode de paiement
    $stmt = $conn->prepare('SELECT libelle FROM mode_paiement WHERE id_mode_paiement = ?');
    $stmt->execute([$id_mode_paiement]);
    $paiement_libelle = $stmt->fetchColumn();
    if (!$paiement_libelle && $erreur === '') {
        $erreur = 'Mode de paiement invalide.';
    }

    if ($erreur === '') {
        // Adresse de facturation : celle du client s'il en a une, sinon l'adresse de livraison
        $stmt = $conn->prepare('SELECT id_adresse FROM adresse WHERE id_client = ? AND type_adresse = \'FACTURATION\' ORDER BY par_defaut DESC, id_adresse LIMIT 1');
        $stmt->execute([$id_client]);
        $id_facturation = $stmt->fetchColumn() ?: $id_adresse;

        // Frais de port (gratuits au-dessus du seuil)
        $frais_port = (float) $livraison['cout'];
        if ($livraison['seuil_gratuite'] !== null && $sous_total >= (float) $livraison['seuil_gratuite']) {
            $frais_port = 0.0;
        }

        $total = max($sous_total - $remise, 0) + $frais_port;
        if ($total <= 0) {
            $erreur = 'Le montant de la commande doit être supérieur à 0.';
        }
    }

    if ($erreur === '') {
        $conn->beginTransaction();
        try {
            $stmt = $conn->prepare(
                'INSERT INTO commande (id_client, id_adresse_livraison, id_adresse_facturation, id_mode_livraison,
                                       id_code_promo, remise, frais_port, total_ttc, statut)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'EN_ATTENTE_PAIEMENT\')'
            );
            $stmt->execute([$id_client, $id_adresse, $id_facturation, $id_mode_livraison,
                            $promo['id'] ?? null, $remise, $frais_port, $total]);
            $id_commande = (int) $conn->lastInsertId();

            $stmt = $conn->prepare('INSERT INTO ligne_commande (id_commande, id_variante, quantite, prix_unitaire_ttc)
                                    VALUES (?, ?, ?, ?)');
            $stmt_dec = $conn->prepare('UPDATE stock SET quantite_actuelle = quantite_actuelle - ?
                                         WHERE id_variante = ? AND quantite_actuelle >= ?');
            foreach ($lignes as $ligne) {
                $stmt->execute([$id_commande, $ligne['id_variante'], $ligne['quantite'], $ligne['prix']]);
                $stmt_dec->execute([$ligne['quantite'], $ligne['id_variante'], $ligne['quantite']]);
                if ($stmt_dec->rowCount() === 0) {
                    throw new RuntimeException('Stock insuffisant pour ' . $ligne['nom'] . '.');
                }
            }

            // Paiement simulé : CB et PayPal sont validés immédiatement,
            // le virement reste en attente.
            $statut_paiement = $paiement_libelle === 'VIREMENT' ? 'EN_ATTENTE' : 'VALIDE';
            $reference = $statut_paiement === 'VALIDE'
                ? 'SIM-' . strtoupper(bin2hex(random_bytes(6)))
                : null;

            $stmt = $conn->prepare('INSERT INTO paiement (id_commande, id_mode_paiement, montant, statut, reference_transaction, date_paiement)
                                    VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$id_commande, $id_mode_paiement, $total, $statut_paiement, $reference,
                            $statut_paiement === 'VALIDE' ? date('Y-m-d H:i:s') : null]);

            if ($statut_paiement === 'VALIDE') {
                $conn->prepare("UPDATE commande SET statut = 'VALIDEE' WHERE id_commande = ?")
                     ->execute([$id_commande]);
            }

            $stmt = $conn->prepare('INSERT INTO livraison (id_commande, date_livraison_estimee)
                                    VALUES (?, DATE_ADD(CURDATE(), INTERVAL ? DAY))');
            $stmt->execute([$id_commande, $livraison['delai_max_jours']]);

            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollBack();
            $erreur = 'La commande n\'a pas pu être créée : ' . $e->getMessage();
        }
    }

    if ($erreur === '') {
        $_SESSION['panier'] = [];
        unset($_SESSION['promo']);
        header('Location: paiement.php?cmd=' . $id_commande . '&ok=1');
        exit();
    }

    // Recharger les données après échec
    $lignes = lignes_du_panier($conn, $_SESSION['panier']);
    $sous_total = 0.0;
    foreach ($lignes as $ligne) {
        $sous_total += $ligne['sous_total'];
    }
}

$adresses = $conn->prepare('SELECT id_adresse, destinataire, ligne1, ligne2, code_postal, ville, par_defaut
                               FROM adresse WHERE id_client = ? AND type_adresse = \'LIVRAISON\'
                              ORDER BY par_defaut DESC, id_adresse');
$adresses->execute([$id_client]);
$adresses = $adresses->fetchAll();

$modes_livraison = $conn->query('SELECT id_mode_livraison, libelle, delai_min_jours, delai_max_jours, cout, seuil_gratuite
                                    FROM mode_livraison ORDER BY cout')->fetchAll();

$modes_paiement = $conn->query('SELECT id_mode_paiement, libelle FROM mode_paiement ORDER BY id_mode_paiement')->fetchAll();

include('includes/header.php');
?>
<link rel="stylesheet" href="css/paiement.css">

<main class="wrap paiement">

    <nav class="breadcrumb" aria-label="Fil d'Ariane">
        <a href="index.php">Accueil</a> / <a href="panier.php">Panier</a> / <span>Paiement</span>
    </nav>

    <?php if ($commande) { ?>
        <div class="page-head">
            <h1>Commande confirmée</h1>
            <p class="label">N° <?= (int) $commande['id_commande'] ?></p>
        </div>

        <?php if (isset($_GET['ok'])) { ?>
            <p class="paiement-alert paiement-alert-ok">Merci, votre commande est enregistrée.</p>
        <?php } ?>

        <div class="paiement-layout">
            <section class="paiement-recap-commande">
                <h2>Détail de la commande</h2>
                <?php foreach ($commande['lignes'] as $l) { ?>
                    <div class="paiement-recap-ligne">
                        <span><?= (int) $l['quantite'] ?> × <?= htmlspecialchars($l['nom']) ?>
                              <span class="label">(taille <?= htmlspecialchars($l['taille']) ?>)</span></span>
                        <span><?= prix_paiement($l['prix_unitaire_ttc'] * $l['quantite']) ?></span>
                    </div>
                <?php } ?>
                <?php if ((float) $commande['remise'] > 0) { ?>
                    <div class="paiement-recap-ligne">
                        <span>Remise</span>
                        <span>-<?= prix_paiement($commande['remise']) ?></span>
                    </div>
                <?php } ?>
                <div class="paiement-recap-ligne">
                    <span>Livraison (<?= htmlspecialchars($commande['livraison']) ?>)</span>
                    <span><?= (float) $commande['frais_port'] > 0 ? prix_paiement($commande['frais_port']) : 'Offerte' ?></span>
                </div>
                <div class="paiement-recap-ligne paiement-recap-total">
                    <strong>Total TTC</strong>
                    <strong><?= prix_paiement($commande['total_ttc']) ?></strong>
                </div>
                <p class="muted small">
                    Paiement par <?= htmlspecialchars($commande['paiement']) ?> —
                    <?= $commande['statut_paiement'] === 'VALIDE' ? 'validé' : 'en attente' ?>.
                    <?php if ($commande['date_livraison_estimee']) { ?>
                        Livraison estimée le <?= date('d/m/Y', strtotime($commande['date_livraison_estimee'])) ?>.
                    <?php } ?>
                </p>
                <a class="btn" href="catalogue.php">Continuer mes achats <span>↗</span></a>
            </section>
        </div>

    <?php } elseif ($lignes === []) { ?>
        <div class="page-head">
            <h1>Paiement</h1>
        </div>
        <div class="paiement-vide">
            <p class="muted">Votre panier est vide, impossible de passer commande.</p>
            <a class="btn" href="catalogue.php">Voir le catalogue <span>↗</span></a>
        </div>

    <?php } else { ?>
        <div class="page-head">
            <h1>Paiement</h1>
            <p class="label"><?= array_sum(array_column($lignes, 'quantite')) ?> article(s)</p>
        </div>

        <?php if ($erreur !== '') { ?>
            <p class="paiement-alert paiement-alert-erreur"><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <form method="post" action="paiement.php" class="paiement-layout">
            <input type="hidden" name="action" value="commande">

            <div class="paiement-colonne">

                <section class="paiement-bloc">
                    <h2>1. Adresse de livraison</h2>
                    <?php if ($adresses === []) { ?>
                        <p class="muted small">Aucune adresse enregistrée. Contactez-nous pour ajouter une adresse avant de commander.</p>
                    <?php } ?>
                    <?php foreach ($adresses as $a) { ?>
                        <label class="paiement-choix">
                            <input type="radio" name="id_adresse" value="<?= (int) $a['id_adresse'] ?>"
                                   <?php if ($a['par_defaut'] ?? false) echo 'checked'; ?>>
                            <span>
                                <strong><?= htmlspecialchars($a['destinataire']) ?></strong><br>
                                <?= htmlspecialchars($a['ligne1']) ?><?= $a['ligne2'] ? '<br>' . htmlspecialchars($a['ligne2']) : '' ?><br>
                                <?= htmlspecialchars($a['code_postal']) ?> <?= htmlspecialchars($a['ville']) ?>
                            </span>
                        </label>
                    <?php } ?>
                </section>

                <section class="paiement-bloc">
                    <h2>2. Mode de livraison</h2>
                    <?php foreach ($modes_livraison as $i => $m) { ?>
                        <?php
                        $cout = (float) $m['cout'];
                        $gratuit = $m['seuil_gratuite'] !== null && $sous_total >= (float) $m['seuil_gratuite'];
                        ?>
                        <label class="paiement-choix">
                            <input type="radio" name="id_mode_livraison" value="<?= (int) $m['id_mode_livraison'] ?>"
                                   data-cout="<?= $gratuit || $cout == 0 ? 0 : $cout ?>" <?php if ($i === 0) echo 'checked'; ?>>
                            <span>
                                <strong><?= htmlspecialchars($m['libelle']) ?></strong>
                                <span class="muted small">
                                    — <?= (int) $m['delai_min_jours'] === (int) $m['delai_max_jours']
                                        ? 'sous ' . (int) $m['delai_min_jours'] . ' j'
                                        : 'sous ' . $m['delai_min_jours'] . ' à ' . $m['delai_max_jours'] . ' j' ?>
                                </span>
                                <span class="paiement-cout"><?= $gratuit || $cout == 0 ? 'Offerte' : prix_paiement($cout) ?></span>
                            </span>
                        </label>
                    <?php } ?>
                </section>

                <section class="paiement-bloc">
                    <h2>3. Mode de paiement</h2>
                    <?php foreach ($modes_paiement as $i => $m) { ?>
                        <label class="paiement-choix">
                            <input type="radio" name="id_mode_paiement" value="<?= (int) $m['id_mode_paiement'] ?>" <?php if ($i === 0) echo 'checked'; ?>>
                            <span><?= htmlspecialchars($m['libelle']) ?></span>
                        </label>
                    <?php } ?>
                    <p class="muted small">Paiement simulé : aucune donnée bancaire n'est demandée ni stockée.</p>
                </section>

            </div>

            <aside class="paiement-recap">
                <h2>Récapitulatif</h2>
                <?php foreach ($lignes as $ligne) { ?>
                    <div class="paiement-recap-ligne">
                        <span><?= (int) $ligne['quantite'] ?> × <?= htmlspecialchars($ligne['nom']) ?></span>
                        <span><?= prix_paiement($ligne['sous_total']) ?></span>
                    </div>
                <?php } ?>

                <div class="paiement-promo">
                    <?php if ($promo) { ?>
                        <div class="paiement-recap-ligne">
                            <span>Code <?= htmlspecialchars($promo['code']) ?></span>
                            <span>-<?= prix_paiement($promo['reduction']) ?></span>
                        </div>
                        <button type="submit" class="paiement-lien" name="retirer_promo" value="1">Retirer le code</button>
                    <?php } else { ?>
                        <div class="paiement-promo-champ">
                            <label class="sr-only" for="code-promo">Code promo</label>
                            <input id="code-promo" type="text" name="code" placeholder="Code promo" maxlength="30">
                            <button type="submit" name="appliquer_promo" value="1">Appliquer</button>
                        </div>
                    <?php } ?>
                </div>

                <?php if ($message_promo !== '') { ?>
                    <p class="small <?= strpos($message_promo, 'Code appliqué') === 0 ? 'paiement-ok' : 'paiement-erreur-text' ?>">
                        <?= htmlspecialchars($message_promo) ?>
                    </p>
                <?php } ?>

                <div class="paiement-recap-ligne">
                    <span>Sous-total</span>
                    <span><?= prix_paiement($sous_total) ?></span>
                </div>
                <div class="paiement-recap-ligne paiement-recap-total">
                    <strong>Total</strong>
                    <strong id="paiement-total" data-base="<?= htmlspecialchars($sous_total - $remise, ENT_QUOTES) ?>"><?= prix_paiement($sous_total - $remise) ?></strong>
                </div>
                <p class="muted small">Les frais de port sont ajoutés selon le mode choisi.</p>
                <button type="submit" class="btn paiement-valider" <?= $adresses === [] ? 'disabled' : '' ?>>
                    Valider la commande <span>↗</span>
                </button>
                <script>
                    (function () {
                        var total = document.getElementById('paiement-total');
                        if (!total) return;
                        var base = parseFloat(total.dataset.base) || 0;
                        function maj() {
                            var coche = document.querySelector('input[name="id_mode_livraison"]:checked');
                            var port = coche ? parseFloat(coche.dataset.cout) || 0 : 0;
                            total.textContent = (base + port).toFixed(2).replace('.', ',') + ' €';
                        }
                        document.querySelectorAll('input[name="id_mode_livraison"]').forEach(function (r) {
                            r.addEventListener('change', maj);
                        });
                        maj();
                    })();
                </script>
            </aside>
        </form>
    <?php } ?>

</main>
<?php
include('includes/footer.php');
?>