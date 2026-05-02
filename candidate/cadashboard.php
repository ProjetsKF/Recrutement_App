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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
<?php include '../headerCa.php'; ?>

<!-- CONTENU -->
<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">

    <h4>Tableau de bord – Candidat</h4>

    <div class="row">

        <!-- Carte : Voir les offres -->
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left" style="color:#0f3d91;">work</i>
                        Offres d’emploi
                    </span>
                    <p>Consulte les offres disponibles et postule.</p>
                </div>
                <div class="card-action">
                <a href="offers.php" style="color:#3b82f6;font-weight:500;transition:0.3s;" onmouseover="this.style.color='#14b8a6'" onmouseout="this.style.color='#3b82f6'">Voir les offres</a>
            </div>
            </div>
        </div>

        <!-- Carte : Mes candidatures -->
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left" style="color:#0f3d91;">assignment</i>
                        Mes candidatures
                    </span>
                    <p>Suivi de tes candidatures envoyées.</p>
                </div>
                <div class="card-action">
                <a href="applications.php" style="color:#3b82f6;font-weight:500;transition:0.3s;" onmouseover="this.style.color='#14b8a6'" onmouseout="this.style.color='#3b82f6'">Voir mes candidatures</a>
            </div>
            </div>
        </div>

    </div>

</div>

<br><br><br><br><br><br>
<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>


<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
