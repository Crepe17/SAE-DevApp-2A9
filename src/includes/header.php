<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$nb_panier = array_sum(is_array($_SESSION['panier'] ?? null) ? $_SESSION['panier'] : []);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Imaginaire – Produits dérivés officiels de jeux vidéo</title>
  <meta name="description" content="Figurines, vêtements, peluches et accessoires officiels de vos licences de jeux vidéo préférées. Expédition sous 48 h.">
  <link rel="icon" type="image/png" href="assets/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Space+Mono&display=swap">
  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <a class="skip" href="#contenu">Aller au contenu</a>

  <header class="site-header">
    <div class="wrap header-inner">
      <a class="logo" href="index.php" aria-label="Imaginaire, accueil">
        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 0l2.6 9.4L24 12l-9.4 2.6L12 24l-2.6-9.4L0 12l9.4-2.6z"/></svg>
        Imaginaire
      </a>
      <nav class="main-nav" aria-label="Navigation principale">
        <a href="#nouveautes">Nouveautés</a>
        <a href="catalogue.php">Catalogue</a>
        <a href="#licences">Licences</a>
      </nav>
      <form class="search" role="search" action="filtre.php">
        <label class="sr-only" for="q">Rechercher</label>
        <button class="search-submit" type="submit" aria-label="Lancer la recherche">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        </button>
        <input id="q" name="q" type="search" maxlength="100" placeholder="Une licence, un produit…" value="<?= htmlspecialchars(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', ENT_QUOTES, 'UTF-8') ?>">
      </form>
      <div class="header-actions">
        <a class="icon-btn" href="compte.php" aria-label="Mon compte">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
        </a>
        <a class="icon-btn cart" href="panier.php" aria-label="Panier<?= $nb_panier > 0 ? ', ' . $nb_panier . ' article' . ($nb_panier > 1 ? 's' : '') : ', vide' ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 016 0"/></svg>
          <?php if ($nb_panier > 0) { ?>
          <span class="cart-count"><?= $nb_panier ?></span>
          <?php } ?>
        </a>
      </div>
    </div>
  </header>
