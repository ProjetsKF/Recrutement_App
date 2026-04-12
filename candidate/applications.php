<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* Récupérer l'id du candidat */
$sqlCandidate = "SELECT id FROM candidates WHERE user_id = :user_id LIMIT 1";
$stmtCandidate = $pdo->prepare($sqlCandidate);
$stmtCandidate->execute([
    ':user_id' => $_SESSION['user_id']
]);

$candidate = $stmtCandidate->fetch();

if (!$candidate) {
    header('Location: ../cadashboard.php');
    exit;
}

$candidate_id = (int) $candidate['id'];

/* Pagination */
$limit = 25;

$page = isset($_GET['page']) && is_numeric($_GET['page'])
    ? (int) $_GET['page']
    : 1;

$offset = ($page - 1) * $limit;

/* Compter le total */
$countSql = "SELECT COUNT(*) 
             FROM job_applications 
             WHERE candidate_id = :candidate_id";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([
    ':candidate_id' => $candidate_id
]);

$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

/* Récupérer les candidatures du candidat */
$sql = "SELECT 
            jo.title,
            jo.location,
            jo.contract_type,
            ja.status,
            ja.applied_at
        FROM job_applications ja
        INNER JOIN job_offers jo ON jo.id = ja.job_offer_id
        WHERE ja.candidate_id = :candidate_id
        ORDER BY ja.applied_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':candidate_id', $candidate_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$applications = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes candidatures</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Google Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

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
<nav class="teal">
    <div class="nav-wrapper container">

        <!-- Logo -->
        <a href="cadashboard.php" class="brand-logo logo-container">
            <img src="/Recrutement_App/assets/images/LOGO-PNG-1.png" alt="Logo">
        </a>

        <!-- Partie droite -->
        <ul class="right">

            <li>
                <a href="#" class="user-info">
                    <i class="material-icons">account_circle</i>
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

    <h4>Mes candidatures</h4>

    <?php if (count($applications) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>Poste</th>
                    <th>Lieu</th>
                    <th>Contrat</th>
                    <th>Statut</th>
                    <th>Date de candidature</th>
                    <th>Actions</th>

                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app) : ?>
                    <tr>
                        <td><?= htmlspecialchars($app['title']) ?></td>
                        <td><?= htmlspecialchars($app['location']) ?></td>
                        <td><?= htmlspecialchars($app['contract_type']) ?></td>
                        <td>
                            <span class="chip
                                <?php
                                    switch ($app['status']) {
                                        case 'accepted':
                                            echo 'green lighten-3';
                                            break;
                                        case 'rejected':
                                            echo 'red lighten-3';
                                            break;
                                        default:
                                            echo 'orange lighten-3';
                                    }
                                ?>">
                                <?= htmlspecialchars($app['status']) ?>
                            </span>
                        </td>
<td><?= htmlspecialchars($app['applied_at'] ) ?></td>
               <td>

<?php if ($app['status'] === 'draft') : ?>

    <!-- Modifier -->
    <a href="edit_application.php?id=<?= (int)$app['id'] ?>"
       class="blue-text" title="Modifier">
        <i class="material-icons">edit</i>
    </a>

    <!-- Envoyer -->
    <a href="submit_application.php?id=<?= (int)$app['id'] ?>"
       class="green-text"
       onclick="return confirm('Envoyer cette candidature ?');"
       title="Envoyer">
        <i class="material-icons">send</i>
    </a>

    <!-- Supprimer -->
    <a href="delete_application.php?id=<?= (int)$app['id'] ?>"
       class="red-text"
       onclick="return confirm('Supprimer ce draft ?');"
       title="Supprimer">
        <i class="material-icons">delete</i>
    </a>

<?php else : ?>

    <span class="grey-text">
        <i class="material-icons tiny">check_circle</i>
        Déjà envoyée
    </span>

<?php endif; ?>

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
                Vous n’avez encore postulé à aucune offre.
            </span>
        </div>

    <?php endif; ?>

</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
