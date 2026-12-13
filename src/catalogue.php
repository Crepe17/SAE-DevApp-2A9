<?php
declare(strict_types=1);

require_once 'connect.inc.php';
require_once 'includes/recherche.php';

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
    return 'catalogue.php' . ($params !== [] ? '?' . query_catalogue($params) : '');
}

/** Lien basé sur les filtres courants, page remise à zéro ; une valeur null retire le paramètre. */
function url_get(array $modifs = []): string
{
    global $get_courant;
    $params = $get_courant;
    unset($params['page']);
    foreach ($modifs as $cle => $valeur) {
        if ($valeur === null) {
            unset($params[$cle]);
        } else {
            $params[$cle] = $valeur;
        }
    }
    return url_catalogue($params);
}

function url_page(int $n): string
{
    global $get_courant;
    return url_catalogue(array_replace($get_courant, ['page' => $n]));
}

/* Paramètres canoniques : les slugs historiques (licence=zelda, categorie=vetements…)
   sont résolus en ids pour que tous les liens de la page restent cohérents. */
$get_courant   = resoudre_liens_catalogue($conn, $_GET);
$criteres      = criteres_depuis_get($get_courant);
$page_demandee = isset($get_courant['page']) && is_scalar($get_courant['page']) ? max(1, (int) $get_courant['page']) : 1;

$par_page = 12;
$resultat = rechercher_produits($conn, $criteres, $page_demandee, $par_page);
$produits = $resultat['produits'];
$total    = $resultat['total'];
$page     = $resultat['page'];
$nb_pages = $resultat['nb_pages'];

/* ----- Données de référence pour les onglets, les filtres et les puces ----- */

$licences = $conn->query(
    'SELECT l.id_licence, l.nom,
            (SELECT COUNT(*) FROM produit_licence pl JOIN produit p ON p.id_produit = pl.id_produit
              WHERE pl.id_licence = l.id_licence AND p.actif = 1) AS nb
       FROM licence l
      ORDER BY nb DESC, l.nom'
)->fetchAll(PDO::FETCH_ASSOC);
$noms_licences = array_column($licences, 'nom', 'id_licence');

$types = $conn->query(
    'WITH RECURSIVE arbre AS (
        SELECT id_categorie AS racine, id_categorie FROM categorie WHERE niveau = 1
        UNION ALL
        SELECT a.racine, f.id_categorie FROM categorie f JOIN arbre a ON f.id_categorie_parent = a.id_categorie
     )
     SELECT c.id_categorie, c.nom,
            (SELECT COUNT(*) FROM produit p
              WHERE p.actif = 1
                AND p.id_categorie IN (SELECT id_categorie FROM arbre a WHERE a.racine = c.id_categorie)) AS nb
       FROM categorie c
      WHERE c.niveau = 1
      ORDER BY c.id_categorie'
)->fetchAll(PDO::FETCH_ASSOC);

$noms_categories = [];
$niveaux_categories = [];
foreach ($conn->query('SELECT id_categorie, nom, niveau FROM categorie') as $c) {
    $noms_categories[(int) $c['id_categorie']] = $c['nom'];
    $niveaux_categories[(int) $c['id_categorie']] = (int) $c['niveau'];
}

$tailles = $conn->query('SELECT libelle FROM taille ORDER BY id_taille')->fetchAll(PDO::FETCH_COLUMN);

$tris = [
    'pertinence' => 'Notre sélection',
    'prix-asc'   => 'Prix croissant',
    'prix-desc'  => 'Prix décroissant',
    'nouveautes' => 'Nouveautés',
    'notes'      => 'Mieux notés',
];
$tri_actif = isset($tris[$criteres['tri']]) ? $criteres['tri'] : 'pertinence';

/* Onglets de la capture : cinq entrées, « Tout explorer » sans catégorie. */
$onglets = [
    ['id' => null, 'nom' => 'Tout explorer'],
    ['id' => 17,   'nom' => 'Vêtements'],
    ['id' => 1,    'nom' => 'Figurines'],
    ['id' => 16,   'nom' => 'Accessoires'],
    ['id' => 41,   'nom' => 'Peluches'],
];

