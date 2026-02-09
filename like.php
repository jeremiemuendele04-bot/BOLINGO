<?php
session_start();
require 'db.php';

if(!isset($_SESSION['iduser']) || !isset($_GET['id'])){
    exit;
}

$myId = $_SESSION['iduser'];
$otherId = intval($_GET['id']);

// Vérifier si le like existe déjà
$stmt = $pdo->prepare("SELECT idlike FROM `like` WHERE idlikessend=? AND idlikereceve=?");
$stmt->execute([$myId, $otherId]);
$exists = $stmt->fetchColumn();

if($exists){
    // Supprimer le like
    $stmt = $pdo->prepare("DELETE FROM `like` WHERE idlike=?");
    $stmt->execute([$exists]);
    echo json_encode(['status'=>'removed']);
}else{
    // Ajouter le like
    $stmt = $pdo->prepare("INSERT INTO `like` (idlikessend,idlikereceve) VALUES (?,?)");
    $stmt->execute([$myId, $otherId]);
    echo json_encode(['status'=>'added']);
}
?>
