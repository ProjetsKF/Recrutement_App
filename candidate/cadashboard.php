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
</head>
<body>

<!-- NAVBAR -->
<nav class="teal">
    <div class="nav-wrapper container">
        <a href="#" class="brand-logo">APPLICATION DE GESTION DE RECRUTEMENT</a>
        <ul class="right">
            <li>
                <a href="#">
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