/* Descendants de chaque onglet : un onglet reste actif quand une
   sous-catégorie (ex. Tee-shirts) est sélectionnée. */
$ids_onglets = array_values(array_filter(array_column($onglets, 'id')));
$st = $conn->prepare(
    'WITH RECURSIVE arbre AS (
        SELECT id_categorie AS racine, id_categorie FROM categorie
         WHERE id_categorie IN (' . implode(',', array_fill(0, count($ids_onglets), '?')) . ')
        UNION ALL
        SELECT a.racine, f.id_categorie FROM categorie f JOIN arbre a ON f.id_categorie_parent = a.id_categorie
     )
     SELECT racine, id_categorie FROM arbre'
);
$st->execute($ids_onglets);
$descendants = [];
foreach ($st as $d) {
    $descendants[(int) $d['racine']][] = (int) $d['id_categorie'];
}

/* Onglet actif : le plus proche (le plus profond) parmi ceux qui contiennent
   la catégorie sélectionnée — Tee-shirts (18) active Vêtements, pas Accessoires. */
$onglets_actifs = array_fill(0, count($onglets), false);
if ($criteres['categories'] === []) {
    $onglets_actifs[0] = true;
}
foreach ($criteres['categories'] as $selection) {
    $elu  = null;
    $prof = -1;
    foreach ($onglets as $i => $o) {
        if ($o['id'] !== null
            && in_array($selection, $descendants[$o['id']] ?? [], true)
            && ($niveaux_categories[$o['id']] ?? 0) > $prof) {
            $prof = $niveaux_categories[$o['id']] ?? 0;
            $elu  = $i;
        }
    }
    if ($elu !== null) {
        $onglets_actifs[$elu] = true;
    }
}

/* ----- Puces des filtres actifs, avec lien de retrait ----- */

$chips = [];
if ($criteres['q'] !== '') {
    $chips[] = [
        'libelle' => '« ' . $criteres['q'] . ' »',
        'url'     => url_get(['q' => null]),
        'aria'    => 'Retirer la recherche « ' . $criteres['q'] . ' »',
    ];
}
foreach ($criteres['licences'] as $id) {
    $libelle = $noms_licences[$id] ?? 'Licence ' . $id;
    $rest    = array_values(array_filter($criteres['licences'], fn($i) => $i !== $id));
    $chips[] = [
        'libelle' => $libelle,
        'url'     => url_get(['licence' => $rest !== [] ? $rest : null]),
        'aria'    => 'Retirer le filtre licence ' . $libelle,
    ];
}
foreach ($criteres['categories'] as $id) {
    $libelle = $noms_categories[$id] ?? 'Catégorie ' . $id;
    $rest    = array_values(array_filter($criteres['categories'], fn($i) => $i !== $id));
    $chips[] = [
        'libelle' => $libelle,
        'url'     => url_get(['type' => $rest !== [] ? $rest : null]),
        'aria'    => 'Retirer le filtre catégorie ' . $libelle,
    ];
}
if ($criteres['prix_min'] !== null) {
    $chips[] = [
        'libelle' => 'Dès ' . prix($criteres['prix_min']),
        'url'     => url_get(['prix_min' => null]),
        'aria'    => 'Retirer le filtre prix minimum',
    ];
}
if ($criteres['prix_max'] !== null) {
    $chips[] = [
        'libelle' => 'Jusqu’à ' . prix($criteres['prix_max']),
        'url'     => url_get(['prix_max' => null]),
        'aria'    => 'Retirer le filtre prix maximum',
    ];
}
foreach ($criteres['tailles'] as $t) {
    $rest    = array_values(array_filter($criteres['tailles'], fn($v) => $v !== $t));
    $chips[] = [
        'libelle' => 'Taille ' . $t,
        'url'     => url_get(['taille' => $rest !== [] ? $rest : null]),
        'aria'    => 'Retirer le filtre taille ' . $t,
    ];
}
if ($criteres['note_min'] !== null) {
    $chips[] = [
        'libelle' => 'Note ≥ ' . $criteres['note_min'] . ' ★',
        'url'     => url_get(['note_min' => null]),
        'aria'    => 'Retirer le filtre note ' . $criteres['note_min'] . ' étoiles et plus',
    ];
}
if ($criteres['en_stock']) {
    $chips[] = [
        'libelle' => 'En stock',
        'url'     => url_get(['en_stock' => null]),
        'aria'    => 'Retirer le filtre En stock',
    ];
}

