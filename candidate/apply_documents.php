<?php
session_start();
require_once '../config/database.php';
require_once '../services/AIEvaluationService.php';

function candidateGenerateSecureToken($length)
{
    if (!function_exists('openssl_random_pseudo_bytes')) {
        throw new RuntimeException('secure_random_unavailable');
    }

    $strong = false;
    $bytes = openssl_random_pseudo_bytes($length, $strong);

    if ($bytes === false || !$strong) {
        throw new RuntimeException('secure_random_failed');
    }

    return bin2hex($bytes);
}

function candidateUploadErrorMessage($errorCode, $label, $required)
{
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return $required ? 'Le ' . $label . ' est obligatoire.' : '';
    }

    if ($errorCode === UPLOAD_ERR_INI_SIZE
        || $errorCode === UPLOAD_ERR_FORM_SIZE
    ) {
        return 'Le fichier ' . $label . ' dépasse la taille maximale autorisée.';
    }

    if ($errorCode === UPLOAD_ERR_PARTIAL) {
        return 'Le téléversement du fichier ' . $label . ' est incomplet.';
    }

    return 'Le téléversement du fichier ' . $label . ' a échoué.';
}

function candidateValidatePdfUpload($file, $label, $required, $maxSize)
{
    if (!is_array($file) || !isset($file['error'])) {
        if ($required) {
            throw new InvalidArgumentException('Le ' . $label . ' est obligatoire.');
        }

        return null;
    }

    $errorCode = (int) $file['error'];

    if ($errorCode === UPLOAD_ERR_NO_FILE && !$required) {
        return null;
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(
            candidateUploadErrorMessage($errorCode, $label, $required)
        );
    }

    if (!isset($file['tmp_name'])
        || !is_string($file['tmp_name'])
        || !is_uploaded_file($file['tmp_name'])
    ) {
        throw new InvalidArgumentException(
            'Le téléversement du fichier ' . $label . ' est invalide.'
        );
    }

    $size = filesize($file['tmp_name']);

    if ($size === false || $size <= 0 || $size > $maxSize) {
        throw new InvalidArgumentException(
            'Le fichier ' . $label . ' doit être un PDF non vide de moins de 2 Mo.'
        );
    }

    $originalName = isset($file['name']) ? (string) $file['name'] : '';
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($extension !== 'pdf') {
        throw new InvalidArgumentException(
            'Le fichier ' . $label . ' doit avoir l\'extension PDF.'
        );
    }

    if (!extension_loaded('fileinfo') || !function_exists('finfo_open')) {
        error_log('[apply_documents] FILEINFO_UNAVAILABLE');
        throw new RuntimeException('fileinfo_unavailable');
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($fileInfo === false) {
        error_log('[apply_documents] FILEINFO_UNAVAILABLE');
        throw new RuntimeException('fileinfo_unavailable');
    }

    $mimeType = finfo_file($fileInfo, $file['tmp_name']);
    finfo_close($fileInfo);

    if ($mimeType !== 'application/pdf') {
        throw new InvalidArgumentException(
            'Le fichier ' . $label . ' n\'est pas un PDF valide.'
        );
    }

    $handle = fopen($file['tmp_name'], 'rb');
    $signature = $handle !== false ? fread($handle, 5) : false;

    if ($handle !== false) {
        fclose($handle);
    }

    if ($signature !== '%PDF-') {
        throw new InvalidArgumentException(
            'Le fichier ' . $label . ' n\'est pas un PDF valide.'
        );
    }

    return array(
        'tmp_name' => $file['tmp_name']
    );
}

function candidateCleanupFiles($paths)
{
    foreach ($paths as $path) {
        if (is_string($path) && is_file($path) && !@unlink($path)) {
            error_log('[apply_documents] FILE_CLEANUP_FAILED');
        }
    }
}

function candidateRestoreSubmissionFiles($installedPaths, $backupPaths, $stagedPaths)
{
    candidateCleanupFiles($installedPaths);

    foreach ($backupPaths as $finalPath => $backupPath) {
        if (is_file($backupPath) && !@rename($backupPath, $finalPath)) {
            error_log('[apply_documents] FILE_RESTORE_FAILED');
        }
    }

    candidateCleanupFiles($stagedPaths);
}

if (!isset($_SESSION['user_id'])
    || !isset($_SESSION['role_id'])
    || (int) $_SESSION['role_id'] !== 3
) {
    header('Location: ../login.php');
    exit;
}

$applicationIdRaw = isset($_GET['application_id'])
    ? $_GET['application_id']
    : '';
$applicationId = filter_var(
    $applicationIdRaw,
    FILTER_VALIDATE_INT,
    array(
        'options' => array(
            'min_range' => 1
        )
    )
);

if ($applicationId === false) {
    header('Location: offers.php');
    exit;
}

$applicationId = (int) $applicationId;
$userId = (int) $_SESSION['user_id'];

$sqlCheck = "SELECT ja.id
             FROM job_applications AS ja
             INNER JOIN candidates AS c ON c.id = ja.candidate_id
             WHERE ja.id = :application_id
               AND c.user_id = :user_id
               AND ja.status = 'draft'
             LIMIT 1";

try {
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->bindValue(':application_id', $applicationId, PDO::PARAM_INT);
    $stmtCheck->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmtCheck->execute();
    $applicationExists = (bool) $stmtCheck->fetchColumn();
} catch (PDOException $e) {
    error_log('[apply_documents] DATABASE_ERROR');
    http_response_code(500);
    exit('Une erreur interne est survenue.');
}

if (!$applicationExists) {
    header('Location: applications.php');
    exit;
}

if (!isset($_SESSION['apply_documents_csrf'])
    || !is_string($_SESSION['apply_documents_csrf'])
    || $_SESSION['apply_documents_csrf'] === ''
) {
    try {
        $_SESSION['apply_documents_csrf'] = candidateGenerateSecureToken(32);
    } catch (Exception $e) {
        error_log('[apply_documents] CSRF_TOKEN_GENERATION_FAILED');
        http_response_code(500);
        exit('Une erreur interne est survenue.');
    }
}

$error = '';
$requestMethod = isset($_SERVER['REQUEST_METHOD'])
    ? $_SERVER['REQUEST_METHOD']
    : 'GET';

if ($requestMethod === 'POST') {
    $isEmptyOversizedRequest = empty($_POST)
        && empty($_FILES)
        && isset($_SERVER['CONTENT_LENGTH'])
        && (int) $_SERVER['CONTENT_LENGTH'] > 0;

    if ($isEmptyOversizedRequest) {
        $error = 'Les fichiers envoyés dépassent la taille maximale autorisée.';
    } elseif (!isset($_POST['csrf_token'])
        || !is_string($_POST['csrf_token'])
        || !hash_equals($_SESSION['apply_documents_csrf'], $_POST['csrf_token'])
    ) {
        $error = 'La requête est invalide ou a expiré. Veuillez réessayer.';
    } else {
        $maxSize = 2 * 1024 * 1024;
        $stagedPaths = array();
        $installedPaths = array();
        $backupPaths = array();
        $pdoTransactionStarted = false;

        try {
            $cvUpload = candidateValidatePdfUpload(
                isset($_FILES['cv']) ? $_FILES['cv'] : null,
                'CV',
                true,
                $maxSize
            );
            $letterUpload = candidateValidatePdfUpload(
                isset($_FILES['letter']) ? $_FILES['letter'] : null,
                'lettre de motivation',
                false,
                $maxSize
            );

            $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
                . DIRECTORY_SEPARATOR . 'applications'
                . DIRECTORY_SEPARATOR . $applicationId
                . DIRECTORY_SEPARATOR;
            $storedDir = '../uploads/applications/' . $applicationId . '/';

            if (!is_dir($uploadDir)
                && !mkdir($uploadDir, 0755, true)
                && !is_dir($uploadDir)
            ) {
                throw new RuntimeException('upload_directory_creation_failed');
            }

            if (!is_writable($uploadDir)) {
                throw new RuntimeException('upload_directory_not_writable');
            }

            $fileToken = candidateGenerateSecureToken(16);
            $uploadsToStage = array(
                'cv' => $cvUpload
            );

            if ($letterUpload !== null) {
                $uploadsToStage['letter'] = $letterUpload;
            }

            $stagedByType = array();

            foreach ($uploadsToStage as $documentType => $upload) {
                $stagedPath = $uploadDir . '.' . $documentType
                    . '.new_' . $fileToken . '.pdf';

                if (!move_uploaded_file($upload['tmp_name'], $stagedPath)) {
                    throw new RuntimeException('uploaded_file_move_failed');
                }

                $stagedPaths[] = $stagedPath;
                $stagedByType[$documentType] = $stagedPath;
            }

            $aiEvaluation = null;

            try {
                $aiEvaluation = evaluateApplicationWithAI(
                    $pdo,
                    $applicationId,
                    $stagedByType['cv']
                );
            } catch (Exception $e) {
                error_log('[apply_documents] AI_EVALUATION_UNAVAILABLE');
            }

            $documentsToWrite = array();

            foreach ($stagedByType as $documentType => $stagedPath) {
                $finalPath = $uploadDir . $documentType . '.pdf';

                if (is_file($finalPath)) {
                    $backupPath = $uploadDir . '.' . $documentType
                        . '.backup_' . $fileToken . '.pdf';

                    if (!rename($finalPath, $backupPath)) {
                        throw new RuntimeException('existing_file_backup_failed');
                    }

                    $backupPaths[$finalPath] = $backupPath;
                }

                if (!rename($stagedPath, $finalPath)) {
                    throw new RuntimeException('final_file_install_failed');
                }

                $installedPaths[] = $finalPath;
                $documentsToWrite[$documentType] = array(
                    'file_path' => $storedDir . $documentType . '.pdf'
                );
            }

            $pdo->beginTransaction();
            $pdoTransactionStarted = true;

            $lockSql = "SELECT ja.id
                        FROM job_applications AS ja
                        INNER JOIN candidates AS c ON c.id = ja.candidate_id
                        WHERE ja.id = :application_id
                          AND c.user_id = :user_id
                          AND ja.status = 'draft'
                        LIMIT 1
                        FOR UPDATE";
            $lockStmt = $pdo->prepare($lockSql);
            $lockStmt->bindValue(':application_id', $applicationId, PDO::PARAM_INT);
            $lockStmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $lockStmt->execute();

            if (!$lockStmt->fetchColumn()) {
                throw new RuntimeException('application_not_available');
            }

            $documentSelect = $pdo->prepare(
                "SELECT id
                 FROM documents
                 WHERE job_application_id = :application_id
                   AND document_type = :document_type
                 ORDER BY id ASC
                 FOR UPDATE"
            );
            $documentUpdate = $pdo->prepare(
                "UPDATE documents
                 SET file_path = :file_path
                 WHERE id = :id"
            );
            $documentInsert = $pdo->prepare(
                "INSERT INTO documents
                 (job_application_id, document_type, file_path, created)
                 VALUES
                 (:application_id, :document_type, :file_path, NOW())"
            );
            $documentDelete = $pdo->prepare(
                "DELETE FROM documents WHERE id = :id"
            );

            foreach ($documentsToWrite as $documentType => $documentData) {
                $documentSelect->execute(array(
                    ':application_id' => $applicationId,
                    ':document_type' => $documentType
                ));
                $documentIds = $documentSelect->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($documentIds)) {
                    $documentUpdate->execute(array(
                        ':file_path' => $documentData['file_path'],
                        ':id' => (int) $documentIds[0]
                    ));

                    for ($index = 1; $index < count($documentIds); $index++) {
                        $documentDelete->execute(array(
                            ':id' => (int) $documentIds[$index]
                        ));
                    }
                } else {
                    $documentInsert->execute(array(
                        ':application_id' => $applicationId,
                        ':document_type' => $documentType,
                        ':file_path' => $documentData['file_path']
                    ));
                }
            }

            if ($aiEvaluation !== null) {
                $evaluationSelect = $pdo->prepare(
                    "SELECT id
                     FROM evaluations
                     WHERE job_application_id = :application_id
                     ORDER BY id ASC
                     FOR UPDATE"
                );
                $evaluationSelect->bindValue(
                    ':application_id',
                    $applicationId,
                    PDO::PARAM_INT
                );
                $evaluationSelect->execute();
                $evaluationIds = $evaluationSelect->fetchAll(PDO::FETCH_COLUMN);

                $evaluationParams = array(
                    ':application_id' => $applicationId,
                    ':score' => $aiEvaluation['score'],
                    ':skills_score' => $aiEvaluation['skills_score'],
                    ':experience_score' => $aiEvaluation['experience_score'],
                    ':education_score' => $aiEvaluation['education_score']
                );

                if (!empty($evaluationIds)) {
                    $evaluationUpdate = $pdo->prepare(
                        "UPDATE evaluations
                         SET score = :score,
                             skills_score = :skills_score,
                             experience_score = :experience_score,
                             education_score = :education_score
                         WHERE id = :evaluation_id"
                    );
                    $evaluationUpdate->execute(array(
                        ':score' => $evaluationParams[':score'],
                        ':skills_score' => $evaluationParams[':skills_score'],
                        ':experience_score' => $evaluationParams[':experience_score'],
                        ':education_score' => $evaluationParams[':education_score'],
                        ':evaluation_id' => (int) $evaluationIds[0]
                    ));

                    if (count($evaluationIds) > 1) {
                        $evaluationDelete = $pdo->prepare(
                            "DELETE FROM evaluations WHERE id = :id"
                        );

                        for ($index = 1; $index < count($evaluationIds); $index++) {
                            $evaluationDelete->execute(array(
                                ':id' => (int) $evaluationIds[$index]
                            ));
                        }
                    }
                } else {
                    $evaluationInsert = $pdo->prepare(
                        "INSERT INTO evaluations
                         (job_application_id, score, skills_score,
                          experience_score, education_score, created_at)
                         VALUES
                         (:application_id, :score, :skills_score,
                          :experience_score, :education_score, NOW())"
                    );
                    $evaluationInsert->execute($evaluationParams);
                }
            }

            $statusUpdate = $pdo->prepare(
                "UPDATE job_applications
                 SET status = 'submitted', applied_at = NOW()
                 WHERE id = :application_id
                   AND status = 'draft'"
            );
            $statusUpdate->bindValue(
                ':application_id',
                $applicationId,
                PDO::PARAM_INT
            );
            $statusUpdate->execute();

            if ($statusUpdate->rowCount() !== 1) {
                throw new RuntimeException('application_status_update_failed');
            }

            $pdo->commit();
            $pdoTransactionStarted = false;
            candidateCleanupFiles(array_values($backupPaths));
            unset($_SESSION['apply_documents_csrf']);

            header('Location: applications.php');
            exit;
        } catch (InvalidArgumentException $e) {
            if ($pdoTransactionStarted && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            candidateRestoreSubmissionFiles(
                $installedPaths,
                $backupPaths,
                $stagedPaths
            );
            $error = $e->getMessage();
        } catch (Exception $e) {
            if ($pdoTransactionStarted && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            candidateRestoreSubmissionFiles(
                $installedPaths,
                $backupPaths,
                $stagedPaths
            );
            error_log('[apply_documents] SUBMISSION_PROCESSING_FAILED');
            $error = 'La candidature n\'a pas pu être soumise. Veuillez réessayer.';
        }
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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
<?php include '../headerCa.php'; ?>


<!-- CONTENU -->

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">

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
            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <!-- Bouton fermer -->
        <a href="#!" onclick="document.getElementById('alert-box').style.display='none';">
            <i class="material-icons red-text text-darken-2">close</i>
        </a>

    </div>
<?php endif; ?>

    <!-- FORMULAIRE -->
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['apply_documents_csrf'], ENT_QUOTES, 'UTF-8'); ?>">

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

<br><br><br><br>
<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

</body>
</html>
