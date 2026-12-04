<?php
    include("includes/header.php")
?>

<link rel="stylesheet" href="css/produit.css">
<main class="wrap product-page">

    <nav class="product-breadcrumb">
        <a href="index.php">Accueil</a>
        <span> / </span>
        <a href="#">Figurines</a>
        <span> / </span>
        <a href="#"><?= $licence = "Super Mario"; ?></a>
        <span> / </span>
        <span><?= $nomProduit = "LEGO Luigi"; ?></span>
    </nav>

    <!-- FICHE PRODUIT -->
    <section class="product-layout">

        <!-- COLONNE GAUCHE : GALERIE -->
        <div class="product-gallery">

            <div class="product-main-image">
                <span class="product-image-label">PIÈCE DE COLLECTION</span>
                <img
                    id="productMainImage"
                    src="<?= $imagePrincipale = "images/luigi-principal.jpg"; ?>"
                    alt="<?= $nomProduit ?>"
                >
            </div>

            <div class="product-thumbnails">
                <button class="product-thumbnail active" type="button"
                    onclick="changeProductImage(this)">
                    <img src="<?= $image1 = "images/luigi-principal.jpg"; ?>" alt="Vue principale">
                </button>

                <button class="product-thumbnail" type="button"
                    onclick="changeProductImage(this)">
                    <img src="<?= $image2 = "images/luigi-detail.jpg"; ?>" alt="Détail du produit">
                </button>

                <button class="product-thumbnail" type="button"
                    onclick="changeProductImage(this)">
                    <img src="<?= $image3 = "images/luigi-boite.jpg"; ?>" alt="Boîte du produit">
                </button>
            </div>

            <div class="gallery-caption">
                <span>01 — 03</span>
                <span>GALERIE PRODUIT</span>
            </div>

        </div>

        <!-- COLONNE DROITE : INFORMATIONS -->
        <div class="product-information">

            <div class="product-topline">
                <span class="label"><?= $licence ?></span>
                <span class="product-reference">RÉF. <?= $reference = "71387"; ?></span>
            </div>

            <h1><?= $nomProduit ?></h1>

            <div class="product-rating">
                <span class="stars">★★★★★</span>
                <strong><?= $note = "4,9"; ?>/5</strong>
                <a href="#product-reviews">(<?= $nombreAvis = "28"; ?> avis)</a>
            </div>

            <div class="product-divider"></div>

            <div class="product-price-block">
                <span class="product-price"><?= $prix = "35,90"; ?> €</span>
                <span class="product-tax">Prix TTC</span>
            </div>

            <p class="product-description">
                <?= $description = "Donnez vie au célèbre univers Super Mario avec cette figurine LEGO Luigi interactive. Retrouvez votre personnage préféré et inventez de nouvelles aventures grâce à ses réactions et ses effets sonores."; ?>
            </p>

            <div class="product-availability">
                <span class="availability-dot"></span>
                <span><?= $disponibilite = "En stock"; ?></span>
                <span class="availability-detail">— Expédition sous 48 h</span>
            </div>

            <div class="product-actions">

                <div class="product-quantity">
                    <button type="button" onclick="updateQuantity(-1)" aria-label="Diminuer">−</button>
                    <input type="number" id="productQuantity" value="1" min="1" aria-label="Quantité">
                    <button type="button" onclick="updateQuantity(1)" aria-label="Augmenter">+</button>
                </div>

                <button type="button" class="product-add-button">
                    Ajouter au panier <span>↗</span>
                </button>

            </div>

            <button type="button" class="product-wishlist">
                ♡ <span>Ajouter à ma liste d'envies</span>
            </button>

            <div class="product-services">

                <div class="service-item">
                    <span class="service-icon">↗</span>
                    <div>
                        <strong>Livraison offerte</strong>
                        <p>Expédition rapide et suivie</p>
                    </div>
                </div>

                <div class="service-item">
                    <span class="service-icon">↺</span>
                    <div>
                        <strong>Retours sous 30 jours</strong>
                        <p>Changez d'avis en toute simplicité</p>
                    </div>
                </div>

                <div class="service-item">
                    <span class="service-icon">◇</span>
                    <div>
                        <strong>Paiement sécurisé</strong>
                        <p>Vos achats en toute confiance</p>
                    </div>
                </div>

            </div>

        </div>

    </section>

    <!-- DESCRIPTION ET CARACTÉRISTIQUES -->
    <section class="section product-specifications">

        <div class="product-section-heading">
            <div>
                <span class="label">EN SAVOIR PLUS</span>
                <h2>Description du produit</h2>
            </div>
            <span class="section-index">01 / INFORMATIONS</span>
        </div>

        <div class="specifications-layout">

            <div class="product-long-description">
                <p><?= $descriptionLongue1 = "Retrouvez tout l'univers de Super Mario avec cette figurine LEGO Luigi. Un personnage emblématique qui permet de recréer les aventures du célèbre jeu vidéo."; ?></p>

                <p><?= $descriptionLongue2 = "Grâce à ses fonctionnalités interactives, Luigi réagit à son environnement et accompagne les enfants dans leurs propres aventures. Une expérience ludique à construire et à personnaliser."; ?></p>

                <p><?= $descriptionLongue3 = "Cette figurine constitue également une excellente idée de cadeau pour les passionnés de LEGO et de l'univers Nintendo."; ?></p>
            </div>

            <div class="product-specification-list">

                <div class="specification-row">
                    <span>Licence</span>
                    <strong><?= $specLicence = "LEGO Super Mario"; ?></strong>
                </div>

                <div class="specification-row">
                    <span>Fabricant</span>
                    <strong><?= $fabricant = "LEGO"; ?></strong>
                </div>

                <div class="specification-row">
                    <span>Référence</span>
                    <strong><?= $reference; ?></strong>
                </div>

                <div class="specification-row">
                    <span>Matière</span>
                    <strong><?= $matiere = "Plastique"; ?></strong>
                </div>

                <div class="specification-row">
                    <span>Âge recommandé</span>
                    <strong><?= $age = "6 ans et plus"; ?></strong>
                </div>

                <div class="specification-row">
                    <span>Alimentation</span>
                    <strong><?= $alimentation = "2 piles AAA"; ?></strong>
                </div>

            </div>

        </div>

    </section>

    <!-- AVIS CLIENTS -->
    <section class="section product-reviews" id="product-reviews">

        <div class="product-section-heading">
            <div>
                <span class="label">ILS ONT DONNÉ LEUR AVIS</span>
                <h2>Avis clients</h2>
            </div>
            <span class="section-index">02 / AVIS</span>
        </div>

        <div class="reviews product-reviews-grid">

            <div class="product-rating-summary">
                <span class="stars">★★★★★</span>
                <strong><?= $note ?>/5</strong>
                <span><?= $nombreAvis ?> avis clients</span>
            </div>

            <article class="product-review">
                <div class="stars">★★★★★</div>
                <h3><?= $titreAvis1 = "Super LEGO !"; ?></h3>
                <p><?= $avis1 = "Mes enfants sont fans de Mario et sont très contents de ce Luigi. Très beau produit !"; ?></p>
                <footer><?= $auteurAvis1 = "Client vérifié"; ?> <span>·</span> <?= $dateAvis1 = "14 octobre 2026"; ?></footer>
            </article>

            <article class="product-review">
                <div class="stars">★★★★★</div>
                <h3><?= $titreAvis2 = "Excellent produit"; ?></h3>
                <p><?= $avis2 = "Une très belle figurine, fidèle à l'univers du jeu. Je recommande !"; ?></p>
                <footer><?= $auteurAvis2 = "Client vérifié"; ?> <span>·</span> <?= $dateAvis2 = "18 octobre 2026"; ?></footer>
            </article>

        </div>

    </section>

    <!-- PRODUITS ASSOCIÉS -->
    <section class="section product-related">

        <div class="product-section-heading">
            <div>
                <span class="label">POUR COMPLÉTER VOTRE COLLECTION</span>
                <h2>Vous aimerez aussi</h2>
            </div>
            <a href="#" class="link-more">Voir la collection ↗</a>
        </div>

        <div class="products">

            <article class="product">
                <button type="button" class="wish" aria-label="Ajouter aux favoris">♡</button>
                <a href="#">
                    <img src="<?= $imageAssocie1 = "images/lego-mario.jpg"; ?>" alt="LEGO Mario">
                    <p class="product-licence">SUPER MARIO</p>
                    <h3><?= $nomAssocie1 = "LEGO Mario"; ?></h3>
                    <p class="price"><?= $prixAssocie1 = "35,90"; ?> €</p>
                </a>
            </article>

            <article class="product">
                <button type="button" class="wish" aria-label="Ajouter aux favoris">♡</button>
                <a href="#">
                    <img src="<?= $imageAssocie2 = "images/lego-peach.jpg"; ?>" alt="LEGO Peach">
                    <p class="product-licence">SUPER MARIO</p>
                    <h3><?= $nomAssocie2 = "LEGO Peach"; ?></h3>
                    <p class="price"><?= $prixAssocie2 = "35,90"; ?> €</p>
                </a>
            </article>

            <article class="product">
                <button type="button" class="wish" aria-label="Ajouter aux favoris">♡</button>
                <a href="#">
                    <img src="<?= $imageAssocie3 = "images/mario-kart.jpg"; ?>" alt="Mario Kart">
                    <p class="product-licence">SUPER MARIO</p>
                    <h3><?= $nomAssocie3 = "Figurine Mario Kart"; ?></h3>
                    <p class="price"><?= $prixAssocie3 = "19,90"; ?> €</p>
                </a>
            </article>

            <article class="product">
                <button type="button" class="wish" aria-label="Ajouter aux favoris">♡</button>
                <a href="#">
                    <img src="<?= $imageAssocie4 = "images/mario-amiibo.jpg"; ?>" alt="Amiibo Mario">
                    <p class="product-licence">SUPER MARIO</p>
                    <h3><?= $nomAssocie4 = "Amiibo Mario"; ?></h3>
                    <p class="price"><?= $prixAssocie4 = "14,90"; ?> €</p>
                </a>
            </article>

        </div>

    </section>

</main>

<script>
    function updateQuantity(change) {
        const quantityInput = document.getElementById("productQuantity");

        let quantity = parseInt(quantityInput.value) || 1;

        quantity += change;

        if (quantity < 1) {
            quantity = 1;
        }

        quantityInput.value = quantity;
    }
</script>

<?php
    include("includes/footer.php")
?>