/* ----- Pagination ----- */

$premier = $total > 0 ? ($page - 1) * $par_page + 1 : 0;
$dernier = min($page * $par_page, $total);

$pages_affichees = [];
for ($n = 1; $n <= $nb_pages; $n++) {
    if ($n === 1 || $n === $nb_pages || abs($n - $page) <= 1) {
        $pages_affichees[] = $n;
    } elseif (end($pages_affichees) !== '…') {
        $pages_affichees[] = '…';
    }
}

include 'includes/header.php';
?>
<link rel="stylesheet" href="css/catalogue.css">

<main id="contenu" class="wrap catalogue">

  <!-- Fil d'Ariane et titre -->
  <nav class="breadcrumb label" aria-label="Fil d’Ariane">
    <a href="index.php">Accueil</a> <span aria-hidden="true">/</span> <span aria-current="page">Catalogue</span>
  </nav>

  <div class="page-head">
    <h1>Votre prochain coup de cœur.</h1>
    <p class="label"><?= $total ?> produit<?= $total > 1 ? 's' : '' ?></p>
  </div>

  <!-- Onglets de catégories -->
  <nav class="tabs" aria-label="Catégories">
    <?php foreach ($onglets as $i => $o): ?>
      <?php $actif = $onglets_actifs[$i]; ?>
      <a href="<?= e(url_get(['type' => $o['id'] === null ? null : [$o['id']]])) ?>"
         class="tab<?= $actif ? ' is-active' : '' ?>"
         <?= $actif ? 'aria-current="page"' : '' ?>><?= e($o['nom']) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="catalogue-layout">

    <!-- ===== Filtres ===== -->
    <aside class="filters">
      <details class="filters-wrap" open>
        <summary>Filtres</summary>

        <form id="filtres" method="get" action="filtre.php">
          <?php if ($criteres['q'] !== ''): ?>
            <input type="hidden" name="q" value="<?= e($criteres['q']) ?>">
          <?php endif; ?>

          <div class="filters-head">
            <h2>Filtres</h2>
            <a class="reset" href="catalogue.php">Réinitialiser</a>
          </div>

          <fieldset>
            <legend>Licence</legend>
            <?php foreach (array_slice($licences, 0, 6) as $l): ?>
              <label class="check">
                <input type="checkbox" name="licence[]" value="<?= (int) $l['id_licence'] ?>"
                       <?= in_array((int) $l['id_licence'], $criteres['licences'], true) ? 'checked' : '' ?>>
                <span><?= e($l['nom']) ?></span> <small>(<?= (int) $l['nb'] ?>)</small>
              </label>
            <?php endforeach; ?>
            <?php if (count($licences) > 6): ?>
              <?php
              $licences_cachees = array_slice($licences, 6);
              $voir_plus_ouvert = array_intersect(
                  $criteres['licences'],
                  array_map(fn($l) => (int) $l['id_licence'], $licences_cachees)
              ) !== [];
              ?>
              <details class="voir-plus"<?= $voir_plus_ouvert ? ' open' : '' ?>>
                <summary>▾ Voir plus</summary>
                <?php foreach ($licences_cachees as $l): ?>
                  <label class="check">
                    <input type="checkbox" name="licence[]" value="<?= (int) $l['id_licence'] ?>"
                           <?= in_array((int) $l['id_licence'], $criteres['licences'], true) ? 'checked' : '' ?>>
                    <span><?= e($l['nom']) ?></span> <small>(<?= (int) $l['nb'] ?>)</small>
                  </label>
                <?php endforeach; ?>
              </details>
            <?php endif; ?>
          </fieldset>

          <fieldset>
            <legend>Type de produit</legend>
            <?php foreach ($types as $t): ?>
              <label class="check">
                <input type="checkbox" name="type[]" value="<?= (int) $t['id_categorie'] ?>"
                       <?= in_array((int) $t['id_categorie'], $criteres['categories'], true) ? 'checked' : '' ?>>
                <span><?= e($t['nom']) ?></span> <small>(<?= (int) $t['nb'] ?>)</small>
              </label>
            <?php endforeach; ?>
          </fieldset>

          <fieldset>
            <legend>Prix</legend>
            <?php
            $cur_min = $criteres['prix_min'] !== null ? max(0, min(150, (int) round($criteres['prix_min']))) : 0;
            $cur_max = $criteres['prix_max'] !== null ? max(0, min(150, (int) round($criteres['prix_max']))) : 150;
            if ($cur_min > $cur_max) {
                [$cur_min, $cur_max] = [$cur_max, $cur_min];
            }
            ?>
            <div class="price-slider">
              <div class="range-double">
                <span class="range-piste" aria-hidden="true">
                  <span class="range-actif" style="left: <?= round($cur_min / 150 * 100, 2) ?>%; right: <?= round(100 - $cur_max / 150 * 100, 2) ?>%"></span>
                </span>
                <input type="range" name="prix_min" min="0" max="150" step="1"
                       value="<?= $cur_min ?>" aria-label="Prix minimum">
                <input type="range" name="prix_max" min="0" max="150" step="1"
                       value="<?= $cur_max ?>" aria-label="Prix maximum">
              </div>
              <!-- Sans JS : les curseurs portent les noms et les champs restent inactifs ;
                   avec JS : les champs reprennent les noms et pilotent les curseurs. -->
              <div class="price-champs">
                <label class="price-champ"><span class="sr-only">Prix minimum</span>
                  <input type="number" name="prix_min" min="0" max="150" step="1"
                         value="<?= $cur_min ?>" disabled> <span aria-hidden="true">€</span></label>
                <label class="price-champ"><span class="sr-only">Prix maximum</span>
                  <input type="number" name="prix_max" min="0" max="150" step="1"
                         value="<?= $cur_max ?>" disabled> <span aria-hidden="true">€</span></label>
              </div>
            </div>
          </fieldset>

          <fieldset>
            <legend>Taille</legend>
            <div class="sizes">
              <?php foreach ($tailles as $t): ?>
                <label class="size">
                  <input type="checkbox" name="taille[]" value="<?= e($t) ?>"
                         <?= in_array($t, $criteres['tailles'], true) ? 'checked' : '' ?>>
                  <span><?= e($t) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <fieldset class="notes">
            <legend>Note des acheteurs</legend>
            <label class="note">
              <input type="radio" name="note_min" value="" <?= $criteres['note_min'] === null ? 'checked' : '' ?>>
              <span>Toutes les notes</span>
            </label>
            <?php for ($n = 4; $n >= 1; $n--): ?>
              <label class="note">
                <input type="radio" name="note_min" value="<?= $n ?>" <?= $criteres['note_min'] === $n ? 'checked' : '' ?>>
                <span><span class="etoiles" aria-hidden="true"><?= str_repeat('★', $n) . str_repeat('☆', 5 - $n) ?></span> <?= $n ?> et plus</span>
              </label>
            <?php endfor; ?>
          </fieldset>

          <fieldset>
            <legend>Disponibilité</legend>
            <label class="check">
              <input type="checkbox" name="en_stock" value="1" <?= $criteres['en_stock'] ? 'checked' : '' ?>>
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
          <?php foreach ($chips as $chip): ?>
            <a class="chip" href="<?= e($chip['url']) ?>" aria-label="<?= e($chip['aria']) ?>">
              <?= e($chip['libelle']) ?> <span aria-hidden="true">×</span>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="sort">
          <label for="tri" class="sr-only">Trier par</label>
          <select id="tri" name="tri" form="filtres" onchange="this.form.submit()">
            <?php foreach ($tris as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= $valeur === $tri_actif ? 'selected' : '' ?>>Trier par : <?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if ($total === 0): ?>

        <div class="help-box">
          <p class="help-title">Aucun produit trouvé</p>
          <p>Aucun produit ne correspond à ces critères. Essayez d’autres mots-clés
             ou <a href="catalogue.php">réinitialisez les filtres</a>.</p>
        </div>

      <?php else: ?>

        <?php if ($resultat['elargie']): ?>
          <p class="small muted">Aucun produit ne contient tous les mots recherchés :
             les résultats contiennent au moins un des mots.</p>
        <?php endif; ?>

        <div class="products products-3">
          <?php foreach ($produits as $p): ?>
            <article class="product">
              <?php if ((int) $p['stock_total'] === 0): ?>
                <span class="badge">Rupture de stock</span>
              <?php elseif ($p['badge'] !== null): ?>
                <span class="badge"><?= e($p['badge']) ?></span>
              <?php endif; ?>
              <button class="wish" type="button" aria-label="Ajouter <?= e($p['nom']) ?> à ma liste de souhaits">♡</button>
              <?php if ($p['image'] !== null): ?>
                <img src="<?= e($p['image']) ?>" width="400" height="400" loading="lazy" alt="<?= e($p['nom']) ?>">
              <?php else: ?>
                <div class="product-img-vide" aria-hidden="true"><span>Image à venir</span></div>
              <?php endif; ?>
              <p class="product-licence"><?= e($p['licences'] ?? '') ?></p>
              <h3><a href="produit.php?id=<?= (int) $p['id_produit'] ?>"><?= e($p['nom']) ?></a></h3>
              <?php if ($p['note_moyenne'] !== null): ?>
                <p class="small"><?= number_format((float) $p['note_moyenne'], 1, ',', ' ') ?>/5 ★</p>
              <?php else: ?>
                <p class="small muted">Pas encore d’avis</p>
              <?php endif; ?>
              <p class="price">
                <?php if ($p['prix_solde'] !== null): ?>
                  <del><?= prix((float) $p['prix_ttc']) ?></del> <?= prix((float) $p['prix_solde']) ?>
                <?php else: ?>
                  <?= prix((float) $p['prix_affiche']) ?>
                <?php endif; ?>
              </p>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <div class="pagination-bar">
          <p class="label"><?= $premier ?>–<?= $dernier ?> sur <?= $total ?> produits</p>
          <nav aria-label="Pagination">
            <ul class="pagination">
              <?php if ($page > 1): ?>
                <li><a href="<?= e(url_page($page - 1)) ?>" aria-label="Page précédente">←</a></li>
              <?php else: ?>
                <li><span aria-disabled="true" aria-hidden="true">←</span></li>
              <?php endif; ?>
              <?php foreach ($pages_affichees as $n): ?>
                <?php if ($n === '…'): ?>
                  <li><span aria-hidden="true">…</span></li>
                <?php else: ?>
                  <li><a href="<?= e(url_page($n)) ?>"
                         class="<?= $n === $page ? 'is-current' : '' ?>"
                         <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a></li>
                <?php endif; ?>
              <?php endforeach; ?>
              <?php if ($page < $nb_pages): ?>
                <li><a href="<?= e(url_page($page + 1)) ?>" aria-label="Page suivante">→</a></li>
              <?php else: ?>
                <li><span aria-disabled="true" aria-hidden="true">→</span></li>
              <?php endif; ?>
            </ul>
          </nav>
        </div>

      <?php endif; ?>

    </section>
  </div>
</main>

<?php include 'includes/footer.php'; ?>
<script src="js/catalogue.js" defer></script>