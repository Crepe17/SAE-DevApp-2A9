<?php
declare(strict_types=1);

$titre_page  = 'Catalogue – Imaginaire';
$page_active = 'catalogue';

// ---------- Données fixes (à remplacer par la base de données) ----------
$total_produits = 345;
$page_courante  = 1;
$par_page       = 12;
$nb_pages       = 13;

$categories = [   // onglets du haut
    'tout'        => 'Tout explorer',
    'vetements'   => 'Vêtements',
    'figurines'   => 'Figurines',
    'accessoires' => 'Accessoires',
    'peluches'    => 'Peluches',
];
$categorie_active = $_GET['categorie'] ?? 'tout';
if (!isset($categories[$categorie_active])) {
    $categorie_active = 'tout';
}

$licences = [     // slug => [libellé, nombre de produits]
    'super-mario'    => ['Super Mario', 31],
    'zelda'          => ['The Legend of Zelda', 28],
    'pokemon'        => ['Pokémon', 23],
    'lego'           => ['Lego', 9],
    'sonic'          => ['Sonic the Hedgehog', 3],
    'final-fantasy'  => ['Final Fantasy', 2],
];
$types = [
    'vetements'   => ['Vêtements', 14],
    'figurines'   => ['Figurines', 36],
    'accessoires' => ['Accessoires', 18],
    'peluches'    => ['Peluches', 8],
];
$tailles = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

$tris = [
    'selection'  => 'Notre sélection',
    'prix-asc'   => 'Prix croissant',
    'prix-desc'  => 'Prix décroissant',
    'nouveautes' => 'Nouveautés',
    'notes'      => 'Mieux notés',
];

$produits = [
    ['id' => 1,  'nom' => 'LEGO Luigi',                          'licence' => 'Super Mario',         'prix' => 35.90, 'image' => 'lego-luigi.jpg',      'badge' => 'Coup de cœur'],
    ['id' => 2,  'nom' => 'FUNKO Figurine POP Pikachu',          'licence' => 'Pokémon',             'prix' => 19.90, 'image' => 'funko-pikachu.jpg',   'badge' => 'Best-seller'],
    ['id' => 3,  'nom' => 'Décoration Sapin – Loot Llama Fortnite', 'licence' => 'Fortnite',         'prix' => 24.90, 'image' => 'llama-fortnite.jpg',  'badge' => ''],
    ['id' => 4,  'nom' => 'Figurine Geralt de Riv',              'licence' => 'The Witcher',         'prix' => 79.90, 'image' => 'geralt.jpg',          'badge' => 'Nouveau'],
    ['id' => 5,  'nom' => 'T-Shirt Super Mario',                 'licence' => 'Super Mario',         'prix' => 24.90, 'image' => 'tshirt-mario.jpg',    'badge' => ''],
    ['id' => 6,  'nom' => 'Peluche Salamèche – 25 cm',           'licence' => 'Pokémon',             'prix' => 24.90, 'image' => 'peluche-salameche.jpg', 'badge' => ''],
    ['id' => 7,  'nom' => 'Figurine Amiibo Samus',               'licence' => 'Metroid',             'prix' => 25.90, 'image' => 'amiibo-samus.jpg',    'badge' => ''],
    ['id' => 8,  'nom' => 'Masque de Majora',                    'licence' => 'The Legend of Zelda', 'prix' => 29.90, 'image' => 'masque-majora.jpg',   'badge' => ''],
    ['id' => 9,  'nom' => 'Figurine Amiibo – Super Smash Bros. Mario', 'licence' => 'Super Mario',   'prix' => 14.90, 'image' => 'amiibo-mario.jpg',    'badge' => ''],
    ['id' => 10, 'nom' => 'Figurine Amiibo – Link Cartoon',      'licence' => 'The Legend of Zelda', 'prix' => 14.90, 'image' => 'amiibo-link.jpg',     'badge' => ''],
    ['id' => 11, 'nom' => 'Figurine Sonic – 10 cm',              'licence' => 'Sonic the Hedgehog',  'prix' => 9.80,  'image' => 'sonic.jpg',           'badge' => ''],
    ['id' => 12, 'nom' => 'Mug LEGO – Céramique',                'licence' => 'LEGO',                'prix' => 19.90, 'image' => 'mug-lego.jpg',        'badge' => ''],
];

