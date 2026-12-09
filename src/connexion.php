<?php require_once './includes/TraitConnexion.php'; ?>
<?php
    include("includes/header.php")
?>
<section class="auth-section">
    <div class="wrap">
        <div class="auth-card">
            <span class="label">Espace membre</span>
            <h1>Connexion</h1>
            <p class="muted small auth-lead">Accède à ton compte Imaginaire avec ta session et ton cookie.</p>

            <?php if (!empty($_GET['msgErreur'])) : ?>
                <div class="auth-alert" role="alert">
                    <?= htmlspecialchars((string) $_GET['msgErreur'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">
                <div class="auth-field">
                    <label for="exampleInputText">Nom</label>
                    <input
                        type="text"
                        id="exampleInputText"
                        name="nom"
                        placeholder="Entrez votre nom"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="exampleInputPassword">Mot de passe</label>
                    <input
                        type="password"
                        id="exampleInputPassword"
                        name="password"
                        placeholder="Mot de passe"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn auth-submit">Valider</button>
            </form>

            <a href="inscription.php">Inscription</a>
        </div>
    </div>
</section>


<?php
    include("includes/footer.php")
?>