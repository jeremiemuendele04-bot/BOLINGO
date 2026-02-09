<?php
session_start();
require 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if(!$data || !isset($_SESSION['iduser'])) exit;

$pdo->prepare("REPLACE INTO push_subscriptions(iduser,endpoint,p256dh,auth) VALUES(?,?,?,?)")
->execute([
    $_SESSION['iduser'],
    $data['endpoint'],
    $data['keys']['p256dh'],
    $data['keys']['auth']
]);
