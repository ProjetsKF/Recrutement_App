<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

$limit = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* Compter le nombre total d'offres actives */
$countSql = "SELECT COUNT(*) 
             FROM job_offers 
             WHERE status = 'active' 
               AND expiration_date >= CURDATE()";

$totalStmt = $pdo->query($countSql);
$totalOffers = $totalStmt->fetchColumn();
$totalPages = ceil($totalOffers / $limit);

/* Récupérer les offres paginées */
$sql = "SELECT 
            jo.id,
            jo.company_name,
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
        ORDER BY jo.published_date DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$compteur = $offset;
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Offres d’emploi</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">
</head>
<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <a href="../candidate/cadashboard.php" class="brand-logo">Candidat</a>
        <ul class="right">
            <li><?= htmlspecialchars($_SESSION['full_name']) ?></li>
            <li><a href="../logout.php"><i class="material-icons">logout</i></a></li>
        </ul>
    </div>
</nav>

<div class="container" style="margin-top:40px;">
    <h4>Offres disponibles</h4>

    <?php if (count($offers) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Entreprise</th>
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
        <td><strong><?= htmlspecialchars($offer['company_name']) ?></strong></td>
        <td><?= htmlspecialchars($offer['title']) ?></td>
        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
        <td><?= htmlspecialchars($offer['location']) ?></td>
        <td><?= htmlspecialchars($offer['published_date']) ?></td>
        <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
        <td style="white-space:nowrap;">

                <!-- Bouton Lire -->
                <a href="new_offer_view.php?id=<?= (int)$offer['id'] ?>"
                   class="btn-small blue lighten-1"
                   style="margin-right:5px;">
                    <i class="material-icons left" style="font-size:16px;">visibility</i>
                    Lire
                </a>

                <!-- Bouton Postuler / Déjà postulé -->
                <?php if ((int)$offer['already_applied'] > 0) : ?>
                    <button class="btn-small grey lighten-1" disabled>
                        Déjà postulé
                    </button>
                <?php else : ?>
                    <a href="apply.php?id=<?= (int)$offer['id'] ?>"
                       class="btn-small teal"
                       onclick="return confirm('Voulez-vous vraiment postuler à cette offre ?');">
                        Postuler
                    </a>
                <?php endif; ?>

            </td>


    </tr>
<?php endforeach; ?>
</tbody>

        </table>

        <?php if ($totalPages > 1): ?>
<div class="center" style="margin-top:30px;">
    <ul class="pagination">

        <!-- Bouton précédent -->
        <?php if ($page > 1): ?>
            <li class="waves-effect">
                <a href="?page=<?= $page - 1 ?>">
                    <i class="material-icons">chevron_left</i>
                </a>
            </li>
        <?php endif; ?>

        <!-- Numéros de page -->
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="<?= $i == $page ? 'active teal' : 'waves-effect' ?>">
                <a href="?page=<?= $i ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>

        <!-- Bouton suivant -->
        <?php if ($page < $totalPages): ?>
            <li class="waves-effect">
                <a href="?page=<?= $page + 1 ?>">
                    <i class="material-icons">chevron_right</i>
                </a>
            </li>
        <?php endif; ?>

    </ul>
</div>
<?php endif; ?>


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
