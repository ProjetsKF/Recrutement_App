<?php
session_start();
require_once '../config/database.php';

/* Accès réservé ADMIN */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header('Location: login.php');
    exit;
}
/*
 + Affichage de toutes les offres 
*/
$sql = "SELECT 
            jo.id,
            jo.title,
            jo.contract_type,
            jo.location,
            jo.published_date,
            jo.expiration_date,
            (
                SELECT COUNT(*) 
                FROM job_applications ja
                INNER JOIN candidates c ON c.id = ja.candidate_id
                WHERE ja.job_offer_id = jo.id                  
            ) AS already_applied,
            (
                SELECT COUNT(*) 
                FROM job_applications ja
                INNER JOIN candidates c ON c.id = ja.candidate_id
                WHERE jo.expiration_date <= CURDATE()                 
            ) AS Expire
        FROM job_offers jo
        WHERE jo.status = 'active' 
        ORDER BY jo.published_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':user_id' => $_SESSION['user_id']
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
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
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
    <h4>Statistiques d'offres</h4>
     <div class="row">
        

     <?php if (count($offers) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Titre</th>
                    <th>Contrat</th>
                    <th>Lieu</th>
                    <th>Publié le</th>
                    <th>Expiration</th>
                    <th>Candidatures</th>
                    <th>Voir détails</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($offers as $offer) : $compteur++; ?>

    <tr>
        <td><?= htmlspecialchars($compteur) ?></td>
        <td><?= htmlspecialchars($offer['title']) ?></td>
        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
        <td><?= htmlspecialchars($offer['location']) ?></td>
        <td><?= htmlspecialchars($offer['published_date']) ?></td>
        <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
        <td><?= htmlspecialchars($offer['already_applied']) ?></td>
        <td>
            <?php if ((int)$offer['already_applied'] > 0 && ((int)$offer['Expire'] == 0)) : ?>
                <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>" class="btn-small grey lighten-1" >
                    En cours
                </a>
            <?php elseif ((int)$offer['Expire'] > 0 && (int)$offer['already_applied'] > 0) : ?>
                <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>"  class="btn-small yellow" >
                    Expiré
                </a>
            <?php else : ?>
                 <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>"
                   class="btn-small green"
                   onclick="return confirm('Voulez-vous vraiment activer cette offre ?');">
                    En cours
                </a>

            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; ?>
</tbody>

        </table>

    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                <i class="material-icons left">info</i>
                Aucune offre disponible pour le moment.
            </span>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
