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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
</head>
<body>

<?php include '../headerRec.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">
    <h4>Tableau de bord Administrateur</h4>
     <div class="row">
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                <span class="card-title">
                    <i class="material-icons left" style="color:#3b82f6;">work</i>
                    Offres
                </span>
                <a href="offres.php" style="color:#3b82f6;">Créer et gérer les offres d’emploi.</a>
            </div>
            </div>
        </div>

       <div class="col s12 m6">
    <div class="card">
        <div class="card-content">
            <span class="card-title">
                <i class="material-icons left" style="color:#3b82f6;">assignment</i>
                Supervision candidatures
            </span>
            <a href="statistiques.php" style="color:#3b82f6;">Statistiques et activités des recruteurs.</a>
        </div>
    </div>
</div>

<div class="col s12 m6">
    <div class="card">
        <div class="card-content">
            <span class="card-title">
                <i class="material-icons left" style="color:#3b82f6;">group</i>
                Gestion des utilisateurs
            </span>
            <a href="register.php" style="color:#3b82f6;">Créer un compte.</a>
        </div>
    </div>
</div>

<div class="col s12 m6">
    <div class="card">
        <div class="card-content">
            <span class="card-title">
                <i class="material-icons left" style="color:#3b82f6;">smart_toy</i>
                Agent intelligent
            </span>
            <a href="#" style="color:#3b82f6;">Paramétrer un agent intelligent pour évaluer les CV.</a>
        </div>
    </div>
</div>
    </div>
   <p class="center" style="font-size:26px;display:flex;align-items:center;justify-content:center;gap:8px;">
    <i class="material-icons" style="color:#3b82f6;">work</i>
    Offres en cours !
</p>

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
        <button class="btn-small" style="background:#cbd5f5;color:#1e293b;" disabled>
            Déjà postulé
        </button>
    <?php else : ?>

        <!-- ACTIVER (BLEU CLAIR) -->
        <a href="apply.php?id=<?= (int)$offer['id'] ?>"
           class="btn-small"
           style="background:#3b82f6;color:#fff;border-radius:6px;"
           onclick="return confirm('Voulez-vous vraiment activer cette offre ?');"
           onmouseover="this.style.background='#60a5fa'"
           onmouseout="this.style.background='#3b82f6'">
            Activer
        </a>

        <!-- DESACTIVER (BLEU FONCÉ) -->
        <a href="apply.php?id=<?= (int)$offer['id'] ?>"
           class="btn-small"
           style="background:#0f3d91;color:#fff;border-radius:6px;margin-left:5px;"
           onclick="return confirm('Voulez-vous vraiment désactiver cette offre ?');"
           onmouseover="this.style.background='#020617'"
           onmouseout="this.style.background='#0f3d91'">
            Désactiver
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

<br><br><br><br>
    <?php include '../footer.php'; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
