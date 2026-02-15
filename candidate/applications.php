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
        ORDER BY ja.applied_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':candidate_id' => $candidate_id
]);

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
</head>
<body>

<!-- NAVBAR -->
<nav class="teal">
    <div class="nav-wrapper container">
        <a href="../candidate/cadashboard.php" class="brand-logo">Candidat</a>
        <ul class="right">
            <li><?= htmlspecialchars($_SESSION['full_name']) ?></li>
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
                       class="btn-small blue">
                        <i class="material-icons">edit</i>
                    </a>

                    <!-- Envoyer -->
                    <a href="submit_application.php?id=<?= (int)$app['id'] ?>"
                       class="btn-small green"
                       onclick="return confirm('Envoyer cette candidature ?');">
                        <i class="material-icons">send</i>
                    </a>

                    <!-- Supprimer -->
                    <a href="delete_application.php?id=<?= (int)$app['id'] ?>"
                       class="btn-small red"
                       onclick="return confirm('Supprimer ce draft ?');">
                        <i class="material-icons">delete</i>
                    </a>

                <?php else : ?>

                    <span class="grey-text">Déjà envoyée</span>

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
                Vous n’avez encore postulé à aucune offre.
            </span>
        </div>

    <?php endif; ?>

</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
