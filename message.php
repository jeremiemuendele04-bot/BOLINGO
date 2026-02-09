<?php
session_start();
require 'db.php';

ini_set('display_errors',1);
error_reporting(E_ALL);

if(!isset($_SESSION['iduser'])) exit;
$me = $_SESSION['iduser'];

/* ================= LOAD ================= */
if(isset($_GET['action']) && $_GET['action']=="load"){
    $other = intval($_GET['id']);

    $pdo->prepare("
        UPDATE messages 
        SET statut='lu' 
        WHERE idsend=? AND idrecev=? AND statut='non_lu'
    ")->execute([$other,$me]);

    $stmt = $pdo->prepare("
        SELECT * FROM messages
        WHERE (idsend=? AND idrecev=?)
           OR (idsend=? AND idrecev=?)
        ORDER BY dateheure
    ");
    $stmt->execute([$me,$other,$other,$me]);

    while($m=$stmt->fetch()){
        $mine = $m['idsend']==$me;
        $class = $mine ? "msg msg-me" : "msg msg-you";

        $menuAttr = ($mine && $m['statut']=="non_lu")
            ? "data-id='{$m['idmes']}' data-text=\"".htmlspecialchars($m['contenu'],ENT_QUOTES)."\""
            : "";

        echo "<div class='mb-2 ".($mine?'text-end':'')."'>
                <div class='$class message' $menuAttr>";

        if($m['photo']){
            echo "<img src='uploads/chat/{$m['photo']}' class='chat-img' onclick=\"openImg(this.src)\">";
        }

        if(trim($m['contenu'])!==""){
            echo "<div>".nl2br(htmlspecialchars($m['contenu']))."</div>";
        }

        echo "<div class='time'>";
        if($mine){
            echo $m['statut']=="lu"
                ? "<span class='text-success'>Lu</span>"
                : "<span class='text-muted'>Non lu</span>";
        }
        echo " · ".date('H:i',strtotime($m['dateheure']));
        echo "</div></div></div>";
    }
    exit;
}

/* ================= SEND ================= */
if(isset($_POST['action']) && $_POST['action']=="send"){
    $other = intval($_POST['id']);
    $contenu = trim($_POST['contenu'] ?? "");
    $photo = null;

    if(!empty($_FILES['photo']['name'])){
        if(!is_dir("uploads/chat")) mkdir("uploads/chat",0777,true);
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $photo = uniqid("img_").".".$ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/chat/".$photo);
    }

    if($contenu || $photo){
        $pdo->prepare("
            INSERT INTO messages(idsend,idrecev,contenu,photo,dateheure,statut)
            VALUES (?,?,?,?,NOW(),'non_lu')
        ")->execute([$me,$other,$contenu,$photo]);
    }
    exit;
}

/* ================= EDIT ================= */
if(isset($_POST['action']) && $_POST['action']=="edit"){
    $pdo->prepare("
        UPDATE messages 
        SET contenu=? 
        WHERE idmes=? AND idsend=? AND statut='non_lu'
    ")->execute([$_POST['contenu'],$_POST['id'],$me]);
    exit;
}

/* ================= DELETE ================= */
if(isset($_POST['action']) && $_POST['action']=="delete"){
    $pdo->prepare("
        DELETE FROM messages 
        WHERE idmes=? AND idsend=? AND statut='non_lu'
    ")->execute([$_POST['id'],$me]);
    exit;
}

/* ================= PAGE ================= */
$other = intval($_GET['id']);
$u = $pdo->prepare("SELECT nom,photo FROM user WHERE iduser=?");
$u->execute([$other]);
$user = $u->fetch();
if(!$user) exit;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Chat</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root{--rose:#ff4d88}
body{margin:0;background:#fdf2f8}
@media(prefers-color-scheme:dark){
 body{background:#0f172a;color:#fff}
 .msg-you{background:#1e293b;color:#fff}
}
.header{
 position:fixed;top:0;left:0;right:0;
 display:flex;gap:10px;align-items:center;
 padding:10px;border-bottom:1px solid #ccc;
 background:inherit;z-index:1000
}
.header img{width:38px;height:38px;border-radius:50%}
.chat-box{padding:70px 15px 120px;height:100vh;overflow-y:auto}
.msg{display:inline-block;padding:8px 12px;border-radius:16px;max-width:75%}
.msg-me{background:var(--rose);color:#fff;border-bottom-right-radius:4px}
.msg-you{background:#fff;color:#000;border-bottom-left-radius:4px}
.chat-img{max-width:230px;border-radius:12px;margin-bottom:4px;cursor:pointer}
.time{font-size:11px;opacity:.6;text-align:right}
.input-fixed{
 position:fixed;bottom:0;left:0;right:0;
 padding:8px;background:inherit;border-top:1px solid #ccc
}
.preview{max-height:90px;border-radius:10px}
</style>
</head>

<body>

<div class="header">
<a href="javascript:history.back()"><i class="bi bi-arrow-left fs-4"></i></a>
<img src="uploads/<?= $user['photo'] ?: 'default.png' ?>">
<strong><?= htmlspecialchars($user['nom']) ?></strong>
</div>

<div id="chat" class="chat-box"></div>

<div class="input-fixed">
<form id="formMsg" enctype="multipart/form-data" class="d-flex gap-2 align-items-end">
<input type="file" id="photo" name="photo" hidden accept="image/*">
<label for="photo" class="btn btn-outline-danger"><i class="bi bi-image"></i></label>

<div class="flex-grow-1">
<img id="preview" class="preview d-none mb-1">
<textarea id="msg" name="contenu" class="form-control" rows="1" placeholder="Message..."></textarea>
</div>

<button class="btn btn-danger">Envoyer</button>
<input type="hidden" name="action" value="send">
<input type="hidden" name="id" value="<?= $other ?>">
</form>
</div>

<!-- IMAGE VIEWER -->
<div id="imgViewer" style="position:fixed;inset:0;background:rgba(0,0,0,.95);display:none;align-items:center;justify-content:center;z-index:3000">
 <img id="imgZoom" style="max-width:100%;max-height:100%;cursor:zoom-in">
</div>

<!-- MODAL ACTION -->
<div class="modal fade" id="actionModal">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-body text-center">
<button class="btn btn-warning mb-2" onclick="editMsg()">Modifier</button><br>
<button class="btn btn-danger" onclick="deleteMsg()">Supprimer</button>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
const chat = document.getElementById("chat");
let atBottom = true;
let currentId = null;
let currentText = "";

/* SCROLL INTELLIGENT */
chat.addEventListener("scroll",()=>{
 atBottom = chat.scrollTop + chat.clientHeight >= chat.scrollHeight - 50;
});

function load(){
 fetch("message.php?action=load&id=<?= $other ?>")
 .then(r=>r.text())
 .then(d=>{
    const oldHeight = chat.scrollHeight;
    chat.innerHTML = d;
    if(atBottom){
        chat.scrollTop = chat.scrollHeight;
    }else{
        chat.scrollTop += chat.scrollHeight - oldHeight;
    }
    attachMenu();
 });
}
load(); setInterval(load,2000);

/* SEND */
formMsg.onsubmit=e=>{
 e.preventDefault();
 let f=new FormData(formMsg);
 fetch("message.php",{method:"POST",body:f}).then(()=>{
  formMsg.reset();
  preview.classList.add("d-none");
  load();
 });
};

/* PREVIEW */
photo.onchange=()=>{
 if(photo.files[0]){
  preview.src=URL.createObjectURL(photo.files[0]);
  preview.classList.remove("d-none");
 }
};

/* MENU LONG PRESS */
function attachMenu(){
 document.querySelectorAll(".message[data-id]").forEach(el=>{
  let timer;
  el.addEventListener("touchstart",()=>{
    timer=setTimeout(()=>{
      currentId=el.dataset.id;
      currentText=el.dataset.text;
      new bootstrap.Modal(actionModal).show();
    },600);
  });
  el.addEventListener("touchend",()=>clearTimeout(timer));
 });
}

/* EDIT / DELETE */
function editMsg(){
 let txt=prompt("Modifier le message",currentText);
 if(txt!==null){
  fetch("message.php",{method:"POST",headers:{'Content-Type':'application/x-www-form-urlencoded'},
   body:`action=edit&id=${currentId}&contenu=${encodeURIComponent(txt)}`
  }).then(()=>load());
 }
 bootstrap.Modal.getInstance(actionModal).hide();
}
function deleteMsg(){
 fetch("message.php",{method:"POST",headers:{'Content-Type':'application/x-www-form-urlencoded'},
  body:`action=delete&id=${currentId}`
 }).then(()=>load());
 bootstrap.Modal.getInstance(actionModal).hide();
}

/* IMAGE ZOOM */
let scale=1,startDist=0;
function openImg(src){
 scale=1;
 imgZoom.style.transform="scale(1)";
 imgZoom.src=src;
 imgViewer.style.display="flex";
}
imgViewer.onclick=()=>imgViewer.style.display="none";
imgZoom.onwheel=e=>{
 e.preventDefault();
 scale+=e.deltaY*-0.0015;
 scale=Math.min(Math.max(1,scale),4);
 imgZoom.style.transform=`scale(${scale})`;
};
imgZoom.addEventListener("touchstart",e=>{
 if(e.touches.length==2){
  startDist=Math.hypot(
   e.touches[0].pageX-e.touches[1].pageX,
   e.touches[0].pageY-e.touches[1].pageY
  );
 }
});
imgZoom.addEventListener("touchmove",e=>{
 if(e.touches.length==2){
  e.preventDefault();
  let d=Math.hypot(
   e.touches[0].pageX-e.touches[1].pageX,
   e.touches[0].pageY-e.touches[1].pageY
  );
  scale+=(d-startDist)*0.003;
  scale=Math.min(Math.max(1,scale),4);
  imgZoom.style.transform=`scale(${scale})`;
  startDist=d;
 }
});
</script>

</body>
</html>
