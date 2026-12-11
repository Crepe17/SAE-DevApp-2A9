<?php
    include("includes/header.php")
?>

<main id="contenu">

  <section class="wrap section">
    <p class="label">À propos</p>
    <h1 style="font-size: clamp(2rem, 5vw, 3rem); font-weight: 500; margin-top: 16px; max-width: 750px;">
      À propos de nous
    </h1>
    <p class="muted" style="max-width: 700px; margin-top: 20px;">
      Bienvenue dans notre univers, un espace dédié à tous ceux qui aiment collectionner, découvrir et partager leur passion pour les mondes qui les font rêver.
    </p>
  </section>

  <section class="wrap section">
    <div class="section-head">
      <h2>Notre histoire</h2>
      <p class="label">D'où vient notre passion</p>
    </div>

    <div style="max-width: 800px;">
      <p class="muted" style="margin-bottom: 16px;">
        À l'origine de notre boutique, il y a une passion commune pour les jeux vidéo, les figurines, les univers fantastiques et la culture geek. Des heures passées à explorer Hyrule, à parcourir les aventures de Pokémon ou à découvrir de nouveaux personnages ont fait naître l'envie de partager ces univers autrement.
      </p>
      <p class="muted" style="margin-bottom: 16px;">
        Nous avons imaginé cette boutique comme un lieu où chaque passionné pourrait retrouver un morceau de son univers favori. Des objets de collection aux vêtements, en passant par les accessoires et les figurines, chaque catégorie reflète cette envie de faire vivre la pop culture au quotidien.
      </p>
      <p class="muted">
        Aujourd'hui, notre ambition reste la même : proposer une sélection de produits qui parlent aux passionnés et qui permettent à chacun d'exprimer ses goûts et sa personnalité.
      </p>
    </div>
  </section>

  <section class="wrap section">
    <div class="section-head">
      <h2>Un univers, plusieurs passions</h2>
      <p class="label">Nos inspirations</p>
    </div>

    <div class="categories">
      <a class="category" href="catalogue.php?licence=zelda">
        <img src="assets/hero-zelda.jpg" width="600" height="400" loading="lazy" alt="Univers The Legend of Zelda">
        <span>The Legend of Zelda</span>
      </a>
      <a class="category" href="catalogue.php?licence=pokemon">
        <img src="assets/funko-pikachu.jpg" width="600" height="400" loading="lazy" alt="Univers Pokémon">
        <span>Pokémon</span>
      </a>
      <a class="category" href="catalogue.php?licence=super-mario">
        <img src="assets/lego-luigi.webp" width="600" height="400" loading="lazy" alt="Univers Super Mario">
        <span>Super Mario</span>
      </a>
    </div>
  </section>

  <section class="wrap section">
    <div class="section-head">
      <h2>Ce qui nous définit</h2>
      <p class="label">Nos valeurs</p>
    </div>

    <div class="perks-inner">
      <div>
        <strong>La passion</strong>
        <p class="muted small">Nous partageons votre enthousiasme pour les jeux vidéo, les collections et les univers imaginaires.</p>
      </div>

      <div>
        <strong>La découverte</strong>
        <p class="muted small">Nous aimons faire découvrir des produits et des univers variés, pour tous les profils de passionnés.</p>
      </div>

      <div>
        <strong>Le partage</strong>
        <p class="muted small">La pop culture rassemble. Nous souhaitons contribuer à faire vivre cette passion au quotidien.</p>
      </div>
    </div>
  </section>

  <section class="wrap section" style="margin-bottom: 100px;">
    <div class="section-head">
      <h2>Bien plus que des produits</h2>
      <p class="label">Notre vision</p>
    </div>

    <div style="max-width: 800px;">
      <p class="muted" style="margin-bottom: 16px;">
        Pour nous, une figurine n'est pas simplement un objet décoratif. Un vêtement aux couleurs de son jeu préféré n'est pas simplement un vêtement. Ce sont des façons de prolonger une aventure, de se rappeler un souvenir ou d'afficher une passion.
      </p>
      <p class="muted">
        C'est cette dimension que nous souhaitons mettre en avant à travers notre boutique : proposer des articles qui ont du sens pour ceux qui les choisissent et qui font partie de leur univers.
      </p>
    </div>
  </section>
  
  <section class="wrap" style="text-align: center; padding-bottom: 72px;">
  <a class="btn" href="catalogue.php">
    Découvrir nos articles
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
      <path d="M7 17L17 7M8 7h9v9"/>
    </svg>
  </a>
</section>

</main>

<?php
    include("includes/footer.php")
?>
