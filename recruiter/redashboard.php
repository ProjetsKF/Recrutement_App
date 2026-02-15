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

/* Compter le total des offres */
$countSql = "SELECT COUNT(*) 
             FROM job_offers
             WHERE user_id = :user_id";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([':user_id' => $_SESSION['user_id']]);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

/* Récupérer les offres paginées */
$sql = "SELECT 
            id,
            company_name,
            title,
            contract_type,
            location,
            status,
            published_date,
            expiration_date
        FROM job_offers
        WHERE user_id = :user_id
        ORDER BY created DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Recruteur</title>

   <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">

</head>
<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <span class="brand-logo">Recruteur</span>
        <ul class="right">
            <li><?= htmlspecialchars($_SESSION['full_name']) ?></li>
            <li><a href="../logout.php"><i class="material-icons">logout</i></a></li>
        </ul>
    </div>
</nav>

<div class="container" style="margin-top:40px;">
    <h4>Tableau de bord Recruteur</h4>

    <div class="row">
        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Offres
                    </span>
                    <a href="offers_create.php">Créer et gérer les offres d’emploi.</a>
                </div>
            </div>
        </div>

        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    <span class="card-title">
                        <i class="material-icons left"></i> Candidatures
                    </span>
                    <a href="applicants.php">Consulter les candidatures reçues.</a>
                   
                </div>
            </div>
        </div>
    </div>
    <div class="section">

    <h5>Mes offres d’emploi</h5>

    <?php if (count($offers) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>Entreprise</th>
                    <th>Titre</th>
                    <th>Contrat</th>
                    <th>Lieu</th>
                    <th>Statut</th>
                    <th>Publication</th>
                    <th>Expiration</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($offers as $offer) : ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($offer['company_name']) ?></strong><br>
                            <small class="grey-text"><?= htmlspecialchars($offer['title']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($offer['title']) ?></td>
                        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
                        <td><?= htmlspecialchars($offer['location']) ?></td>
                        <td>
                            <span class="chip 
                                <?= $offer['status'] === 'active'
                                    ? 'green lighten-3'
                                    : 'grey lighten-2' ?>">
                                <?= htmlspecialchars($offer['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($offer['published_date']) ?></td>
                        <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
                        <td>

                        <!-- Modifier -->
                        <a href="../recruiter/offers_edit.php?id=<?= (int)$offer['id'] ?>"
                           class="blue-text">
                            <i class="material-icons">edit</i>
                        </a>

                        <!-- Supprimer -->
                        <a href="../recruiter/offers_delete.php?id=<?= (int)$offer['id'] ?>"
                           class="red-text"
                           onclick="return confirm('Supprimer cette offre ?');">
                            <i class="material-icons">delete</i>
                        </a>

                        <!-- Voir l'offre complète -->
                        <a href="../recruiter/offer_view.php?id=<?= (int)$offer['id'] ?>"
                           class="green-text">
                            <i class="material-icons">visibility</i>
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
