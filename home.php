<?php
session_start();
require 'db.php';

if(!isset($_SESSION['iduser'])){
    header("Location: login.php");
    exit;
}

$myId = $_SESSION['iduser'];

/* ================= USER CONNECTÉ ================= */
$stmt = $pdo->prepare("SELECT sexe FROM user WHERE iduser=?");
$stmt->execute([$myId]);
$me = $stmt->fetch();

/* ================= TOUS LES PROFILS (SEXE OPPOSÉ) ================= */
$sql = "
SELECT
    u.iduser,
    u.nom,
    u.photo,
    u.sexe,
    u.commune,
    u.mail,
    u.telephone,
    TIMESTAMPDIFF(YEAR,u.datenais,CURDATE()) AS age
FROM user u
WHERE u.iduser != ?
AND u.sexe != ?
ORDER BY RAND()

";
$stmt = $pdo->prepare($sql);
$stmt->execute([$myId, $me['sexe']]);
$users = $stmt->fetchAll();

/* ================= VÉRIFIER SI DÉJÀ LIKÉ ================= */
function checkLiked($pdo, $myId, $otherId){
    $stmt = $pdo->prepare("SELECT idlike FROM `like` WHERE idlikessend=? AND idlikereceve=?");
    $stmt->execute([$myId,$otherId]);
    return $stmt->fetchColumn() ? true : false;
}

/* ================= PRÉFÉRENCES (OPTIONNEL) ================= */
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
?>
<?php
session_start();
require 'db.php';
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

?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Home</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="home_menu.css">

<style>
:root{
    --bg-light:linear-gradient(135deg,#f6c1dc,#eaa0c8);
    --bg-dark:#0f172a;
    --glass:rgba(255,255,255,.2);
}
    .name, .age { color:#fff !important; }

@media (prefers-color-scheme: dark){ body{background:var(--bg-dark);} }
@media (prefers-color-scheme: light){ body{background:var(--bg-light);} }

body{
    font-family:-apple-system,BlinkMacSystemFont;
    color:#fff;
}

.card{
    background:var(--glass);
    backdrop-filter:blur(14px);
    border:none;
    border-radius:22px;
    overflow:hidden;
}

.avatar{
    width:100%;
    height:220px;
    object-fit:cover;
    border-radius:18px;
}

.photo-box{ position:relative; cursor:pointer; }

.watermark{
    position:absolute;
    top:10px;
    left:12px;
    font-size:14px;
    font-weight:600;
    opacity:.3;
}

.actions{
    position:absolute;
    bottom:12px;
    left:50%;
    transform:translateX(-50%);
    display:flex;
    gap:18px;
}

.btn-like,
.actions a{
    width:44px;
    height:44px;
    border-radius:50%;
    background:rgba(255,255,255,.4);
    display:flex;
    align-items:center;
    justify-content:center;
    border:none;
}

.btn-like i.liked{
    color:#fff;
    background:#ff4d88;
    border-radius:50%;
    padding:8px;
}

.modal-content{
    background:rgba(255,255,255,.25);
    backdrop-filter:blur(20px);
    color:#fff;
    border-radius:26px;
}
</style>
</head>

<body>

<div class="container py-4">
<h4 class="text-center mb-4">💖 Profils disponibles</h4>

<div class="row g-4">

<?php foreach($users as $u): ?>
<div class="col-6 col-md-3 col-lg-2">

<div class="card p-2">

<div class="photo-box"
     data-bs-toggle="modal"
     data-bs-target="#user<?= $u['iduser'] ?>">

<div class="watermark">Bolingo💓</div>

<img src="uploads/<?= $u['photo'] ?: 'default.png' ?>" class="avatar">

<div class="actions">
    <button class="btn-like" data-id="<?= $u['iduser'] ?>">
        <i class="bi bi-balloon-heart-fill <?= checkLiked($pdo,$myId,$u['iduser']) ? 'liked' : '' ?>"></i>
    </button>

    <a href="message.php?id=<?= $u['iduser'] ?>">
        <i class="bi bi-chat-dots-fill"></i>
    </a>
</div>
</div>

<p class="mt-2 mb-0 fw-bold text-center name"><?= htmlspecialchars($u['nom']) ?></p>
<small class="text-center d-block age"><?= $u['age'] ?> ans</small>

</div>
</div>

<!-- ================= MODAL PROFIL ================= -->
<div class="modal fade" id="user<?= $u['iduser'] ?>">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content p-4">

<img src="uploads/<?= $u['photo'] ?: 'default.png' ?>" class="avatar mb-3">

<p><strong>Nom :</strong> <?= htmlspecialchars($u['nom']) ?></p><hr>
<p><strong>Âge :</strong> <?= $u['age'] ?> ans</p><hr>
<p><strong>Commune :</strong> <?= $u['commune'] ?: '—' ?></p><hr>
<p><strong>Sexe :</strong> <?= $u['sexe'] ?></p><hr>

<?php foreach(getPrefsQA($pdo,$u['iduser']) as $pref): ?>
<p><strong><?= $pref['libpref'] ?> :</strong> <?= $pref['libtypepref'] ?></p><hr>
<?php endforeach; ?>

<button class="btn btn-outline-light w-100" data-bs-dismiss="modal">Fermer</button>

</div>
</div>
</div>

<?php endforeach; ?>

</div>
</div>

<?php include 'home_menu.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    
/* ================= LIKE AJAX ================= */
document.querySelectorAll('.btn-like').forEach(btn=>{
    btn.addEventListener('click', e=>{
        e.preventDefault();
        e.stopPropagation();

        const id = btn.dataset.id;
        fetch(`like.php?id=${id}`)
        .then(res => res.json())
        .then(data=>{
            btn.querySelector('i').classList.toggle('liked', data.status === 'added');
        });
    });
});
</script>


    <audio id="notifSound" preload="auto">
    <source src="assets/notif.mp3" type="audio/mpeg">
</audio>

    
<script>
/* Débloque le son une seule fois après un clic utilisateur */
document.addEventListener("click", () => {
    const s = document.getElementById("notifSound");
    if(s){
        s.play().then(() => {
            s.pause();
            s.currentTime = 0;
        }).catch(()=>{});
    }
}, { once:true });
</script>

    <script>
let lastCount = <?= (int)$nbNonLu ?>;

setInterval(async () => {
    try{
        const res = await fetch("<?= $current ?>?action=count");
        const nb = parseInt((await res.text()).trim());

        if(isNaN(nb)) return;

        const badge = document.getElementById("msgBadge");
        const sound = document.getElementById("notifSound");

        /* Son seulement si nouveau message */
        if(nb > lastCount && sound){
            sound.currentTime = 0;
            sound.play().catch(()=>{});
        }

        lastCount = nb;

        badge.style.display = nb > 0 ? "inline-block" : "none";
        badge.innerHTML = nb >= 10 ? "9+" : nb;

    }catch(e){}
}, 5000);
</script>

    
   <link rel="manifest" href="/manifest.json">
<script src="/push.js"></script>
 
</body>
</html>
