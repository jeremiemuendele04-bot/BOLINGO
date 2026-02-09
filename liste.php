<?php
session_start();
require 'db.php';

/* ERREURS DEV */
ini_set('display_errors', 1);
error_reporting(E_ALL);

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


if (!isset($_SESSION['iduser'])) {
    header("Location: login.php");
    exit;
}

$id = $_SESSION['iduser'];

/* ===== AJAX : SUPPRIMER CONVERSATION ===== */
if (isset($_POST['delete'], $_POST['other_id'])) {
    $other = (int)$_POST['other_id'];

    $pdo->prepare("
        DELETE FROM messages
        WHERE (idsend=? AND idrecev=?)
           OR (idsend=? AND idrecev=?)
    ")->execute([$id,$other,$other,$id]);
    exit;
}

/* ===== AJAX : MARQUER COMME LU ===== */
if (isset($_POST['mark_read'], $_POST['other_id'])) {
    $other = (int)$_POST['other_id'];

    $pdo->prepare("
        UPDATE messages 
        SET statut='lu'
        WHERE idsend=? AND idrecev=?
    ")->execute([$other,$id]);
    exit;
}

/* ===== AJAX : CHARGER DISCUSSIONS ===== */
if (isset($_GET['ajax']) && $_GET['ajax'] === 'load') {

    $stmt = $pdo->prepare("
        SELECT 
            u.iduser,u.nom,u.photo,
            m.contenu,m.dateheure,m.statut,m.idsend,m.idrecev
        FROM messages m
        JOIN user u 
            ON u.iduser = IF(m.idsend=:me,m.idrecev,m.idsend)
        WHERE (m.idsend=:me OR m.idrecev=:me)
        AND m.idmes = (
            SELECT idmes FROM messages
            WHERE (idsend=m.idsend AND idrecev=m.idrecev)
               OR (idsend=m.idrecev AND idrecev=m.idsend)
            ORDER BY dateheure DESC LIMIT 1
        )
        ORDER BY m.dateheure DESC
    ");
    $stmt->execute(['me'=>$id]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$conversations) {
        echo '<div class="alert alert-secondary text-center">Aucune discussion</div>';
        exit;
    }

    foreach ($conversations as $c):
    ?>
    <div class="item"
        onclick="openChat(<?= $c['iduser'] ?>)"
        oncontextmenu="showDelete(event,<?= $c['iduser'] ?>)">

        <img src="<?= $c['photo'] ? 'uploads/'.$c['photo'] : 'https://via.placeholder.com/55' ?>" class="avatar me-3">

        <div class="flex-grow-1">
            <div class="msg-top">
                <span><?= htmlspecialchars($c['nom']) ?></span>
                <span class="msg-date"><?= date('d/m H:i', strtotime($c['dateheure'])) ?></span>
            </div>

            <div class="msg-preview">
                <?= htmlspecialchars(mb_strimwidth($c['contenu'],0,40,'…')) ?>
            </div>

            <!-- ===== STATUT MESSAGE (AJOUT DEMANDÉ) ===== -->
            <?php
            // Si c'est moi qui ai envoyé
            if ($c['idsend'] == $id) {

                if ($c['statut'] === 'lu') {
                    echo '<span class="badge bg-success mt-1">Lu</span>';
                } else {
                    echo '<span class="badge bg-primary mt-1">Envoyé</span>';
                }

            // Si j’ai reçu le message
            } else {

                if ($c['statut'] === 'lu') {
                    echo '<span class="badge bg-success mt-1">Lu</span>';
                } else {
                    echo '<span class="badge bg-danger mt-1">Non lu</span>';
                }
            }
            ?>
        </div>
    </div>
    <?php endforeach;
    exit;
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>💬 Mes discussions</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="home_menu.css">

<style>
:root{
    --pink:#ff4d88;
    --glass:rgba(255,255,255,.25);
}

/* MODE SOMBRE */
@media(prefers-color-scheme:dark){
    body{background:#0f172a;color:#e5e7eb;}
}

/* MODE CLAIR */
@media(prefers-color-scheme:light){
    body{background:linear-gradient(135deg,#f6c1dc,#eaa0c8);}
}

body{
    font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto;
    padding-bottom:80px;
}

.item{
    background:var(--glass);
    backdrop-filter:blur(14px);
    border-radius:16px;
    padding:12px;
    margin-bottom:10px;
    display:flex;
    align-items:center;
    cursor:pointer;
}

.item:hover{opacity:.85}
.avatar{width:55px;height:55px;border-radius:50%;object-fit:cover}
.msg-top{display:flex;justify-content:space-between;font-weight:600}
.msg-preview{font-size:.85rem;opacity:.8}
.msg-date{font-size:.75rem;opacity:.7}
</style>
</head>

<body>

<div class="container py-3">
<h4 class="text-center mb-3">💬 Mes discussions</h4>
<div id="conversationList"></div>
</div>

<!-- MODAL SUPPRESSION -->
<div class="modal fade" id="deleteModal">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-body text-center">
<p>Supprimer cette discussion ?</p>
<button class="btn btn-danger me-2" onclick="deleteConv()">Supprimer</button>
<button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
let deleteId=null;

function loadConversations(){
    fetch(location.pathname + '?ajax=load')
    .then(r=>r.text())
    .then(html=>{
        document.getElementById('conversationList').innerHTML = html;
    });
}

function openChat(id){
    fetch(location.pathname,{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'mark_read=1&other_id='+id
    }).then(()=>{
        location.href='message.php?id='+id;
    });
}

function showDelete(e,id){
    e.preventDefault();
    deleteId=id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

function deleteConv(){
    fetch(location.pathname,{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'delete=1&other_id='+deleteId
    }).then(()=>loadConversations());
}

loadConversations();
setInterval(loadConversations,9000);
</script>
    
    

<?php include 'home_menu.php'; ?>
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
