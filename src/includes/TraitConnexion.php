<?php
session_start();

require_once __DIR__ . '/../connect.inc.php';
$pdo = $conn;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    $stmt = $pdo->prepare('SELECT id_client, nom, mot_de_passe_hash FROM client WHERE nom = ?');
    $stmt->execute([$nom]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if (password_verify($password, $user['mot_de_passe_hash'])) {
            $_SESSION['SImaginaire'] = $user['nom'];
            $_SESSION['id_client'] = $user['id_client'];
            setcookie("CImaginaire", $user['nom'], time() + 3600, "/");
            header('Location: compte.php');
            exit();
        } else {
            $message = urlencode("Erreur d'identification... Recommencez");
            header("Location: connexion.php?msgErreur=" . $message);
            exit();
        }
    } else {
        $message = urlencode("Utilisateur Inconnu");
        header("Location: connexion.php?msgErreur=" . $message);
        exit();
    }
}
?>