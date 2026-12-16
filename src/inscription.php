<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/connect.inc.php';
    $pdo = $conn;

    $email = $_POST['email'];
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('INSERT INTO client (nom, prenom, email, mot_de_passe_hash) VALUES (?, ?, ?, ?)');
    $stmt->execute([$_POST['nom'], $_POST['prenom'], $email, $hash]);

    session_start();
    $_SESSION['SImaginaire'] = $_POST['nom'];
    $_SESSION['id_client'] = (int) $pdo->lastInsertId();
    header('Location: compte.php');
    exit();
}
include("includes/header.php");
?>
<section class="auth-section">
    <div class="wrap">
        <div class="auth-card">
            <span class="label">Espace membre</span>
            <h1>Inscription</h1>
            <p class="muted small auth-lead">Crée ton compte Imaginaire.</p>

            <form method="POST" action="" class="auth-form">
                <div class="auth-field">
                    <label for="regNom">Nom</label>
                    <input
                        type="text"
                        id="regNom"
                        name="nom"
                        placeholder="Nom"
                        autocomplete="family-name"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="regPrenom">Prénom</label>
                    <input
                        type="text"
                        id="regPrenom"
                        name="prenom"
                        placeholder="Prénom"
                        autocomplete="given-name"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="regEmail">Email</label>
                    <input
                        type="email"
                        id="regEmail"
                        name="email"
                        placeholder="Email"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="regPassword">Mot de passe</label>
                    <input
                        type="password"
                        id="regPassword"
                        name="password"
                        placeholder="Mot de passe"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="btn auth-submit">S'inscrire</button>
            </form>

            <a href="connexion.php">Connexion</a>
        </div>
    </div>
</section>
<?php
include("includes/footer.php");
?>