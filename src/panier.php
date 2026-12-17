<?php
session_start();
require_once 'connect.inc.php';

$_SESSION['panier'] = $_SESSION['panier'] ?? [];

function prix_panier(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

function stock_variante(PDO $conn, int $id_variante): int
{
    $stmt = $conn->prepare('SELECT COALESCE(s.quantite_actuelle, 0)
                              FROM variante_produit v
                              LEFT JOIN stock s ON s.id_variante = v.id_variante
                             WHERE v.id_variante = ?');
    $stmt->execute([$id_variante]);
    return (int) $stmt->fetchColumn();
}

$message = '';
$erreur  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (isset($_POST['retirer_variante'])) {
        unset($_SESSION['panier'][(int) $_POST['retirer_variante']]);
        header('Location: panier.php');
        exit();
    }

    if ($action === 'vider') {
        $_SESSION['panier'] = [];
        header('Location: panier.php');
        exit();
    }

    if ($action === 'modifier') {
        $quantites = $_POST['quantite'] ?? [];
        if (is_array($quantites)) {
            foreach ($quantites as $id_variante => $qte) {
                $id_variante = (int) $id_variante;
                $qte = (int) $qte;

                if (!isset($_SESSION['panier'][$id_variante])) {
                    continue;
                }
                if ($qte <= 0) {
                    unset($_SESSION['panier'][$id_variante]);
                    continue;
                }
                $stock = stock_variante($conn, $id_variante);
                if ($qte > $stock) {
                    $erreur = 'Stock insuffisant : la quantité a été ajustée au stock disponible.';
                    $qte = max($stock, 1);
                }
                $_SESSION['panier'][$id_variante] = $qte;
            }
        }
        header('Location: panier.php' . ($erreur !== '' ? '?erreur=1' : ''));
        exit();
    }
}

if (isset($_GET['erreur'])) {
    $erreur = 'Stock insuffisant : la quantité a été ajustée au stock disponible.';
}

$lignes = [];
$total  = 0;
$nb_articles = 0;

$ids = array_keys($_SESSION['panier']);
if ($ids !== []) {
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

    foreach ($stmt->fetchAll() as $ligne) {
        $id_variante = (int) $ligne['id_variante'];

        if (!$ligne['actif']) {
            unset($_SESSION['panier'][$id_variante]);
            continue;
        }

        $quantite = (int) $_SESSION['panier'][$id_variante];
        $stock = (int) $ligne['stock'];
        if ($quantite > $stock) {
            $quantite = max($stock, 1);
            $_SESSION['panier'][$id_variante] = $quantite;
        }

        $prix = $ligne['prix_solde'] !== null ? (float) $ligne['prix_solde'] : (float) $ligne['prix_ttc'];
        $ligne['quantite'] = $quantite;
        $ligne['prix'] = $prix;
        $ligne['sous_total'] = $prix * $quantite;

        $total += $ligne['sous_total'];
        $nb_articles += $quantite;
        $lignes[] = $ligne;
    }
}

include('includes/header.php');
?>
<link rel="stylesheet" href="css/panier.css">

<main class="wrap panier">

    <nav class="breadcrumb" aria-label="Fil d'Ariane">
        <a href="index.php">Accueil</a> / <span>Panier</span>
    </nav>

    <div class="page-head">
        <h1>Mon panier</h1>
        <p class="label"><?= $nb_articles ?> article(s)</p>
    </div>

    <?php if ($erreur !== '') { ?>
        <p class="panier-alert panier-alert-erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php } ?>

    <?php if ($lignes === []) { ?>
        <div class="panier-vide">
            <p class="muted">Votre panier est vide.</p>
            <a class="btn" href="catalogue.php">Voir le catalogue <span>↗</span></a>
        </div>
    <?php } else { ?>
        <div class="panier-layout">

            <form class="panier-liste" method="post" action="panier.php">
                <input type="hidden" name="action" value="modifier">

                <?php foreach ($lignes as $ligne) { ?>
                    <div class="panier-ligne">
                        <a class="panier-image" href="produit.php?id=<?= (int) $ligne['id_produit'] ?>">
                            <?php if ($ligne['image']) { ?>
                                <img src="<?= htmlspecialchars($ligne['image']) ?>" alt="<?= htmlspecialchars($ligne['nom']) ?>">
                            <?php } ?>
                        </a>

                        <div class="panier-info">
                            <a href="produit.php?id=<?= (int) $ligne['id_produit'] ?>"><strong><?= htmlspecialchars($ligne['nom']) ?></strong></a>
                            <span class="label">Taille <?= htmlspecialchars($ligne['taille']) ?></span>
                            <?php if ((int) $ligne['stock'] === 0) { ?>
                                <span class="panier-rupture">Rupture de stock</span>
                            <?php } elseif ((int) $ligne['stock'] <= 5) { ?>
                                <span class="panier-stock-bas">Plus que <?= (int) $ligne['stock'] ?> en stock</span>
                            <?php } ?>
                        </div>

                        <span class="panier-prix"><?= prix_panier($ligne['prix']) ?></span>

                        <div class="panier-quantite">
                            <label class="sr-only" for="qte-<?= (int) $ligne['id_variante'] ?>">Quantité</label>
                            <input id="qte-<?= (int) $ligne['id_variante'] ?>"
                                   type="number" name="quantite[<?= (int) $ligne['id_variante'] ?>]"
                                   value="<?= (int) $ligne['quantite'] ?>" min="0" max="<?= max((int) $ligne['stock'], 1) ?>">
                        </div>

                        <span class="panier-sous-total"><?= prix_panier($ligne['sous_total']) ?></span>

                        <button type="submit" class="panier-retirer"
                                name="retirer_variante" value="<?= (int) $ligne['id_variante'] ?>"
                                aria-label="Retirer <?= htmlspecialchars($ligne['nom']) ?> du panier">✕</button>
                    </div>
                <?php } ?>

                <div class="panier-liste-actions">
                    <button type="submit" class="btn">Mettre à jour le panier</button>
                </div>
            </form>

            <aside class="panier-recap">
                <h2>Récapitulatif</h2>
                <div class="panier-recap-ligne">
                    <span>Articles</span>
                    <span><?= $nb_articles ?></span>
                </div>
                <div class="panier-recap-ligne">
                    <span>Sous-total</span>
                    <span><?= prix_panier($total) ?></span>
                </div>
                <div class="panier-recap-ligne">
                    <span>Livraison</span>
                    <span class="muted">Calculée à la commande</span>
                </div>
                <div class="panier-recap-ligne panier-recap-total">
                    <strong>Total TTC</strong>
                    <strong><?= prix_panier($total) ?></strong>
                </div>
                <a class="btn" href="paiement.php">Passer la commande <span>↗</span></a>
                <p class="muted small">Paiement simulé, aucune donnée bancaire demandée.</p>
                <form method="post" action="panier.php"
                      onsubmit="return confirm('Vider tout le panier ?');">
                    <input type="hidden" name="action" value="vider">
                    <button type="submit" class="panier-vider">Vider le panier</button>
                </form>
                <a class="btn panier-suite" href="catalogue.php">Continuer mes achats</a>
            </aside>

        </div>
    <?php } ?>

</main>
<?php
include('includes/footer.php');
?>