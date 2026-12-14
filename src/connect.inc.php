<?php 
try {
    $conn = new PDO(
        'mysql:host=127.0.0.1;dbname=imaginaire;charset=utf8mb4', 
        'root', 
        'root', 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION 
        ]
    );
} catch (PDOException $e) {
    echo "Erreur: ".$e->getMessage()."<br>";
    die();
}
?>