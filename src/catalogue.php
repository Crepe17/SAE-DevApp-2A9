<?php

require_once __DIR__ . '/includes/filtre.php';

ob_start();
include __DIR__ . '/includes/footer.php';
$html_footer = ob_get_clean();

include __DIR__ . '/includes/header.php';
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
  <nav class="tabs" aria-label="Catégories"><?= $html_onglets ?></nav>

  <div class="catalogue-layout">

    <!-- ===== Filtres ===== -->
    <aside class="filters">
      <details class="filters-wrap" open>
        <summary>Filtres</summary>

        <form id="filtres" method="get" action="catalogue.php">
          <?= $html_champs_caches ?>

          <div class="filters-head">
            <h2>Filtres</h2>
            <a class="reset" href="catalogue.php">Réinitialiser</a>
          </div>

          <fieldset>
            <legend>Licence</legend>
            <?= $html_licences ?>
          </fieldset>

          <fieldset>
            <legend>Marque</legend>
            <?= $html_marques ?>
          </fieldset>

          <fieldset>
            <legend>Prix</legend>
            <div class="price-range">
              <label><span class="sr-only">Prix minimum</span>
                <input type="number" name="prix_min" min="<?= $prix_global_min_txt ?>" max="<?= $prix_global_max_txt ?>" step="0.01" value="<?= $prix_min_txt ?>"> €</label>
              <span aria-hidden="true">–</span>
              <label><span class="sr-only">Prix maximum</span>
                <input type="number" name="prix_max" min="<?= $prix_global_min_txt ?>" max="<?= $prix_global_max_txt ?>" step="0.01" value="<?= $prix_max_txt ?>"> €</label>
            </div>
          </fieldset>

          <fieldset>
            <legend>Taille</legend>
            <div class="sizes"><?= $html_tailles ?></div>
          </fieldset>

          <fieldset>
            <legend>Disponibilité</legend>
            <label class="check">
              <input type="checkbox" name="en_stock" value="1"<?= $en_stock ? ' checked' : '' ?>>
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
        <div class="chips"><?= $html_puces ?></div>
        <div class="sort">
          <label for="tri" class="sr-only">Trier par</label>
          <select id="tri" name="tri" form="filtres" onchange="this.form.submit()"><?= $html_tris ?></select>
        </div>
      </div>

      <?= $html_resultats ?>

    </section>
  </div>
</main>

<?= $html_footer ?>
