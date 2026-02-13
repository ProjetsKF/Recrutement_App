<?php
session_start();
require_once '../config/database.php';

/* Accès réservé ADMIN */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header('Location: login.php');
    exit;
}
/*
 Récupérer les offres actives
 + vérifier si le candidat connecté a déjà postulé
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
                  AND c.user_id = :user_id
            ) AS already_applied
        FROM job_offers jo
        WHERE jo.status = 'active'
          AND jo.expiration_date >= CURDATE()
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
    <h4>Tableau de bord Administrateur</h4>
     <div class="row">
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Offres
                    </span>
                    <a href="offres.php">Créer et gérer les offres d’emploi.</a>
                </div>
            </div>
        </div>

        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Supervision candidatures
                    </span>
                    <a href="statistiques.php">Statistiques et activités des recruteurs.</a>
                   
                </div>
            </div>
        </div>

        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Gestion des utilisateurs
                    </span>
                    <a href="register.php">Créer un compte.</a>
                   
                </div>
            </div>
        </div>

        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Agent intélligent
                    </span>
                    <a href="#">Paramétrer un agent intélligent pour évaluer les CV.</a>
                   
                </div>
            </div>
        </div>
    </div>
    <p class="center" style="font-size: 26px;">Offres en cours!</p>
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
                    <th>Action</th>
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
        <td>
            <?php if ((int)$offer['already_applied'] > 0) : ?>
                <button class="btn-small grey lighten-1" disabled>
                    Déjà postulé
                </button>
            <?php else : ?>
                 <a href="apply.php?id=<?= (int)$offer['id'] ?>"
                   class="btn-small green"
                   onclick="return confirm('Voulez-vous vraiment activer cette offre ?');">
                    Activer
                </a>


                <a href="apply.php?id=<?= (int)$offer['id'] ?>"
                   class="btn-small orange"
                   onclick="return confirm('Voulez-vous vraiment desactiver cette offre ?');">
                    Desactiver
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
