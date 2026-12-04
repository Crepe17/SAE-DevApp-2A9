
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
<?php
    include("includes/footer.php")
?>