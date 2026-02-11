<?php
session_start();
require_once '../config/database.php';

/* ==============================
   ACCÈS RÉSERVÉ AU CANDIDAT
   ============================== */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* ==============================
   VÉRIFIER L’OFFRE
   ============================== */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: offers.php');
    exit;
}

$job_offer_id = (int) $_GET['id'];

/* ==============================
   RÉCUPÉRER candidate_id
   ============================== */
$sqlCandidate = "SELECT id
                 FROM candidates
                 WHERE user_id = :user_id
                 LIMIT 1";

$stmtCandidate = $pdo->prepare($sqlCandidate);
$stmtCandidate->execute([
    ':user_id' => $_SESSION['user_id']
]);

$candidate = $stmtCandidate->fetch();

if (!$candidate) {
    // Profil candidat inexistant
    header('Location: offers.php');
    exit;
}

$candidate_id = (int) $candidate['id'];

/* ==============================
   VÉRIFIER SI UNE CANDIDATURE EXISTE DÉJÀ
   ============================== */
$sqlCheck = "SELECT id, status
             FROM job_applications
             WHERE job_offer_id = :job_offer_id
               AND candidate_id = :candidate_id
             LIMIT 1";

$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([
    ':job_offer_id' => $job_offer_id,
    ':candidate_id' => $candidate_id
]);

$application = $stmtCheck->fetch();

/* ==============================
   CAS 1 : CANDIDATURE EXISTANTE
   ============================== */
if ($application) {

    // Si déjà soumise → retour à mes candidatures
    if ($application['status'] === 'submitted') {
        header('Location: applications.php');
        exit;
    }

    // Si brouillon → continuer l’upload
    if ($application['status'] === 'draft') {
        header('Location: apply_documents.php?application_id=' . $application['id']);
        exit;
    }
}

/* ==============================
   CAS 2 : CRÉER UNE CANDIDATURE DRAFT
   ============================== */
$sqlInsert = "INSERT INTO job_applications
              (job_offer_id, candidate_id, status, created)
              VALUES
              (:job_offer_id, :candidate_id, 'draft', NOW())";

$stmtInsert = $pdo->prepare($sqlInsert);
$stmtInsert->execute([
    ':job_offer_id' => $job_offer_id,
    ':candidate_id' => $candidate_id
]);

$application_id = $pdo->lastInsertId();

/* ==============================
   REDIRECTION VERS UPLOAD DOCUMENTS
   ============================== */
header('Location: apply_documents.php?application_id=' . $application_id);
exit;
