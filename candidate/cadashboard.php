<?php
session_start();

/* Sécurité : accès réservé aux candidats */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Candidat</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Google Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
    

    <!-- Ton CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
 <style> 
/* NAVBAR PROPRE */
nav {
    box-shadow: none !important;
    border: none !important;
}

/* WRAPPER NAV (IMPORTANT) */
.nav-wrapper {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* LOGO */
.logo-container {
    display: flex;
    align-items: center;
    height: 100%;
}

/* IMAGE LOGO */
.logo-container img {
    height: 70px;
    width: auto;
}

/* FORCER POSITION LOGO (Materialize override) */
nav .brand-logo {
    position: relative !important;
    left: 0 !important;
    transform: none !important;
}

/* USER (droite) */
.user-info {
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}

/* MENU DROITE */
nav ul.right {
    display: flex;
    align-items: center;
    margin: 0;
}

/* ================= MOBILE ================= */
@media (max-width: 600px) {

    /* Navbar compacte */
    nav {
        height: 56px;
    }

    .nav-wrapper {
        padding: 0 10px;
    }

    /* Logo plus petit */
    .logo-container img {
        height: 30px;
    }

    /* Texte utilisateur */
    .user-info {
        font-size: 13px;
        gap: 4px;
    }

    /* Empêcher débordement nom */
    .user-info span {
        max-width: 100px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Correction ul */
    nav ul.right {
        position: relative;
        top: 0;
    }
}

</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="teal">
    <div class="nav-wrapper container">

        <!-- Logo -->
        <a href="#" class="brand-logo logo-container">
            <img src="/Recrutement_App/assets/images/LOGO-PNG-1.png" alt="Logo">
        </a>

        <!-- Partie droite -->
        <ul class="right">

            <li>
                <a href="#" class="user-info">
                    <i class="material-icons">account_circle</i>
                    <?= htmlspecialchars($_SESSION['full_name']) ?>
                </a>
            </li>

            <li>
                <a href="../logout.php">
                    <i class="material-icons">logout</i>
                </a>
            </li>

        </ul>

    </div>
</nav>

<!-- CONTENU -->
<div class="container" style="margin-top:40px;">

    <h4>Tableau de bord – Candidat</h4>

    <div class="row">

        <!-- Carte : Voir les offres -->
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left">work</i>
                        Offres d’emploi
                    </span>
                    <p>Consulte les offres disponibles et postule.</p>
                </div>
                <div class="card-action">
                    <a href="offers.php">Voir les offres</a>
                </div>
            </div>
        </div>

        <!-- Carte : Mes candidatures -->
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left">assignment</i>
                        Mes candidatures
                    </span>
                    <p>Suivi de tes candidatures envoyées.</p>
                </div>
                <div class="card-action">
                    <a href="applications.php">Voir mes candidatures</a>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
