<?php
$host = "sql104.infinityfree.com";
$dbname = "if0_40733_techsiencebdd";
$user = "if0_40733229";
$pass = "GJu1nfkdwQQ6z";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}
