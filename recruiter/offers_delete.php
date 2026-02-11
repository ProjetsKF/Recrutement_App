<?php
session_start();
require_once '../config/database.php';

/* Sécurité : recruteur uniquement */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../login.php');
    exit;
}

/* Vérifier l’ID de l’offre */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: redashboard.php');
    exit;
}

$offer_id = (int) $_GET['id'];

/*
 Supprimer l’offre :
 - uniquement si elle appartient au recruteur connecté
*/
$sql = "DELETE FROM job_offers 
        WHERE id = :id AND user_id = :user_id";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':id' => $offer_id,
    ':user_id' => $_SESSION['user_id']
]);

/* Redirection après suppression */
header('Location: redashboard.php');
exit;
