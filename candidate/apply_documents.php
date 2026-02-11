<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* Vérifier l’ID de la candidature */
$application_id = (int)($_GET['application_id'] );
if (!$application_id) {
    header('Location: offers.php');
    exit;
}

/* Vérifier que la candidature appartient bien au candidat connecté */
$sqlCheck = "SELECT ja.id
             FROM job_applications ja
             JOIN candidates c ON c.id = ja.candidate_id
             WHERE ja.id = :application_id
               AND c.user_id = :user_id
               AND ja.status = 'draft'
             LIMIT 1";

$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([
    ':application_id' => $application_id,
    ':user_id' => $_SESSION['user_id']
]);

if (!$stmtCheck->fetch()) {
    header('Location: applications.php');
    exit;
}

$error = '';

/* Traitement du formulaire */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadDir = "../uploads/applications/$application_id/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedTypes = ['application/pdf'];
    $maxSize = 2 * 1024 * 1024; // 2MB

    /* === CV (obligatoire) === */
    if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== 0) {
        $error = "Le CV est obligatoire.";
    } elseif (!in_array($_FILES['cv']['type'], $allowedTypes) ||
              $_FILES['cv']['size'] > $maxSize) {
        $error = "Le CV doit être un PDF de moins de 2 Mo.";
    } else {
        $cvPath = $uploadDir . 'cv.pdf';
        move_uploaded_file($_FILES['cv']['tmp_name'], $cvPath);

        $sqlDoc = "INSERT INTO documents
                   (job_application_id, document_type, file_path, created)
                   VALUES
                   (:application_id, 'cv', :file_path, NOW())";

        $stmtDoc = $pdo->prepare($sqlDoc);
        $stmtDoc->execute([
            ':application_id' => $application_id,
            ':file_path' => $cvPath
        ]);
    }

    /* === Lettre (optionnelle) === */
    if (!$error && isset($_FILES['letter']) && $_FILES['letter']['error'] === 0) {

        if (in_array($_FILES['letter']['type'], $allowedTypes) &&
            $_FILES['letter']['size'] <= $maxSize) {

            $letterPath = $uploadDir . 'letter.pdf';
            move_uploaded_file($_FILES['letter']['tmp_name'], $letterPath);

            $stmtDoc->execute([
                ':application_id' => $application_id,
                ':file_path' => $letterPath
            ]);
        }
    }

    /* Finaliser la candidature */
    if (!$error) {
        $sqlUpdate = "UPDATE job_applications
                      SET status = 'submitted', applied_at = NOW()
                      WHERE id = :id";

        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            ':id' => $application_id
        ]);

        header('Location: applications.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Soumettre ma candidature</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <!-- CSS perso -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="teal">
    <div class="nav-wrapper container">
        <a href="../cadashboard.php" class="brand-logo">Candidat</a>
        <ul class="right">
            <li>
                <a href="../logout.php">
                    <i class="material-icons">logout</i>
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- CONTENU -->
<div class="container" style="margin-top:40px; max-width:700px;">

    <h4>Soumettre ma candidature</h4>

    <p>
        Veuillez joindre votre <strong>CV</strong> et, si possible,
        une <strong>lettre de motivation</strong> avant de confirmer.
    </p>

    <!-- Message d’erreur -->
    <?php if ($error): ?>
        <div class="card-panel red lighten-4">
            <span class="red-text text-darken-4">
                <i class="material-icons left">error</i>
                <?= htmlspecialchars($error) ?>
            </span>
        </div>
    <?php endif; ?>

    <!-- FORMULAIRE -->
    <form method="post" enctype="multipart/form-data">

        <!-- CV -->
        <div class="file-field input-field">
            <div class="btn teal">
                <span>CV (PDF)</span>
                <input type="file" name="cv" accept=".pdf" required>
            </div>
            <div class="file-path-wrapper">
                <input class="file-path validate"
                       type="text"
                       placeholder="Téléverser votre CV (PDF, max 2 Mo)">
            </div>
        </div>

        <!-- Lettre -->
        <div class="file-field input-field">
            <div class="btn teal lighten-1">
                <span>Lettre (PDF)</span>
                <input type="file" name="letter" accept=".pdf">
            </div>
            <div class="file-path-wrapper">
                <input class="file-path validate"
                       type="text"
                       placeholder="Lettre de motivation (optionnelle)">
            </div>
        </div>

        <div class="center-align" style="margin-top:30px;">
            <button type="submit" class="btn waves-effect waves-light teal">
                Soumettre la candidature
                <i class="material-icons right">send</i>
            </button>
            <a href="offers.php" class="btn grey lighten-1">
                Annuler
            </a>
        </div>

    </form>

</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
