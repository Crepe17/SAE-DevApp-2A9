<?php
require_once 'connect.inc.php';

$q = $_GET['q'] ?? '';
$licence = $_GET['licence'] ?? '';
$note_min = $_GET['note_min'] ?? '';
$tri = $_GET['tri'] ?? '';

$licences = $conn->query('SELECT nom FROM licence ORDER BY nom')->fetchAll();

$sql = "SELECT p.id_produit, p.nom, p.prix_ttc, p.prix_solde,
               GROUP_CONCAT(DISTINCT l.nom SEPARATOR ', ') AS licences,
               ROUND(AVG(a.note), 1) AS note,
               MIN(i.url) AS image,
               (SELECT SUM(s.quantite_actuelle) FROM variante_produit v JOIN stock s ON s.id_variante = v.id_variante WHERE v.id_produit = p.id_produit) AS stock
        FROM produit p
        LEFT JOIN produit_licence pl ON pl.id_produit = p.id_produit
        LEFT JOIN licence l ON l.id_licence = pl.id_licence
        LEFT JOIN avis a ON a.id_produit = p.id_produit
        LEFT JOIN image_produit i ON i.id_produit = p.id_produit AND i.ordre = 1
        WHERE p.actif = 1";
$params = [];

if ($q != '') {
    $sql .= " AND p.nom LIKE ?";
    $params[] = '%' . $q . '%';
}

if ($licence != '') {
    $sql .= " AND l.nom LIKE ?";
    $params[] = '%' . str_replace('-', ' ', $licence) . '%';
}

$sql .= " GROUP BY p.id_produit";

if ($note_min != '') {
    $sql .= " HAVING note >= ?";
    $params[] = (int) $note_min;
}

if ($tri == 'prix-asc') {
    $sql .= " ORDER BY p.prix_ttc ASC";
} elseif ($tri == 'prix-desc') {
    $sql .= " ORDER BY p.prix_ttc DESC";
} elseif ($tri == 'notes') {
    $sql .= " ORDER BY note DESC";
} else {
    $sql .= " ORDER BY p.nom";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll();

include 'includes/header.php';
?>
<link rel="stylesheet" href="css/catalogue.css">

<main id="contenu" class="wrap catalogue">

  <div class="page-head">
    <h1>Catalogue</h1>
    <p class="label"><?= count($produits) ?> produit(s)</p>
  </div>

  <div class="catalogue-layout">

    <aside class="filters">
      <form method="get" action="catalogue.php">
        <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">

        <fieldset>
          <legend><label for="licence">Licence</label></legend>
          <select id="licence" name="licence">
            <option value="">Toutes les licences</option>
            <?php foreach ($licences as $l): ?>
              <option value="<?= htmlspecialchars($l['nom']) ?>" <?= $licence == $l['nom'] ? 'selected' : '' ?>><?= htmlspecialchars($l['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </fieldset>

        <fieldset>
          <legend><label for="note_min">Note des acheteurs</label></legend>
          <select id="note_min" name="note_min">
            <option value="">Toutes les notes</option>
            <?php for ($n = 4; $n >= 1; $n--): ?>
              <option value="<?= $n ?>" <?= $note_min == $n ? 'selected' : '' ?>><?= $n ?> ★ et plus</option>
            <?php endfor; ?>
          </select>
        </fieldset>

        <fieldset>
          <legend><label for="tri">Trier par</label></legend>
          <select id="tri" name="tri">
            <option value="">Nom</option>
            <option value="prix-asc" <?= $tri == 'prix-asc' ? 'selected' : '' ?>>Prix croissant</option>
            <option value="prix-desc" <?= $tri == 'prix-desc' ? 'selected' : '' ?>>Prix décroissant</option>
            <option value="notes" <?= $tri == 'notes' ? 'selected' : '' ?>>Mieux notés</option>
          </select>
        </fieldset>

        <button class="btn-apply" type="submit">Appliquer</button>
        <a class="reset" href="catalogue.php">Réinitialiser</a>
      </form>
    </aside>

    <section class="results">

      <?php if (count($produits) == 0): ?>
        <p class="muted">Aucun produit ne correspond à ces critères.</p>
      <?php endif; ?>

      <div class="products products-3">
        <?php foreach ($produits as $p): ?>
          <article class="product">
            <?php if ($p['stock'] == 0): ?>
              <span class="badge">Rupture de stock</span>
            <?php endif; ?>
            <a href="produit.php?id=<?= $p['id_produit'] ?>">
              <?php if ($p['image']): ?>
                <img src="assets/<?= htmlspecialchars($p['image']) ?>" width="400" height="400" alt="<?= htmlspecialchars($p['nom']) ?>">
              <?php endif; ?>
            </a>
            <p class="product-licence"><?= htmlspecialchars($p['licences'] ?? '') ?></p>
            <h3><a href="produit.php?id=<?= $p['id_produit'] ?>"><?= htmlspecialchars($p['nom']) ?></a></h3>
            <?php if ($p['note']): ?>
              <p class="small"><?= $p['note'] ?>/5 ★</p>
            <?php else: ?>
              <p class="small muted">Pas encore d'avis</p>
            <?php endif; ?>
            <p class="price">
              <?php if ($p['prix_solde']): ?>
                <del><?= $p['prix_ttc'] ?> €</del> <?= $p['prix_solde'] ?> €
              <?php else: ?>
                <?= $p['prix_ttc'] ?> €
              <?php endif; ?>
            </p>
          </article>
        <?php endforeach; ?>
      </div>

    </section>
  </div>
</main>

<?php include 'includes/footer.php'; ?>
