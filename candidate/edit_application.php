<?php
session_start();
require_once '../config/database.php';

/* Sécurité : candidat uniquement */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* Vérifier ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: cadashboard.php');
    exit;
}

$application_id = (int) $_GET['id'];

/* Récupérer la candidature (uniquement si draft et appartient au candidat connecté) */
$sql = "SELECT 
            ja.id,
            ja.status,
            ja.job_offer_id,
            jo.title,
            jo.company_name,
            jo.description
        FROM job_applications ja
        INNER JOIN candidates c ON c.id = ja.candidate_id
        INNER JOIN job_offers jo ON jo.id = ja.job_offer_id
        WHERE ja.id = :id
          AND ja.status = 'draft'
          AND c.user_id = :user_id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id' => $application_id,
    ':user_id' => $_SESSION['user_id']
]);

$application = $stmt->fetch(PDO::FETCH_ASSOC);

/* Si non trouvé */
if (!$application) {
    header('Location: cadashboard.php');
    exit;
}

$message = '';
$message_type = '';

/* Traitement du formulaire */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['submit_application'])) {

        $updateSql = "UPDATE job_applications
                      SET status = 'submitted',
                          applied_at = NOW()
                      WHERE id = :id";

        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->execute([
            ':id' => $application_id
        ]);

        header('Location: my_applications.php');
        exit;
    }

    if (isset($_POST['delete_draft'])) {

        $deleteSql = "DELETE FROM job_applications
                      WHERE id = :id";

        $deleteStmt = $pdo->prepare($deleteSql);
        $deleteStmt->execute([
            ':id' => $application_id
        ]);

        header('Location: cadashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier candidature</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>

<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <a href="cadashboard.php" class="brand-logo">Candidat</a>
        <ul class="right">
            <li><?= htmlspecialchars($_SESSION['full_name']) ?></li>
            <li><a href="../logout.php"><i class="material-icons">logout</i></a></li>
        </ul>
    </div>
</nav>

<div class="container" style="margin-top:40px;">

    <h4>Modifier ma candidature</h4>

    <div class="card">
        <div class="card-content">

            <span class="card-title">
                <?= htmlspecialchars($application['title']) ?>
            </span>

            <p class="grey-text">
                <?= htmlspecialchars($application['company_name']) ?>
            </p>

            <div class="section">
                <p>
                    <?= nl2br(htmlspecialchars($application['description'])) ?>
                </p>
            </div>

            <div class="section">
                <span class="chip orange lighten-3">
                    Draft
                </span>
            </div>

        </div>

        <div class="card-action">

            <form method="POST" style="display:inline;">
                <button type="submit"
                        name="submit_application"
                        class="btn green">
                    <i class="material-icons left">send</i>
                    Soumettre la candidature
                </button>
            </form>

            <form method="POST"
                  style="display:inline;"
                  onsubmit="return confirm('Supprimer ce draft ?');">
                <button type="submit"
                        name="delete_draft"
                        class="btn red">
                    <i class="material-icons left">delete</i>
                    Supprimer
                </button>
            </form>

            <a href="cadashboard.php" class="btn grey">
                <i class="material-icons left">arrow_back</i>
                Retour
            </a>

        </div>
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
