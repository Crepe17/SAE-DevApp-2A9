<?php
session_start();
require_once 'connect.inc.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare('SELECT p.*, m.nom AS marque, l.nom AS licence
                          FROM produit p
                          JOIN marque m ON m.id_marque = p.id_marque
                          LEFT JOIN produit_licence pl ON pl.id_produit = p.id_produit
                          LEFT JOIN licence l ON l.id_licence = pl.id_licence
                         WHERE p.id_produit = ? AND p.actif = 1');
$stmt->execute([$id]);
$produit = $stmt->fetch();

if (!$produit) {
    include("includes/header.php");
    echo '<main class="wrap product-page"><h1>Produit introuvable</h1><a href="catalogue.php">Retour au catalogue</a></main>';
    include("includes/footer.php");
    exit();
}

$stmt = $conn->prepare('SELECT url FROM image_produit WHERE id_produit = ? ORDER BY ordre LIMIT 1');
$stmt->execute([$id]);
$image = $stmt->fetchColumn();

$stmt = $conn->prepare('SELECT v.id_variante, t.libelle AS taille, c.libelle AS coloris,
                               COALESCE(s.quantite_actuelle, 0) AS stock
                          FROM variante_produit v
                          JOIN taille t ON t.id_taille = v.id_taille
                          JOIN coloris c ON c.id_coloris = v.id_coloris
                          LEFT JOIN stock s ON s.id_variante = v.id_variante
                         WHERE v.id_produit = ?
                         ORDER BY t.id_taille');
$stmt->execute([$id]);
$variantes = $stmt->fetchAll();

$stock_total = 0;
foreach ($variantes as $v) {
    $stock_total += $v['stock'];
}

$message = '';
$erreur = '';
$message_avis = '';
$erreur_avis = '';

$a_achete = false;
$deja_avis = false;
if (isset($_SESSION['id_client'])) {
    $stmt = $conn->prepare("SELECT COUNT(*)
                              FROM commande c
                              JOIN ligne_commande lc ON lc.id_commande = c.id_commande
                              JOIN variante_produit v ON v.id_variante = lc.id_variante
                              JOIN livraison li ON li.id_commande = c.id_commande
                             WHERE c.id_client = ? AND v.id_produit = ? AND c.statut = 'VALIDEE' AND li.statut = 'LIVREE'");
    $stmt->execute([$_SESSION['id_client'], $id]);
    $a_achete = $stmt->fetchColumn() > 0;

    $stmt = $conn->prepare('SELECT COUNT(*) FROM avis WHERE id_client = ? AND id_produit = ?');
    $stmt->execute([$_SESSION['id_client'], $id]);
    $deja_avis = $stmt->fetchColumn() > 0;
}

if (($_GET['avis'] ?? '') == 'ok') {
    $message_avis = 'Merci, votre avis a été publié.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($_POST['action'] ?? '') == 'avis') {
    $note = (int) ($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (!isset($_SESSION['id_client'])) {
        $erreur_avis = 'Connectez-vous pour donner votre avis.';
    } elseif (!$a_achete) {
        $erreur_avis = 'Vous pourrez donner votre avis après réception de ce produit.';
    } elseif ($deja_avis) {
        $erreur_avis = 'Vous avez déjà donné votre avis sur ce produit.';
    } elseif ($note < 1 || $note > 5) {
        $erreur_avis = 'Choisissez une note entre 1 et 5.';
    } else {
        try {
            $stmt = $conn->prepare('INSERT INTO avis (id_client, id_produit, note, commentaire) VALUES (?, ?, ?, ?)');
            $stmt->execute([$_SESSION['id_client'], $id, $note, substr($commentaire, 0, 1000)]);
            header('Location: produit.php?id=' . (int) $id . '&avis=ok#product-reviews');
            exit();
        } catch (PDOException $e) {
            $erreur_avis = 'Vous avez déjà donné votre avis sur ce produit.';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_variante = $_POST['id_variante'] ?? '';
    $quantite = (int) ($_POST['quantite'] ?? 1);

    $stmt = $conn->prepare('SELECT COALESCE(s.quantite_actuelle, 0) AS stock, t.libelle AS taille
                              FROM variante_produit v
                              JOIN taille t ON t.id_taille = v.id_taille
                              LEFT JOIN stock s ON s.id_variante = v.id_variante
                             WHERE v.id_variante = ? AND v.id_produit = ?');
    $stmt->execute([$id_variante, $id]);
    $choix = $stmt->fetch();

    if (!$choix) {
        $erreur = 'Veuillez choisir une taille.';
    } elseif ($quantite < 1) {
        $erreur = 'La quantité doit être au moins 1.';
    } elseif ($quantite > $choix['stock']) {
        $erreur = 'Stock insuffisant : il reste ' . $choix['stock'] . ' article(s) en taille ' . $choix['taille'] . '.';
    } else {
        $_SESSION['panier'][$id_variante] = ($_SESSION['panier'][$id_variante] ?? 0) + $quantite;
        $message = $quantite . ' article(s) ajouté(s) au panier en taille ' . $choix['taille'] . '.';
    }
}

$stmt = $conn->prepare('SELECT a.note, a.commentaire, a.date_avis, cl.prenom, cl.nom
                          FROM avis a
                          JOIN client cl ON cl.id_client = a.id_client
                         WHERE a.id_produit = ?
                         ORDER BY a.date_avis DESC');
$stmt->execute([$id]);
$avis = $stmt->fetchAll();

$moyenne = 0;
if (count($avis) > 0) {
    $total = 0;
    foreach ($avis as $a) {
        $total += $a['note'];
    }
    $moyenne = round($total / count($avis), 1);
}

$dans_souhaits = false;
if (isset($_SESSION['id_client'])) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM liste_souhait WHERE id_client = ? AND id_produit = ?');
    $stmt->execute([$_SESSION['id_client'], $id]);
    $dans_souhaits = $stmt->fetchColumn() > 0;
}

$prix = $produit['prix_solde'] ?? $produit['prix_ttc'];

include("includes/header.php");
?>
<link rel="stylesheet" href="css/produit.css">

<main class="wrap product-page">

    <nav class="product-breadcrumb">
        <a href="index.php">Accueil</a> / <a href="catalogue.php">Catalogue</a> / <span><?= htmlspecialchars($produit['nom']) ?></span>
    </nav>

    <section class="product-layout">

        <div class="product-gallery">
            <div class="product-main-image">
                <?php if ($image) { ?>
                    <img src="assets/<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>">
                <?php } ?>
            </div>
        </div>

        <div class="product-information">

            <div class="product-topline">
                <span class="label"><?= htmlspecialchars($produit['licence'] ?? '') ?></span>
                <span class="product-reference">RÉF. <?= htmlspecialchars($produit['reference']) ?></span>
            </div>

            <h1><?= htmlspecialchars($produit['nom']) ?></h1>

            <div class="product-rating">
                <?php if (count($avis) > 0) { ?>
                    <span class="stars"><?= str_repeat('★', round($moyenne)) . str_repeat('☆', 5 - round($moyenne)) ?></span>
                    <strong><?= $moyenne ?>/5</strong>
                    <a href="#product-reviews"><?= count($avis) ?> avis</a>
                <?php } else { ?>
                    <a href="#product-reviews">Pas encore d'avis</a>
                <?php } ?>
            </div>

            <div class="product-price-block">
                <span class="product-price"><?= number_format($prix, 2, ',', ' ') ?> €</span>
                <span class="product-tax">Prix TTC</span>
            </div>

            <p class="product-description"><?= htmlspecialchars($produit['description_courte']) ?></p>

            <div class="product-availability">
                <?php if ($stock_total == 0) { ?>
                    <strong style="color: #ff6b6b;">Rupture de stock</strong>
                <?php } else { ?>
                    <span class="availability-dot"></span>
                    <span>En stock</span>
                    <span class="availability-detail">— Expédition sous 48 h</span>
                <?php } ?>
            </div>

            <?php if ($message != '') { ?>
                <p style="color: #6bd68b;"><?= htmlspecialchars($message) ?></p>
            <?php } ?>
            <?php if ($erreur != '') { ?>
                <p style="color: #ff6b6b;"><?= htmlspecialchars($erreur) ?></p>
            <?php } ?>

            <form method="post" action="produit.php?id=<?= $produit['id_produit'] ?>">

                <p class="label">Choisir une taille</p>
                <div class="product-sizes">
                    <?php foreach ($variantes as $v) { ?>
                        <label>
                            <input type="radio" name="id_variante" value="<?= $v['id_variante'] ?>"
                                   <?php if ($v['stock'] == 0) echo 'disabled'; ?>
                                   <?php if (count($variantes) == 1 && $v['stock'] > 0) echo 'checked'; ?>>
                            <?= htmlspecialchars($v['taille']) ?>
                            <?php if ($v['stock'] == 0) { ?>
                                (épuisé)
                            <?php } elseif ($v['stock'] <= 5) { ?>
                                (plus que <?= $v['stock'] ?>)
                            <?php } ?>
                        </label>
                    <?php } ?>
                </div>

                <div class="product-actions">
                    <div class="product-quantity">
                        <input type="number" name="quantite" value="1" min="1" aria-label="Quantité">
                    </div>

                    <button type="submit" class="product-add-button" <?php if ($stock_total == 0) echo 'disabled'; ?>>
                        <?php if ($stock_total == 0) { ?>
                            Indisponible
                        <?php } else { ?>
                            Ajouter au panier <span>↗</span>
                        <?php } ?>
                    </button>
                </div>

            </form>

            <form method="post" action="souhaits.php">
                <input type="hidden" name="id_produit" value="<?= $produit['id_produit'] ?>">
                <input type="hidden" name="retour" value="produit">
                <?php if ($dans_souhaits) { ?>
                    <input type="hidden" name="action" value="retirer">
                    <button type="submit" class="product-wishlist">♥ Retirer de ma liste de souhaits</button>
                <?php } else { ?>
                    <input type="hidden" name="action" value="ajouter">
                    <button type="submit" class="product-wishlist">♡ Ajouter à ma liste de souhaits</button>
                <?php } ?>
            </form>

        </div>

    </section>

    <section class="section product-specifications">
        <div class="product-specification-list">
            <div class="specification-row">
                <span>Licence</span>
                <strong><?= htmlspecialchars($produit['licence'] ?? '-') ?></strong>
            </div>
            <div class="specification-row">
                <span>Fabricant</span>
                <strong><?= htmlspecialchars($produit['marque']) ?></strong>
            </div>
            <div class="specification-row">
                <span>Référence</span>
                <strong><?= htmlspecialchars($produit['reference']) ?></strong>
            </div>
        </div>
    </section>

    <section class="section product-reviews" id="product-reviews">
        <h2>Avis clients</h2>

        <?php if ($message_avis != '') { ?>
            <p style="color: #6bd68b;"><?= htmlspecialchars($message_avis) ?></p>
        <?php } ?>
        <?php if ($erreur_avis != '') { ?>
            <p style="color: #ff6b6b;"><?= htmlspecialchars($erreur_avis) ?></p>
        <?php } ?>

        <div class="product-reviews-grid">
            <div class="product-rating-summary">
                <?php if (count($avis) > 0) { ?>
                    <strong><?= $moyenne ?>/5</strong>
                    <span class="stars"><?= str_repeat('★', round($moyenne)) . str_repeat('☆', 5 - round($moyenne)) ?></span>
                    <span><?= count($avis) ?> avis</span>
                <?php } else { ?>
                    <span>Pas encore d'avis</span>
                <?php } ?>
            </div>

            <?php foreach ($avis as $a) { ?>
                <article class="product-review">
                    <span class="stars"><?= str_repeat('★', $a['note']) . str_repeat('☆', 5 - $a['note']) ?></span>
                    <p><?= htmlspecialchars($a['commentaire'] ?? '') ?></p>
                    <footer>
                        <?= htmlspecialchars($a['prenom']) ?> <?= htmlspecialchars(strtoupper(substr($a['nom'], 0, 1))) ?>.
                        <span>·</span> <?= date('d/m/Y', strtotime($a['date_avis'])) ?>
                        <span>·</span> Achat vérifié
                    </footer>
                </article>
            <?php } ?>
        </div>

        <?php if (!isset($_SESSION['id_client'])) { ?>
            <p class="muted"><a href="connexion.php">Connectez-vous</a> pour donner votre avis.</p>
        <?php } elseif (!$a_achete) { ?>
            <p class="muted">Vous pourrez donner votre avis après réception de ce produit.</p>
        <?php } elseif ($deja_avis) { ?>
            <p class="muted">Merci, vous avez déjà donné votre avis.</p>
        <?php } else { ?>
            <form method="post" action="produit.php?id=<?= $produit['id_produit'] ?>">
                <input type="hidden" name="action" value="avis">
                <p class="label">Donner mon avis</p>
                <select name="note" required>
                    <option value="">Votre note</option>
                    <?php for ($n = 5; $n >= 1; $n--) { ?>
                        <option value="<?= $n ?>"><?= str_repeat('★', $n) ?> (<?= $n ?>/5)</option>
                    <?php } ?>
                </select>
                <textarea name="commentaire" rows="4" maxlength="1000" placeholder="Votre commentaire (facultatif)"></textarea>
                <button type="submit" class="product-add-button">Publier mon avis</button>
            </form>
        <?php } ?>
    </section>

</main>

<?php
include("includes/footer.php");
?>
