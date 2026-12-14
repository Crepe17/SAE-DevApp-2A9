<?php
session_start();
require_once 'connect.inc.php';

if (!isset($_SESSION['id_client'])) {
    header('Location: connexion.php?msgErreur=' . urlencode('Connectez-vous pour utiliser votre liste de souhaits'));
    exit();
}

$id_client = $_SESSION['id_client'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $id_produit = $_POST['id_produit'] ?? 0;

    if ($action == 'ajouter') {
        $stmt = $conn->prepare('INSERT IGNORE INTO liste_souhait (id_client, id_produit) VALUES (?, ?)');
        $stmt->execute([$id_client, $id_produit]);
    } elseif ($action == 'retirer') {
        $stmt = $conn->prepare('DELETE FROM liste_souhait WHERE id_client = ? AND id_produit = ?');
        $stmt->execute([$id_client, $id_produit]);
    }

    if (($_POST['retour'] ?? '') == 'produit') {
        header('Location: produit.php?id=' . (int) $id_produit);
    } else {
        header('Location: souhaits.php');
    }
    exit();
}

$stmt = $conn->prepare('SELECT p.id_produit, p.nom, p.prix_ttc, p.prix_solde, ls.date_ajout
                          FROM liste_souhait ls
                          JOIN produit p ON p.id_produit = ls.id_produit
                         WHERE ls.id_client = ?
                         ORDER BY ls.date_ajout DESC');
$stmt->execute([$id_client]);
$souhaits = $stmt->fetchAll();

include("includes/header.php");
?>
<main class="wrap">

    <div class="page-head">
        <h1>Ma liste de souhaits</h1>
        <p class="label"><?= count($souhaits) ?> produit(s)</p>
    </div>

    <?php if (count($souhaits) == 0) { ?>
        <p class="muted">Votre liste de souhaits est vide. <a href="catalogue.php">Voir le catalogue</a></p>
    <?php } ?>

    <?php foreach ($souhaits as $s) { ?>
        <div class="specification-row">
            <a href="produit.php?id=<?= $s['id_produit'] ?>"><strong><?= htmlspecialchars($s['nom']) ?></strong></a>
            <span><?= $s['prix_solde'] ?? $s['prix_ttc'] ?> €</span>
            <span class="muted small">Ajouté le <?= date('d/m/Y', strtotime($s['date_ajout'])) ?></span>
            <form method="post" action="souhaits.php">
                <input type="hidden" name="action" value="retirer">
                <input type="hidden" name="id_produit" value="<?= $s['id_produit'] ?>">
                <button type="submit" class="reset">Retirer</button>
            </form>
        </div>
    <?php } ?>

</main>
<?php
include("includes/footer.php");
?>
