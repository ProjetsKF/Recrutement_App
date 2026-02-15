<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: my_applications.php');
    exit;
}

$id = (int) $_GET['id'];

$sql = "UPDATE job_applications ja
        INNER JOIN candidates c ON c.id = ja.candidate_id
        SET ja.status = 'submitted',
            ja.applied_at = NOW()
        WHERE ja.id = :id
        AND c.user_id = :user_id
        AND ja.status = 'draft'";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id' => $id,
    ':user_id' => $_SESSION['user_id']
]);

header('Location: my_applications.php');
exit;
