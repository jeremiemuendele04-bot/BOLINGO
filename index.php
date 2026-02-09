<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Bolingo Connect</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<style>
/* Police Apple */
body{
    font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto;
    height:100vh;
    margin:0;
    background:linear-gradient(135deg,#f2a1c7,#d16ba5);
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
}

/* Carte glassmorphism */
.loader-card{
    background:rgba(255,255,255,0.25);
    backdrop-filter: blur(12px);
    border-radius:30px;
    padding:50px;
    text-align:center;
    box-shadow:0 20px 40px rgba(0,0,0,0.15);
}

/* Logo */
.logo{
    font-size:36px;
    font-weight:600;
    color:#fff;
}

.logo span{
    color:#ffedf5;
}

/* Coeur animé */
.heart{
    width:80px;
    height:80px;
    background:#fff;
    position:relative;
    transform:rotate(-45deg);
    animation:pulse 1.3s infinite;
    margin:30px auto;
}

.heart:before,
.heart:after{
    content:"";
    width:80px;
    height:80px;
    background:#fff;
    border-radius:50%;
    position:absolute;
}

.heart:before{
    top:-40px;
    left:0;
}
.heart:after{
    left:40px;
    top:0;
}

@keyframes pulse{
    0%{transform:rotate(-45deg) scale(1);}
    50%{transform:rotate(-45deg) scale(1.15);}
    100%{transform:rotate(-45deg) scale(1);}
}

/* Texte */
.loading-text{
    color:#fff;
    font-size:18px;
    opacity:0.9;
}

/* Particules romantiques */
.particle{
    position:absolute;
    color:rgba(255,255,255,0.5);
    font-size:20px;
    animation: float 6s infinite ease-in;
}

@keyframes float{
    0%{transform:translateY(100vh); opacity:0;}
    50%{opacity:1;}
    100%{transform:translateY(-10vh); opacity:0;}
}
</style>
</head>

<body>

<!-- Particules -->
<div class="particle" style="left:10%;">❤</div>
<div class="particle" style="left:30%; animation-delay:1s;">❤</div>
<div class="particle" style="left:60%; animation-delay:2s;">❤</div>
<div class="particle" style="left:80%; animation-delay:3s;">❤</div>

<div class="loader-card">
    <div class="logo">Bolingo <span>Connect</span></div>
    <div class="heart"></div>
    <div class="loading-text">Trouvons l’amour pour vous…</div>
</div>

<script>
// Redirection après 5 secondes
setTimeout(() => {
    window.location.href = "login.php";
}, 5000);
</script>

</body>
</html>
