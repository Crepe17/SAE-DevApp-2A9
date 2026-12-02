<?php
session_start();

$utilisateurs = [
    'Joe' => 'Biden',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (array_key_exists($nom, $utilisateurs)) {

        if ($utilisateurs[$nom] === $password) {
            $_SESSION['SMoradoAntoine'] = $nom;
            
            setcookie("CMoradoAntoine", $nom, time() + 3600, "/");
            
            header('Location: index.php');
            exit();
        } else {
            $message = urlencode("Erreur d'identification... Recommencez");
            header("Location: FormConnexion.php?msgErreur=" . $message);
            exit();
        }

    } else {
        $message = urlencode("Utilisateur Inconnu");
        header("Location: FormConnexion.php?msgErreur=" . $message);
        exit();
    }
}
?>