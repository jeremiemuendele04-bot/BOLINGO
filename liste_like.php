<?php
session_start();
require 'db.php';

if(!isset($_SESSION['iduser'])){
    header("Location: login.php");
    exit;
}
/* ===== AJAX COUNT STRICT ===== */
if(isset($_GET['action']) && $_GET['action']=="count"){
    session_start();
    require 'db.php';

    if(!isset($_SESSION['iduser'])){
        echo 0;
        exit;
    }

    $me = $_SESSION['iduser'];

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE idrecev=? AND statut='non_lu'");
    $stmt->execute([$me]);

    echo (int)$stmt->fetchColumn();
    exit;
}


$myId = $_SESSION['iduser'];

/* Fonction pour vérifier si un profil est liké par moi */
function checkLiked($pdo, $myId, $otherId){
    $stmt = $pdo->prepare("SELECT idlike FROM `like` WHERE idlikessend=? AND idlikereceve=?");
    $stmt->execute([$myId,$otherId]);
    return $stmt->fetchColumn() ? true : false;
}

/* Fonction pour récupérer les préférences */
function getPrefsQA($pdo,$id){
    $q = $pdo->prepare("
        SELECT p.libpref, tp.libtypepref
        FROM pre_use pu
        JOIN type_pref tp ON tp.idtypepref = pu.idtyp
        JOIN preference p ON p.idpref = tp.idpref
        WHERE pu.iduse=?
    ");
    $q->execute([$id]);
    return $q->fetchAll();
}

/* ===== Aime-moi (users qui ont liké mon profil) ===== */
$stmt = $pdo->prepare("
    SELECT u.iduser, u.nom, u.photo, u.sexe, u.commune, u.mail, u.telephone,
    TIMESTAMPDIFF(YEAR,u.datenais,CURDATE()) AS age
    FROM `like` l
    JOIN user u ON u.iduser = l.idlikessend
    WHERE l.idlikereceve=?
");
$stmt->execute([$myId]);
$likedMe = $stmt->fetchAll();

/* ===== Mes likes (profils que j'ai liké) ===== */
$stmt = $pdo->prepare("
    SELECT u.iduser, u.nom, u.photo, u.sexe, u.commune, u.mail, u.telephone,
    TIMESTAMPDIFF(YEAR,u.datenais,CURDATE()) AS age
    FROM `like` l
    JOIN user u ON u.iduser = l.idlikereceve
    WHERE l.idlikessend=?
");
$stmt->execute([$myId]);
$myLikes = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Aime / Likes</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="home_menu.css">

<style>
/* THEME */
:root{
    --bg-light:linear-gradient(135deg,#f6c1dc,#eaa0c8);
    --bg-dark:#0f172a;
    --glass:rgba(255,255,255,.2);
}
@media (prefers-color-scheme: dark){
    body{background:var(--bg-dark); color:#e5e7eb;}
}
@media (prefers-color-scheme: light){
    body{background:var(--bg-light); color:#000;}
}

body{font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;}

.card{
    background:var(--glass);
    backdrop-filter:blur(14px);
    border:none;
    border-radius:22px;
    overflow:hidden;
    cursor:pointer;
    transition:.3s;
}
.card:hover{transform:scale(1.02);}
.avatar{
    width:100%;
    height:180px;
    object-fit:cover;
    border-radius:16px;
}

/* ACTIONS */
.btn-like{
    width:40px; height:40px; border-radius:50%; border:none; display:flex;
    align-items:center; justify-content:center; font-size:18px; transition:.2s;
    background:rgba(255,255,255,.4);
}
.btn-like .liked{color:#fff; background:#ff4d88; border-radius:50%; padding:6px;}

/* PREFS */
.prefs span{font-size:0.75rem; color:#ddd; margin-right:4px;}

/* TITRE */
h4{text-align:center; margin-bottom:1rem;}
</style>
</head>

<body>
<div class="container py-4">

<h4>💖 Mes interactions</h4>

<!-- TABS -->
<ul class="nav nav-tabs mb-3" id="likeTab" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="likedMe-tab" data-bs-toggle="tab" data-bs-target="#likedMe" type="button">Ceux que j'intéresse</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="myLikes-tab" data-bs-toggle="tab" data-bs-target="#myLikes" type="button">Mes likes</button>
  </li>
</ul>

<div class="tab-content" id="likeTabContent">

<!-- AIME-MOI -->
<div class="tab-pane fade show active" id="likedMe" role="tabpanel">
<div class="row g-3">
<?php foreach($likedMe as $u): ?>
<div class="col-6 col-md-3">
    <div class="card p-2">
        <img src="uploads/<?= $u['photo'] ?: 'default.png' ?>" class="avatar mb-2">
        <p class="fw-bold text-center"><?= htmlspecialchars($u['nom']) ?></p>
        <small class="d-block text-center"><?= $u['age'] ?> ans</small>
        <div class="d-flex justify-content-center mt-2 gap-2">
<a class="msg" href="message.php?id=<?= $u['iduser'] ?>">
<i class="bi bi-chat-dots-fill"></i>
</a>
        </div>
       
    </div>
</div>
<?php endforeach; ?>
</div>
</div>

<!-- MES LIKES -->
<div class="tab-pane fade" id="myLikes" role="tabpanel">
<div class="row g-3">
<?php foreach($myLikes as $u): ?>
<div class="col-6 col-md-3">
    <div class="card p-2">
        <img src="uploads/<?= $u['photo'] ?: 'default.png' ?>" class="avatar mb-2">
        <p class="fw-bold text-center"><?= htmlspecialchars($u['nom']) ?></p>
        <small class="d-block text-center"><?= $u['age'] ?> ans</small>
        <div class="d-flex justify-content-center mt-2 gap-2">
          <a class="msg" href="message.php?id=<?= $u['iduser'] ?>">
<i class="bi bi-chat-dots-fill"></i>
</a>
        </div>
       
    </div>
</div>
<?php endforeach; ?>
</div>
</div>

</div>
</div>

<?php include 'home_menu.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- AJAX LIKE -->
<script>
document.querySelectorAll('.btn-like').forEach(btn=>{
    btn.addEventListener('click', e=>{
        e.preventDefault();
        const id = btn.dataset.id;
        fetch(`like.php?id=${id}`)
        .then(res=>res.json())
        .then(data=>{
            const icon = btn.querySelector('i');
            if(data.status=='added'){ icon.classList.add('liked'); }
            else{ icon.classList.remove('liked'); }
        });
    });
});
</script>
    
    <script>
let lastCount = <?= (int)$nbNonLu ?>;

setInterval(() => {
    fetch("<?= $current ?>?action=count")
    .then(res => res.text())
    .then(text => {

        let nb = Number(text.trim());
        if(isNaN(nb)) return;

        const badge = document.getElementById("msgBadge");

        if(nb < lastCount) nb = lastCount;
        lastCount = nb;

        badge.style.display = nb > 0 ? "inline-block" : "none";
        badge.innerHTML = nb >= 10 ? "9+" : nb;
    })
    .catch(()=>{});
}, 5000);
</script>


</body>
</html>
