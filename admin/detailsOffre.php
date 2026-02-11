<?php
session_start();
require_once '../config/database.php';

/* Accès réservé RECRUTEUR */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header('Location: login.php');
    exit;
}

/* Récupérer toutes les offres du recruteur connecté */
$titre=$_GET['tit'];
$sql = "SELECT 
            first_name,last_name,phone,contract_type,title,location
            from candidates inner join job_applications on candidates.id=job_applications.candidate_id inner join 
            job_offers on job_applications.job_offer_id=job_offers.id WHERE title=:titre";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':titre' => $_GET['tit']
]);

$offers = $stmt->fetchAll();
$compteur=0;
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <span class="brand-logo">Admin</span>
        <ul class="right">
            <li><?= htmlspecialchars($_SESSION['full_name']) ?></li>
            <li><a href="../logout.php"><i class="material-icons">logout</i></a></li>
        </ul>
    </div>
</nav>

<div class="container" style="margin-top:40px;">
    <h4>Détails d'offres du poste : <?php if (isset($_GET['tit'])){echo $_GET['tit'];}  ?></h4>

    
    <div class="section">

    <?php if (count($offers) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Candidat</th>
                    <th>Type contrat</th>
                    <th>location</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($offers as $offer) : $compteur++; ?>
                    
                    <tr>
                        <td><?= $compteur ?></td>
                        <td><?= htmlspecialchars($offer['first_name'].' '.$offer['last_name']) ?></td>
                        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
                        <td><?= htmlspecialchars($offer['location']) ?></td>
                        
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                <i class="material-icons left">info</i>
                Aucune offre publiée pour le moment.
            </span>
        </div>

    <?php endif; ?>

</div>


    
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
