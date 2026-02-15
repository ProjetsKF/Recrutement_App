<?php
session_start();
require_once '../config/database.php';

/* Accès réservé RECRUTEUR */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: login.php');
    exit;
}

/* Pagination */
$limit = 3;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* Compter le total des candidatures */
$countSql = "SELECT COUNT(*) 
             FROM job_applications ja
             INNER JOIN job_offers jo 
                 ON ja.job_offer_id = jo.id
             WHERE jo.user_id = :user_id
             AND ja.status != 'draft'";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([':user_id' => $_SESSION['user_id']]);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

/* Récupérer les candidatures paginées */
$sql = "SELECT 
            ja.id,
            ja.status,
            ja.applied_at,
            CONCAT(c.first_name, ' ', c.last_name) AS full_name,
            jo.title,
            jo.company_name
        FROM job_applications AS ja
        INNER JOIN candidates AS c 
            ON ja.candidate_id = c.id
        INNER JOIN job_offers AS jo 
            ON ja.job_offer_id = jo.id
        WHERE jo.user_id = :user_id
        AND ja.status != 'draft'
        ORDER BY ja.applied_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Candidatures reçues</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image/x-icon">

</head>
<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <a href="redashboard.php" class="brand-logo">Retour</a>
    </div>
</nav>

<div class="container" style="margin-top:40px;">

    <h4>Candidatures reçues</h4>

    <?php if (!empty($applications)) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>Candidat</th>
                    <th>Offre</th>
                    <th>Entreprise</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Actions</th>

                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app) : ?>
                   <tr>
                        <td><?= htmlspecialchars($app['full_name']) ?></td>
                        <td><?= htmlspecialchars($app['title']) ?></td>
                        <td><?= htmlspecialchars($app['company_name']) ?></td>
                        <td><?= htmlspecialchars($app['status']) ?></td>
                        <td><?= htmlspecialchars($app['applied_at']) ?></td>
                        <td>
                            <a href="application_view.php?id=<?= (int)$app['id'] ?>" 
                               class="btn-small teal">
                                Voir
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>
            </tbody>


        </table>

         <div class="center-align" style="margin-top:30px;">
                <ul class="pagination">

                    <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
                        <li class="<?= $i == $page ? 'active teal' : 'waves-effect' ?>">
                            <a href="?page=<?= $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages) : ?>
                        <li class="waves-effect">
                            <a href="?page=<?= $page + 1 ?>">Suivant →</a>
                        </li>
                    <?php endif; ?>

                </ul>
            </div>

    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                Aucune candidature reçue.
            </span>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
