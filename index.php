<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recrutement App</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Google Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <link rel="icon" href="assets/images/mon_logo.ico" type="image/x-icon">

    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Vidéo en arrière-plan */
video {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    z-index: -1;
}

/* Contenu centré sans fond sombre */
.overlay {
    position: relative;
    width: 100%;
    height: 100vh;

    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}



        h3 {
            color: white;
            font-weight: 300;
            letter-spacing: 2px;
        }

        .btn-large {
            border-radius: 30px;
        }

        .footer-fixed {
    position: fixed;
    bottom: 20px;
    left: 0;
    width: 100%;

    display: flex;
    justify-content: center;
    align-items: center;

    text-align: center;

    color: rgba(255, 255, 255, 0.8) !important;
    font-size: 14px;
    letter-spacing: 1px;

    z-index: 999;

    text-shadow: 0 2px 10px rgba(0,0,0,0.7);
}
    </style>
</head>
<body>

<!-- Vidéo Background -->
<video autoplay muted loop playsinline>
    <source src="assets/images/ind1.mp4" type="video/mp4">
    Votre navigateur ne supporte pas la vidéo HTML5.
</video>

<div class="overlay">
    <div class="center-align">
        <h3>APPLICATION WEB DE GESTION DES CANDIDATURES</h3>

        <br><br>

            <a href="login.php" class="btn-large waves-effect waves-light" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
            Démarrer
            <i class="material-icons right" style="color:#fff;">arrow_forward</i>
        </a>
    </div>
</div>
<footer class="footer-fixed">
    Application de gestion de recrutement PFG ASSURE SERVICES SARL
    &copy; <span id="year"></span>
</footer>


<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script>
    document.getElementById("year").textContent = new Date().getFullYear();
</script>
</body>
</html>
