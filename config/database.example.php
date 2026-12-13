<?php

// Copier ce fichier vers config/database.php et compléter uniquement la copie locale.
// Prérequis : extension pdo_mysql et base MySQL contenant le schéma de l'application.
$host = '';     // Hôte du serveur MySQL
$dbname = '';   // Nom de la base
$username = ''; // Compte MySQL de l'application
$password = ''; // Mot de passe du compte

if ($host === '' || $dbname === '' || $username === '' || $password === '') {
    exit('Configuration de la base de données incomplète.');
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    error_log('Échec de la connexion à la base de données.');
    exit('Connexion à la base de données indisponible.');
}
