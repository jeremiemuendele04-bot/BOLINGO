<?php
session_start();
require 'db.php';

if (isset($_POST['login'])) {
    $telephone = $_POST['telephone'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE telephone = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$telephone]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['pwd'])) {
        $_SESSION['iduser'] = $user['iduser'];
        $_SESSION['statut'] = $user['statut'];

        if ($user['statut'] == "admin") {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: home.php");
        }
        exit;
    } else {
        $error = "Numéro ou mot de passe incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<title>Connexion</title>

<!-- PWA -->
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#d16ba5">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    font-family:-apple-system,BlinkMacSystemFont;
    background:linear-gradient(135deg,#f2a1c7,#d16ba5);
    overflow:hidden;
}
.card{
    background:rgba(255,255,255,0.25);
    backdrop-filter:blur(12px);
    border-radius:25px;
}
.heart{
    position:absolute;
    color:rgba(255,255,255,0.6);
    animation:float 6s infinite;
}
@keyframes float{
    0%{transform:translateY(100vh);opacity:0;}
    50%{opacity:1;}
    100%{transform:translateY(-10vh);opacity:0;}
}
.btn-main{
    background-color: rgba(255,255,255,0.3);
    color: #fff;
    border: 2px solid #fff;
    border-radius: 12px;
    transition: 0.3s;
}
.btn-main:hover{
    background-color: rgba(255,255,255,0.5);
    color: #000;
}

/* ================= INSTALL BANNER PREMIUM ================= */
.install-banner{
    position: fixed;
    bottom: 16px;
    left: 50%;
    transform: translateX(-50%) translateY(120%);
    width: calc(100% - 32px);
    max-width: 520px;
    background: rgba(0,0,0,0.75);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    padding: 14px 16px;
    color: #fff;
    z-index: 9999;
    box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    transition: all .6s cubic-bezier(.16,1,.3,1);
}
.install-banner.show{
    transform: translateX(-50%) translateY(0);
}

.banner-content{
    display: flex;
    align-items: center;
    gap: 12px;
}

.banner-icon{
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #fff;
    overflow: hidden;
    flex-shrink: 0;
}
.banner-icon img{
    width: 100%;
    height: 100%;
}

.banner-text{
    flex: 1;
    font-size: 14px;
    line-height: 1.3;
}

.banner-title{
    font-weight: 600;
}

.banner-actions{
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-install{
    background: #fff;
    color: #000;
    border-radius: 10px;
    padding: 6px 12px;
    font-weight: 600;
    border: none;
}

.btn-close{
    background: none;
    border: none;
    color: #fff;
    font-size: 22px;
}
</style>
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100">

<div class="heart" style="left:10%">❤</div>
<div class="heart" style="left:50%;animation-delay:2s">❤</div>
<div class="heart" style="left:80%;animation-delay:4s">❤</div>

<div class="container">
<div class="row justify-content-center">
<div class="col-12 col-md-6 col-lg-4">
<div class="card p-4">
<h4 class="text-center mb-3">Connexion</h4>

<?php if (!empty($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="POST">
<input type="tel" class="form-control mb-2" name="telephone" placeholder="Téléphone +243..." required>
<input type="password" class="form-control mb-3" name="password" placeholder="Mot de passe" required>
<button name="login" class="btn btn-main w-100">Se connecter</button>
</form>

<p class="text-center mt-3">
<a href="register.php" class="text-white">Créer un compte</a>
</p>
</div>
</div>
</div>
</div>

<!-- ================= INSTALL BANNER ================= -->
<div id="installBanner" class="install-banner">
    <div class="banner-content">
        <div class="banner-icon">
            <img src="icons/icon-192.png" alt="Bolingo">
        </div>
        <div class="banner-text">
            <div class="banner-title">Bolingo</div>
            <div id="bannerMessage">Installer l’application</div>
        </div>
        <div class="banner-actions">
            <button id="installBtn" class="btn-install">Installer</button>
            <button id="closeBanner" class="btn-close">&times;</button>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {

    const banner = document.getElementById("installBanner");
    const message = document.getElementById("bannerMessage");
    const installBtn = document.getElementById("installBtn");
    const closeBtn = document.getElementById("closeBanner");

    const isAndroid = /Android/i.test(navigator.userAgent);
    const isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent);
    const isInstalled = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    const closed = localStorage.getItem("bolingoBannerClosed");

    if (isInstalled || closed) return;

    let deferredPrompt = null;

    window.addEventListener('beforeinstallprompt', e => {
        e.preventDefault();
        deferredPrompt = e;
    });

    if (isAndroid) {
        message.textContent = "Télécharge l’application Bolingo";
        installBtn.onclick = async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const choice = await deferredPrompt.userChoice;
                if (choice.outcome === 'accepted') banner.remove();
            } else {
                window.location.href = "apk/bolingo.apk";
            }
        };
    } 
    else if (isIOS) {
        message.textContent = "Ajoute Bolingo à ton écran d’accueil";
        installBtn.onclick = () => {
            alert(
                "Sur iPhone :\n\n" +
                "1️⃣ Bouton Partager ⬆️\n" +
                "2️⃣ Ajouter à l’écran d’accueil\n" +
                "3️⃣ Confirmer"
            );
        };
    } else {
        return;
    }

    setTimeout(() => banner.classList.add("show"), 1200);

    closeBtn.onclick = () => {
        banner.classList.remove("show");
        localStorage.setItem("bolingoBannerClosed", "1");
    };

    window.addEventListener("appinstalled", () => {
        banner.remove();
    });
});
</script>


    

</body>
</html>
