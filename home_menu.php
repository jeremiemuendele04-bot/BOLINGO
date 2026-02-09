<?php $current = basename($_SERVER['PHP_SELF']); ?>
<?php

require 'db.php';

$nbNonLu = 0;

if(isset($_SESSION['iduser'])){
    $me = $_SESSION['iduser'];

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE idrecev=? AND statut='non_lu'");
    $stmt->execute([$me]);
    $nbNonLu = $stmt->fetchColumn();
}

/* format badge */
$badge = "";
if($nbNonLu > 0){
    $badge = ($nbNonLu >= 10) ? "9+" : $nbNonLu;
}
?>



<nav class="home-menu d-flex align-items-center justify-content-center">
        <a href="home.php" class="<?= $current=='home.php'?'active':'' ?> px-2 px-md-0 py-2 py-md-0"> <i class="bi bi-house-fill fs-4 fs-md-5"></i> <span>Accueil</span> 
        </a>

        <a href="explorer.php" class="<?= $current=='explorer.php'?'active':'' ?> px-2 px-md-0 py-2 py-md-0"> <i class="bi bi-compass-fill fs-4 fs-md-5"></i> <span>Explorer</span> 
        </a> 

        <a href="liste_like.php" class="<?= $current=='liste_like.php'?'active':'' ?> px-2 px-md-0 py-2 py-md-0"> <i class="bi bi-balloon fs-4 fs-md-5"></i> <span>Like</span>
        </a>

    <a href="liste.php" class="<?= $current=='liste.php'?'active':'' ?> px-2 px-md-0 py-2 py-md-0 position-relative">
    <i class="bi bi-chat-dots-fill fs-4 fs-md-5"></i>
    <span>Messages</span>

    <?php if($badge): ?>
       <span id="msgBadge"
      class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill"
      style="font-size:11px; <?= $badge ? '' : 'display:none;' ?>">
      <?= $badge ?>
</span>

    <?php endif; ?>
</a>
  
    
        <a href="profil.php" class="<?= $current=='profil.php'?'active':'' ?> px-2 px-md-0 py-2 py-md-0"> <i class="bi bi-person-fill fs-4 fs-md-5"></i> <span>Profil</span> 
        </a> 
</nav>