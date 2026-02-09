<?php
session_start();
require 'db.php';

/* AFFICHER ERREURS (DEV) */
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


if(!isset($_SESSION['iduser'])){
    header("Location: login.php");
    exit;
}

$id = $_SESSION['iduser'];

/* ===== AJAX PREFERENCE ===== */
if(isset($_POST['ajax_pref'])){
    $idpref = $_POST['idpref'];
    $idtyp  = $_POST['idtyp'];

    // supprimer ancienne réponse à cette question
    $pdo->prepare("
        DELETE pu FROM pre_use pu
        JOIN type_pref tp ON tp.idtypepref = pu.idtyp
        WHERE pu.iduse=? AND tp.idpref=?
    ")->execute([$id,$idpref]);

    // enregistrer nouvelle réponse
    $pdo->prepare("
        INSERT INTO pre_use(idtyp,iduse)
        VALUES (?,?)
    ")->execute([$idtyp,$id]);

    exit;
}

/* ===== USER ===== */
$stmt = $pdo->prepare("SELECT * FROM user WHERE iduser=?");
$stmt->execute([$id]);
$user = $stmt->fetch();

/* ===== UPDATE PROFIL ===== */
if(isset($_POST['update_profil'])){
    $nom = trim($_POST['nom']);
    $tel = trim($_POST['telephone']);
    $commune = $_POST['commune'];
    $sexe = $_POST['sexe'];
    $datenais = $_POST['datenais'];

    // Vérifier l'âge
    $age = date_diff(date_create($datenais), date_create(date('Y-m-d')))->y;
    if($age < 18){
        header("Location: profil.php?error_age=1");
        exit;
    }

    if($nom && $tel && $datenais){
        $pdo->prepare("
            UPDATE user 
            SET nom=?, telephone=?, commune=?, sexe=?, datenais=?
            WHERE iduser=?
        ")->execute([$nom,$tel,$commune,$sexe,$datenais,$id]);

        $_SESSION['nom'] = $nom;
        header("Location: profil.php?success=1");
        exit;
    }
}

/* ===== UPDATE PHOTO ===== */
if(isset($_POST['update_photo']) && !empty($_FILES['photo']['name'])){
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    $name = uniqid().".".$ext;

    if(!is_dir("uploads")) mkdir("uploads");
    move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/".$name);

    $pdo->prepare("UPDATE user SET photo=? WHERE iduser=?")
        ->execute([$name,$id]);

    $_SESSION['photo'] = $name;
    header("Location: profil.php?photo=1");
    exit;
}

/* ===== UPDATE PASSWORD ===== */
if(isset($_POST['update_pass'])){
    $old = $_POST['old'];
    $new = $_POST['new'];
    $confirm = $_POST['confirm'];

    if($new !== $confirm){
        header("Location: profil.php?error_confirm=1");
        exit;
    }

    // vérifier ancien mot de passe
    if(password_verify($old, $user['password']) || $old === $user['password']){
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE user SET password=? WHERE iduser=?")->execute([$hash,$id]);
        header("Location: profil.php?password=1");
        exit;
    }else{
        header("Location: profil.php?error=1");
        exit;
    }
}

/* ===== QUESTIONS ===== */
$prefs = $pdo->query("SELECT * FROM preference ORDER BY libpref ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mon Profil</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="home_menu.css">

<style>
:root{
    --bg: linear-gradient(135deg,#f2a1c7,#d16ba5);
    --glass: rgba(255,255,255,0.25);
    --text: #fff;
}
@media (prefers-color-scheme: dark){
    :root{
        --bg:#0f172a;
        --glass:rgba(30,41,59,.7);
        --text:#e5e7eb;
    }
}
    .photo-wrapper .edit-photo{
    position:absolute; bottom:0; right:0;
    background:rgba(0,0,0,.5); color:#fff; border-radius:50%;
    width:36px; height:36px; display:flex;
    align-items:center; justify-content:center;
    cursor:pointer;
}


/* FORCER TEXTE BLANC */
body, h1,h2,h3,h4,h5,h6,p,span,label,strong,td,th { color: #ffffff !important; }

/* BOUTONS ROSE */
.btn-pink { background:#ec4899;border-color:#ec4899;color:#fff; }
.btn-pink:hover { background:#db2777;border-color:#db2777;color:#fff; }
.btn-outline-pink { border:1px solid #ec4899;color:#fff; }
.btn-outline-pink:hover { background:#ec4899;color:#fff; }

body{ background:var(--bg); font-family:-apple-system,BlinkMacSystemFont; color:var(--text); }
.card{ background:var(--glass); backdrop-filter:blur(16px); border:none; border-radius:22px; }
input, select{ background:rgba(255,255,255,.85)!important; }
.avatar{
    width:120px; height:120px; border-radius:50%; object-fit:cover;
    border:4px solid rgba(255,255,255,.6); position:relative;
}

/* ICONE CHANGER PHOTO */
.photo-wrapper{position:relative; display:inline-block;}
.photo-wrapper .edit-photo{
    position:absolute; bottom:0; right:0;
    background:rgba(0,0,0,.5); color:#fff; border-radius:50%;
    width:36px; height:36px; display:flex;
    align-items:center; justify-content:center;
    cursor:pointer;
}
</style>
</head>

<body>
<div class="container py-4">
<h4 class="mb-4 text-center">💖 Mon Profil</h4>

<?php if(isset($_GET['success'])): ?><div class="alert alert-success">Profil mis à jour 💕</div><?php endif; ?>
<?php if(isset($_GET['photo'])): ?><div class="alert alert-success">Photo mise à jour 📸</div><?php endif; ?>
<?php if(isset($_GET['password'])): ?><div class="alert alert-success">Mot de passe modifié 🔐</div><?php endif; ?>
<?php if(isset($_GET['error'])): ?><div class="alert alert-danger">Ancien mot de passe incorrect</div><?php endif; ?>
<?php if(isset($_GET['error_confirm'])): ?><div class="alert alert-danger">Confirmation du mot de passe incorrecte</div><?php endif; ?>
<?php if(isset($_GET['error_age'])): ?><div class="alert alert-danger">Vous devez avoir au moins 18 ans</div><?php endif; ?>

<div class="row g-4">
<!-- PHOTO -->
<div class="photo-wrapper mb-3" style="position:relative; display:inline-block;">
    <img src="<?= $user['photo'] ? 'uploads/'.$user['photo'] : 'https://via.placeholder.com/120' ?>" class="avatar">
    <form method="POST" enctype="multipart/form-data" id="photoForm">
        <input type="file" name="photo" accept="image/*" id="photoInput" style="display:none" required onchange="document.getElementById('photoForm').submit()">
        <label for="photoInput" class="edit-photo"><i class="bi bi-pencil-fill"></i></label>
        <input type="hidden" name="update_photo" value="1">
    </form>
</div>

<!-- INFOS -->
<div class="col-md-8">
<div class="card p-4 mb-4">
<form method="POST">
<div class="row g-3">
<div class="col-md-6">
<input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" class="form-control">
</div>
<div class="col-md-6">
<input type="text" name="telephone" value="<?= htmlspecialchars($user['telephone']) ?>" class="form-control">
</div>
<div class="col-md-6">
<input type="date" name="datenais" value="<?= $user['datenais'] ?>" class="form-control" required>
</div>
<div class="col-md-6">
<select name="commune" class="form-select">
<option><?= htmlspecialchars($user['commune']) ?></option>
<option>Bandalungwa</option><option>Barumbu</option><option>Bumbu</option>
<option>Gombe</option><option>Kalamu</option><option>Kasa-Vubu</option>
<option>Kimbanseke</option><option>Kintambo</option><option>Kisenso</option>
<option>Lemba</option><option>Limete</option><option>Lingwala</option>
<option>Makala</option><option>Maluku</option><option>Masina</option>
<option>Matete</option><option>Mont-Ngafula</option><option>Ndjili</option>
<option>Ngaba</option><option>Ngaliema</option><option>Nsele</option>
<option>Selembao</option>
</select>
</div>
<div class="col-md-6">
<select name="sexe" class="form-select">
<option value="M" <?= $user['sexe']=='M'?'selected':'' ?>>Homme</option>
<option value="F" <?= $user['sexe']=='F'?'selected':'' ?>>Femme</option>
</select>
</div>
</div>
<button name="update_profil" class="btn btn-outline-light mt-3 w-100">Mettre à jour</button>
</form>
</div>

<!-- PREFERENCES -->
<div class="card p-4 mb-4">
<h6 class="mb-3">💗 Mes préférences</h6>
<?php while($p = $prefs->fetch()):
    $types = $pdo->prepare("SELECT * FROM type_pref WHERE idpref=?");
    $types->execute([$p['idpref']]);
    $rep = $pdo->prepare("
        SELECT idtyp FROM pre_use pu
        JOIN type_pref tp ON tp.idtypepref=pu.idtyp
        WHERE pu.iduse=? AND tp.idpref=?
    ");
    $rep->execute([$id,$p['idpref']]);
    $selected = $rep->fetchColumn();
?>
<div class="mb-3">
<strong><?= htmlspecialchars($p['libpref']) ?> ?</strong><br>
<?php while($t = $types->fetch()): ?>
<button type="button"
class="btn btn-sm mt-2 me-1 <?= $selected==$t['idtypepref']?'btn-pink':'btn-outline-pink' ?>"
onclick="savePref(<?= $p['idpref'] ?>,<?= $t['idtypepref'] ?>)">
<?= htmlspecialchars($t['libtypepref']) ?>
</button>
<?php endwhile; ?>
</div>
<?php endwhile; ?>
</div>

<!-- PASSWORD -->
<div class="card p-4">
<form method="POST">
<h6 class="mb-3">🔐 Sécurité</h6>
<input type="password" name="old" class="form-control mb-2" placeholder="Ancien mot de passe" required>
<input type="password" name="new" class="form-control mb-2" placeholder="Nouveau mot de passe" required>
<input type="password" name="confirm" class="form-control mb-3" placeholder="Confirmer mot de passe" required>
<button name="update_pass" class="btn btn-outline-warning w-100">Changer mot de passe</button>
</form>
</div>

<!-- Déconnexion -->
<div class="card p-4 mt-4">
<a href="logout.php" class="nav-link text-danger" onclick="return confirm('Voulez-vous vraiment vous déconnecter ?')">
<i class="bi bi-box-arrow-right"></i> Déconnexion
</a>
</div>
</div>
</div>
</div>

<script>
function savePref(idpref,idtyp){
    fetch("profil.php",{
        method:"POST",
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:"ajax_pref=1&idpref="+idpref+"&idtyp="+idtyp
    }).then(()=>location.reload());
}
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
