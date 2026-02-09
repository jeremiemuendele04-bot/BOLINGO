<?php
session_start();
require 'db.php';

if(!isset($_SESSION['iduser'])) exit;

$data = json_decode(file_get_contents("php://input"), true);

$stmt = $pdo->prepare("
INSERT INTO push_subscriptions (iduser, endpoint, p256dh, auth)
VALUES (?, ?, ?, ?)
");

$stmt->execute([
 $_SESSION['iduser'],
 $data['endpoint'],
 $data['keys']['p256dh'],
 $data['keys']['auth']
]);
