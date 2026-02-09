<?php
session_start();
require 'db.php';

if (!isset($_SESSION['iduser'])) {
    header("Location: login.php");
    exit;
}

$myId = $_SESSION['iduser'];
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


/* ================= AJAX LIKE / UNLIKE ================= */
if (isset($_POST['like_action'], $_POST['target_id'])) {
    $target = (int)$_POST['target_id'];

    $q = $pdo->prepare("SELECT idlike FROM `like` WHERE idlikessend=? AND idlikereceve=?");
    $q->execute([$myId, $target]);

    if ($q->fetch()) {
        $pdo->prepare("DELETE FROM `like` WHERE idlikessend=? AND idlikereceve=?")
            ->execute([$myId, $target]);
        echo json_encode(['status' => 'removed']);
    } else {
        $pdo->prepare("INSERT INTO `like` (idlikessend, idlikereceve) VALUES (?, ?)")
            ->execute([$myId, $target]);
        echo json_encode(['status' => 'added']);
    }
    exit;
}

/* ================= MON SEXE ================= */
$stmt = $pdo->prepare("SELECT sexe FROM user WHERE iduser=?");
$stmt->execute([$myId]);
$mySexe = $stmt->fetchColumn();

/* ================= SEXE OPPOSÉ ================= */
$targetSexe = ($mySexe === 'M') ? 'F' : 'M';

/* ================= PROFILS ================= */
$stmt = $pdo->prepare("
    SELECT 
        u.iduser,
        u.nom,
        u.photo,
        u.commune,
        TIMESTAMPDIFF(YEAR,u.datenais,CURDATE()) AS age,
        (SELECT COUNT(*) FROM `like` l 
         WHERE l.idlikessend=? AND l.idlikereceve=u.iduser) AS liked
    FROM user u
    WHERE u.sexe=? AND u.iduser!=?
    ORDER BY RAND()
");
$stmt->execute([$myId, $targetSexe, $myId]);
$profiles = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Découvrir</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="home_menu.css">

<style>
:root{--pink:#ff4d88;--glass:rgba(255,255,255,.25);}
body{
    font-family:-apple-system,BlinkMacSystemFont;
    overflow:hidden;
    background:linear-gradient(135deg,#f6c1dc,#eaa0c8);
}

.profile-wrapper{
    height:calc(100vh - 80px);
    display:flex;
    align-items:center;
    justify-content:center;
}

.profile-card{
    width:320px;
    height:520px;
    position:absolute;
    background:var(--glass);
    backdrop-filter:blur(18px);
    border-radius:28px;
    overflow:hidden;
    box-shadow:0 20px 40px rgba(0,0,0,.2);
    transition:.4s;
    display:none;
}

.profile-card.active{display:block}

.profile-img{
    width:100%;
    height:70%;
    object-fit:cover;
}

/* === SWIPE HINT === */
.swipe-arrows{
    position:absolute;
    top:25%;
    left:0;
    width:100%;
    display:flex;
    justify-content:space-between;
    padding:0 25px;
    pointer-events:none;
    animation:fadeHint 3s ease-in-out infinite;
}
.swipe-arrows span{
    font-size:40px;
    color:#fff;
    opacity:.9;
    animation:arrowMove 1.5s ease-in-out infinite;
}
.swipe-arrows span.right{animation-delay:.75s}

@keyframes arrowMove{
    0%{transform:translateX(0);opacity:.2}
    50%{transform:translateX(15px);opacity:1}
    100%{transform:translateX(0);opacity:.2}
}
@keyframes fadeHint{
    0%,100%{opacity:0}
    20%,80%{opacity:1}
}

.profile-info{text-align:center;padding:15px}

.action{
    display:flex;
    justify-content:center;
    gap:12px;
    margin-top:10px;
}

.action a,.balloon{
    padding:10px 22px;
    border-radius:50px;
    background:var(--pink);
    color:#fff;
    text-decoration:none;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:6px;
}

.balloon{
    background:rgba(255,255,255,.6);
    color:#444;
    cursor:pointer;
    transition:.3s;
}
.balloon.liked{
    background:#ff4d88;
    color:#fff;
}

.swipe-left{transform:translateX(-120%) rotate(-15deg);opacity:0}
.swipe-right{transform:translateX(120%) rotate(15deg);opacity:0}
</style>
</head>

<body>

<div class="profile-wrapper">
<?php foreach($profiles as $i=>$u): ?>
<div class="profile-card <?= $i===0?'active':'' ?>">

    <?php if($i===0): ?>
    <div class="swipe-arrows" id="swipeHint">
        <span>‹</span>
        <span class="right">›</span>
    </div>
    <?php endif; ?>

    <img src="uploads/<?= $u['photo'] ?: 'default.png' ?>" class="profile-img">

    <div class="profile-info">
        <h4><?= htmlspecialchars($u['nom']) ?>, <?= $u['age'] ?> ans</h4>
        <p><em>habite</em> : <?= htmlspecialchars($u['commune']) ?></p>

        <div class="action">
            <a href="message.php?id=<?= $u['iduser'] ?>">
                <i class="bi bi-chat-dots-fill"></i> Message
            </a>

            <div class="balloon <?= $u['liked']?'liked':'' ?>" data-id="<?= $u['iduser'] ?>">
                <i class="bi bi-balloon-fill"></i>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php include 'home_menu.php'; ?>

<script>
/* AUTO HIDE SWIPE HINT */
setTimeout(()=>{
    document.getElementById('swipeHint')?.remove();
},6000);

/* SWIPE */
const cards=document.querySelectorAll('.profile-card');
let index=0,startX=0;

const show=i=>{
    cards.forEach(c=>c.classList.remove('active'));
    cards[i].classList.add('active');
};
const next=()=>{
    index=(index+1)%cards.length;
    show(index);
};
const prev=()=>{
    index=(index-1+cards.length)%cards.length;
    show(index);
};

document.addEventListener('touchstart',e=>startX=e.touches[0].clientX);
document.addEventListener('touchend',e=>{
    let d=e.changedTouches[0].clientX-startX;
    if(d>80){
        cards[index].classList.add('swipe-right');
        setTimeout(()=>{cards[index].classList.remove('swipe-right');prev()},300);
    }
    if(d<-80){
        cards[index].classList.add('swipe-left');
        setTimeout(()=>{cards[index].classList.remove('swipe-left');next()},300);
    }
});

/* ================= LIKE AJAX ================= */
document.querySelectorAll('.balloon').forEach(btn=>{
    btn.addEventListener('click', e=>{
        e.preventDefault();
        e.stopPropagation();

        const targetId = btn.dataset.id;

        fetch('',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:new URLSearchParams({
                like_action:1,
                target_id:targetId
            })
        })
        .then(r=>r.json())
        .then(res=>{
            btn.classList.toggle('liked', res.status==='added');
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

    
</body>
</html>
