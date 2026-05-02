<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header('Location: ../login.php');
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
    <title>Offres d’emploi</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
</head>
<body>

<?php include '../headerRec.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">

      <!-- Bouton retour -->
    <div class="center-align" style="margin-bottom:15px;">
        <a href="dashboard.php"
           style="display:inline-flex;align-items:center;gap:6px;color:#0f3d91;font-weight:500;text-decoration:none;"
           onmouseover="this.style.color='#14b8a6'"
           onmouseout="this.style.color='#0f3d91'">
            <i class="material-icons">arrow_back</i>
            Retour au tableau de bord
        </a>
    </div>

    <h4>Offres disponibles</h4>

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
       
    </tr>

<?php endforeach; ?>
</tbody>

</table>

<div class="center-align" style="margin-top:10px">
            <a href="nouvelle_Offre.php" class="btn waves-effect waves-light" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
                Créer une nouvelle offre <i class="material-icons right" style="color:#fff;">add</i>
            </a>
        </div>

    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                <i class="material-icons left">info</i>
                Aucune offre disponible pour le moment.
            </span>
        </div>

    <?php endif; ?>
</div>

<br><br><br><br>
    <?php include '../footer.php'; ?>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
