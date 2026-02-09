<?php
require 'db.php';
session_start();

$error = null;
$step = 1;

/* =========================
   VALEURS PAR DÉFAUT
========================= */
$nom = $telephone = $sexe = $datenais = $commune = "";

/* =========================
   ÉTAPE 1 : INFOS DE BASE
========================= */
if(isset($_POST['register'])){

    $nom = trim($_POST['nom']);
    $telephone = trim($_POST['telephone']);
    $sexe = $_POST['sexe'];
    $datenais = $_POST['datenais'];
    $commune = $_POST['commune'];
    $password = $_POST['password'];

    if(!preg_match('/^\+243[0-9]{9}$/',$telephone)){
        $error = "❌ Numéro invalide (+243XXXXXXXXX)";
    }

    if(!$error){
        $check = $pdo->prepare("SELECT COUNT(*) FROM user WHERE telephone=?");
        $check->execute([$telephone]);
        if($check->fetchColumn() > 0){
            $error = "❌ Ce numéro existe déjà";
        }
    }

    if(!$error){
        $age = (new DateTime())->diff(new DateTime($datenais))->y;
        if($age < 18){
            $error = "❌ Vous devez avoir au moins 18 ans";
        }
    }

    if(!$error){
        $_SESSION['tmp_user'] = [
            'nom'=>$nom,
            'telephone'=>$telephone,
            'sexe'=>$sexe,
            'datenais'=>$datenais,
            'commune'=>$commune,
            'pwd'=>password_hash($password,PASSWORD_DEFAULT)
        ];

        if(!empty($_FILES['photo']['name'])){
            $photo = time().$_FILES['photo']['name'];
            move_uploaded_file($_FILES['photo']['tmp_name'],"uploads/".$photo);
            $_SESSION['tmp_user']['photo'] = $photo;
        }else{
            $_SESSION['tmp_user']['photo'] = null;
        }

        $step = 2;
    }
}

/* =========================
   ÉTAPE 2 : PRÉFÉRENCES
========================= */
if(isset($_POST['finish']) && isset($_SESSION['tmp_user'])){

    $u = $_SESSION['tmp_user'];

    $pdo->prepare("
        INSERT INTO user
        (nom,telephone,sexe,datenais,commune,photo,pwd,statut)
        VALUES (?,?,?,?,?,?,?,?)
    ")->execute([
        $u['nom'],
        $u['telephone'],
        $u['sexe'],
        $u['datenais'],
        $u['commune'],
        $u['photo'],
        $u['pwd'],
        'client'
    ]);

    $iduser = $pdo->lastInsertId();

    if(!empty($_POST['prefs'])){
        foreach($_POST['prefs'] as $idtyp){
            $pdo->prepare("
                INSERT INTO pre_use(idtyp,iduse)
                VALUES(?,?)
            ")->execute([$idtyp,$iduser]);
        }
    }

    unset($_SESSION['tmp_user']);
    header("Location: home.php");
    exit;
}

/* =========================
   CHARGER PRÉFÉRENCES
========================= */
$prefs = $pdo->query("
    SELECT p.idpref,p.libpref,tp.idtypepref,tp.libtypepref
    FROM preference p
    JOIN type_pref tp ON tp.idpref=p.idpref
    ORDER BY p.libpref
")->fetchAll(PDO::FETCH_GROUP);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Inscription</title>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background:linear-gradient(135deg,#f2a1c7,#d16ba5);
    font-family:-apple-system,BlinkMacSystemFont;
}
.card{
    background:rgba(255,255,255,.25);
    backdrop-filter:blur(12px);
    border-radius:25px;
}
.avatar{
    width:120px;
    height:120px;
    border-radius:50%;
    object-fit:cover;
}
    .legal-label{
    color: #e0e0e0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    font-size: 13px;
    line-height: 1.6;
}

.legal-label a{
    color: #ffffff;
    text-decoration: underline;
    font-weight: 500;
}

.legal-label a:hover{
    color: #ffe1ef;
}

</style>
</head>

<body class="d-flex justify-content-center align-items-center min-vh-100">

<div class="container">
<div class="row justify-content-center">
<div class="col-md-6">

<div class="card p-4">

<h4 class="text-center mb-3">
<?= $step==1 ? "Créer un compte" : "Choisir vos préférences" ?>
</h4>

<?php if($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<?php if($step==1): ?>
<!-- ================= FORM 1 ================= -->
<form method="post" enctype="multipart/form-data">

<input class="form-control mb-2" name="nom" placeholder="Nom complet" required>
<input class="form-control mb-2" value="+243" name="telephone" placeholder="+243XXXXXXXXX" required>

<select class="form-control mb-2" name="sexe" required>
<option value="">Sexe</option>
<option value="M">Homme</option>
<option value="F">Femme</option>
</select>
    
<label>Date de naissance</label>
<input type="date" class="form-control mb-2" name="datenais" required>

<select class="form-control mb-2" name="commune" required>
<option value="">-- Commune --</option>
<option>Bandalungwa</option><option>Barumbu</option><option>Bumbu</option>
<option>Gombe</option><option>Kalamu</option><option>Kasa-Vubu</option>
<option>Kimbanseke</option><option>Kintambo</option><option>Kisenso</option>
<option>Lemba</option><option>Limete</option><option>Lingwala</option>
<option>Makala</option><option>Maluku</option><option>Masina</option>
<option>Matete</option><option>Mont-Ngafula</option><option>Ndjili</option>
<option>Ngaba</option><option>Ngaliema</option><option>Nsele</option>
<option>Selembao</option>
</select>

<input type="file" accept="image/*" class="form-control mb-2" name="photo" required>

<input type="password" class="form-control mb-3" name="password" placeholder="Mot de passe" required>
   <label class="legal-label">
En cliquant sur <strong>S’inscrire</strong>, vous acceptez nos
<a href="conditions.php">Conditions générales</a>,
notre <a href="confidentialite.php">Politique de confidentialité</a>
et notre <a href="cookies.php">Politique d’utilisation des cookies</a>.
Vous recevrez peut-être des notifications par SMS de notre part et vous
pouvez à tout moment vous désabonner.
</label>

<hr>
<br>
<button name="register" class="btn btn-light w-100">S'inscrire</button>
    <a href="login.php" class="text-white"> Déjà un compte ? Se connecter </a>
</form>

<?php else: ?>
<!-- ================= FORM 2 ================= -->

<div class="text-center mb-3">
<img src="uploads/<?= $_SESSION['tmp_user']['photo'] ?: 'default.png' ?>" class="avatar">
</div>

<form method="post">

<?php foreach($prefs as $pref): ?>
<div class="mb-3">
<strong><?= $pref[0]['libpref'] ?></strong>
<?php foreach($pref as $t): ?>
<div class="form-check">
<input class="form-check-input"
       type="checkbox"
       name="prefs[]"
       value="<?= $t['idtypepref'] ?>">
<label class="form-check-label">
<?= $t['libtypepref'] ?>
</label>
</div>
<?php endforeach ?>
</div>
<?php endforeach ?>

<button name="finish" class="btn btn-light w-100">
Terminer & entrer
</button>

</form>
<?php endif; ?>

</div>
</div>
</div>
</div>

</body>
</html>
