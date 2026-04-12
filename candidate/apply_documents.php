<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* Vérifier l’ID de la candidature */
$application_id = isset($_GET['application_id']) ? (int)$_GET['application_id'] : 0;

if ($application_id <= 0) {
    header('Location: offers.php');
    exit;
}

/* Vérifier que la candidature appartient au candidat */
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

/* ================= FONCTION IA ================= */
function generateAIScore() {

    $skills_score = rand(50, 100);
    $experience_score = rand(40, 100);
    $education_score = rand(30, 100);

    $score = ($skills_score * 0.5) + ($experience_score * 0.3) + ($education_score * 0.2);

    return [
        'score' => round($score, 2),
        'skills_score' => $skills_score,
        'experience_score' => $experience_score,
        'education_score' => $education_score
    ];
}

/* ================= TRAITEMENT FORMULAIRE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadDir = "../uploads/applications/" . $application_id . "/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedTypes = ['application/pdf'];
    $maxSize = 2 * 1024 * 1024;

    /* SUPPRIMER anciens documents */
    $pdo->prepare("DELETE FROM documents WHERE job_application_id = :id")
        ->execute([':id' => $application_id]);

    /* ================= CV ================= */
    if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== 0) {
        $error = "Le CV est obligatoire.";
    } elseif (!in_array($_FILES['cv']['type'], $allowedTypes) ||
              $_FILES['cv']['size'] > $maxSize) {
        $error = "Le CV doit être un PDF de moins de 2 Mo.";
    } else {

        $cvPath = $uploadDir . 'cv.pdf';
        move_uploaded_file($_FILES['cv']['tmp_name'], $cvPath);

        $sqlCV = "INSERT INTO documents
                  (job_application_id, document_type, file_path, created)
                  VALUES
                  (:application_id, 'cv', :file_path, NOW())";

        $stmtCV = $pdo->prepare($sqlCV);
        $stmtCV->execute([
            ':application_id' => $application_id,
            ':file_path' => $cvPath
        ]);
    }

    /* Vérifier erreur upload global */
    if (empty($_POST) && empty($_FILES)) {
        $error = "Le fichier est trop volumineux. Taille maximale autorisée : 2 Mo.";
    }

    /* ================= LETTRE ================= */
    if (!$error && isset($_FILES['letter']) && $_FILES['letter']['error'] === 0) {

        if (in_array($_FILES['letter']['type'], $allowedTypes) &&
            $_FILES['letter']['size'] <= $maxSize) {

            $letterPath = $uploadDir . 'letter.pdf';
            move_uploaded_file($_FILES['letter']['tmp_name'], $letterPath);

            $sqlLetter = "INSERT INTO documents
                          (job_application_id, document_type, file_path, created)
                          VALUES
                          (:application_id, 'letter', :file_path, NOW())";

            $stmtLetter = $pdo->prepare($sqlLetter);
            $stmtLetter->execute([
                ':application_id' => $application_id,
                ':file_path' => $letterPath
            ]);
        }
    }

    /* ================= FINALISATION + IA ================= */
    if (!$error) {

        $ai = generateAIScore();

        try {
            $sqlAI = "INSERT INTO evaluations 
                      (job_application_id, score, skills_score, experience_score, education_score)
                      VALUES (:id, :score, :skills, :exp, :edu)";

            $stmtAI = $pdo->prepare($sqlAI);
            $stmtAI->execute([
                ':id' => $application_id,
                ':score' => $ai['score'],
                ':skills' => $ai['skills_score'],
                ':exp' => $ai['experience_score'],
                ':edu' => $ai['education_score']
            ]);

        } catch (PDOException $e) {
            // éviter crash si problème DB
        }

        /* Mise à jour statut */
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
    <link rel="icon" href="../assets/images/mon_logo.ico">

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
        <a href="offers.php" class="brand-logo logo-container">
            <img src="/Recrutement_App/assets/images/LOGO-PNG-1.png" alt="Logo">
        </a>

        <!-- Partie droite -->
        <ul class="right">

            <li>
                <a href="#" class="user-info">
                <i class="material-icons">account_circle</i>
                <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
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
<div class="container" style="margin-top:40px; max-width:700px;">

    <h4>Soumettre ma candidature</h4>

    <p>
        Veuillez joindre votre <strong>CV</strong> et, si possible,
        une <strong>lettre de motivation</strong> avant de confirmer.
    </p>

    <!-- Message d’erreur -->

    <?php if (!empty($error)): ?>
    <div id="alert-box"
         class="card-panel red lighten-4 red-text text-darken-4"
         style="display:flex; justify-content:space-between; align-items:center; border-radius:10px;">

        <!-- Partie gauche -->
        <div style="display:flex; align-items:center; gap:10px;">
            <i class="material-icons">error_outline</i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>

        <!-- Bouton fermer -->
        <a href="#!" onclick="document.getElementById('alert-box').style.display='none';">
            <i class="material-icons red-text text-darken-2">close</i>
        </a>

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
<br><br>
    <div class="card-panel amber lighten-4" style="margin-top:25px; border-left:5px solid #ff8f00;">
    
    <span style="display:flex; align-items:center; gap:10px; color:#6d4c41;">
        
        <i class="material-icons">warning</i>
        
        <span>
            Veuillez respecter l’ordre des documents : 
            <strong>CV</strong> en premier et 
            <strong>lettre de motivation</strong> en second. 
            Toute inversion pourrait entraîner un traitement incorrect de votre candidature.
        </span>

    </span>

</div>

</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