$filtre_envoye     = isset($_GET['filtrer']);
$licences_choisies = (array) ($_GET['licence'] ?? []);
$types_choisis     = (array) ($_GET['type'] ?? []);
$tailles_choisies  = (array) ($_GET['taille'] ?? []);
$prix_min          = (int) ($_GET['prix_min'] ?? 0);
$prix_max          = (int) ($_GET['prix_max'] ?? 150);
$en_stock          = !$filtre_envoye || isset($_GET['en_stock']);
$tri               = $_GET['tri'] ?? 'selection';
if (!isset($tris[$tri])) {
    $tri = 'selection';
}

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

function prix(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

function url_catalogue(array $params): string
{
    return 'catalogue.php' . ($params ? '?' . http_build_query($params) : '');
}

$premier = ($page_courante - 1) * $par_page + 1;
$dernier = min($page_courante * $par_page, $total_produits);

include("includes/header.php")
?>
<link rel="stylesheet" href="css/catalogue.css">

<main id="contenu" class="wrap catalogue">

  <!-- Fil d'Ariane et titre -->
  <nav class="breadcrumb label" aria-label="Fil d’Ariane">
    <a href="index.php">Accueil</a> <span aria-hidden="true">/</span> <span aria-current="page">Catalogue</span>
  </nav>

  <div class="page-head">
    <h1>Votre prochain coup de cœur.</h1>
    <p class="label"><?= $total_produits ?> produits</p>
  </div>

  <!-- Onglets de catégories -->
  <nav class="tabs" aria-label="Catégories">
    <?php foreach ($categories as $slug => $libelle): ?>
      <a href="<?= e(url_catalogue($slug === 'tout' ? [] : ['categorie' => $slug])) ?>"
         class="tab<?= $slug === $categorie_active ? ' is-active' : '' ?>"
         <?= $slug === $categorie_active ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="catalogue-layout">

    <!-- ===== Filtres ===== -->
    <aside class="filters">
      <details class="filters-wrap" open>
        <summary>Filtres</summary>

        <form id="filtres" method="get" action="catalogue.php">
          <input type="hidden" name="filtrer" value="1">
          <?php if ($categorie_active !== 'tout'): ?>
            <input type="hidden" name="categorie" value="<?= e($categorie_active) ?>">
          <?php endif; ?>

          <div class="filters-head">
            <h2>Filtres</h2>
            <a class="reset" href="catalogue.php">Réinitialiser</a>
          </div>

          <fieldset>
            <legend>Licence</legend>
            <?php foreach ($licences as $slug => [$libelle, $nb]): ?>
              <label class="check">
                <input type="checkbox" name="licence[]" value="<?= e($slug) ?>"
                       <?= in_array($slug, $licences_choisies, true) ? 'checked' : '' ?>>
                <span><?= e($libelle) ?></span> <small>(<?= $nb ?>)</small>
              </label>
            <?php endforeach; ?>
            <a class="see-more" href="#">▾ Voir plus</a>
          </fieldset>

          <fieldset>
            <legend>Type de produit</legend>
            <?php foreach ($types as $slug => [$libelle, $nb]): ?>
              <label class="check">
                <input type="checkbox" name="type[]" value="<?= e($slug) ?>"
                       <?= in_array($slug, $types_choisis, true) ? 'checked' : '' ?>>
                <span><?= e($libelle) ?></span> <small>(<?= $nb ?>)</small>
              </label>
            <?php endforeach; ?>
          </fieldset>

          <fieldset>
            <legend>Prix</legend>
            <div class="price-range">
              <label><span class="sr-only">Prix minimum</span>
                <input type="number" name="prix_min" min="0" max="150" step="1" value="<?= $prix_min ?>"> €</label>
              <span aria-hidden="true">–</span>
              <label><span class="sr-only">Prix maximum</span>
                <input type="number" name="prix_max" min="0" max="150" step="1" value="<?= $prix_max ?>"> €</label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Taille</legend>
            <div class="sizes">
              <?php foreach ($tailles as $t): ?>
                <label class="size">
                  <input type="checkbox" name="taille[]" value="<?= e($t) ?>"
                         <?= in_array($t, $tailles_choisies, true) ? 'checked' : '' ?>>
                  <span><?= e($t) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <fieldset>
            <legend>Disponibilité</legend>
            <label class="check">
              <input type="checkbox" name="en_stock" value="1" <?= $en_stock ? 'checked' : '' ?>>
              <span>En stock uniquement</span>
            </label>
          </fieldset>

          <button class="btn-apply" type="submit">Appliquer les filtres</button>
        </form>

        <div class="help-box">
          <p class="help-title">Besoin d’un coup de main ?</p>
          <p>Notre équipe conseille aussi les classiques. <a href="contact.php">Écrivez-nous ↗</a></p>
        </div>
      </details>
    </aside>

    <!-- ===== Résultats ===== -->
    <section class="results" aria-label="Résultats">

      <div class="toolbar">
        <div class="chips">
          <?php if ($en_stock): ?>
            <a class="chip" href="<?= e(url_catalogue(['filtrer' => 1])) ?>"
               aria-label="Retirer le filtre En stock">En stock <span aria-hidden="true">×</span></a>
          <?php endif; ?>
        </div>
        <div class="sort">
          <label for="tri" class="sr-only">Trier par</label>
          <select id="tri" name="tri" form="filtres" onchange="this.form.submit()">
            <?php foreach ($tris as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= $valeur === $tri ? 'selected' : '' ?>>Trier par : <?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="products products-3">
        <?php foreach ($produits as $p): ?>
          <article class="product">
            <?php if ($p['badge'] !== ''): ?>
              <span class="badge"><?= e($p['badge']) ?></span>
            <?php endif; ?>
            <button class="wish" type="button" aria-label="Ajouter <?= e($p['nom']) ?> à ma liste de souhaits">♡</button>
            <img src="images/<?= e($p['image']) ?>" width="400" height="400" loading="lazy" alt="<?= e($p['nom']) ?>">
            <p class="product-licence"><?= e($p['licence']) ?></p>
            <h3><a href="produit.php?id=<?= (int) $p['id'] ?>"><?= e($p['nom']) ?></a></h3>
            <p class="price"><?= prix($p['prix']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <div class="pagination-bar">
        <p class="label"><?= $premier ?>–<?= $dernier ?> sur <?= $total_produits ?> produits</p>
        <nav aria-label="Pagination">
          <ul class="pagination">
            <?php foreach ([1, 2, 3] as $n): ?>
              <li><a href="<?= e(url_catalogue(['page' => $n])) ?>"
                     class="<?= $n === $page_courante ? 'is-current' : '' ?>"
                     <?= $n === $page_courante ? 'aria-current="page"' : '' ?>><?= $n ?></a></li>
            <?php endforeach; ?>
            <li><span aria-hidden="true">…</span></li>
            <li><a href="<?= e(url_catalogue(['page' => $nb_pages])) ?>"><?= $nb_pages ?></a></li>
            <li><a href="<?= e(url_catalogue(['page' => $page_courante + 1])) ?>" aria-label="Page suivante">→</a></li>
          </ul>
        </nav>
      </div>

    </section>
  </div>
</main>

<?php
    include("includes/footer.php")
?>