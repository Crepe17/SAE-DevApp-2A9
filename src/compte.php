<?php 
session_start();

if (!isset($_SESSION['SImaginaire'])) {
    header('Location: connexion.php');
    exit();
}
?>
<?php
    include("includes/header.php")
?>
<main class="wrap">
    <h1>Mon compte</h1>
    <p><a href="souhaits.php">Ma liste de souhaits</a></p>
</main>
<?php
    include("includes/footer.php")
?>