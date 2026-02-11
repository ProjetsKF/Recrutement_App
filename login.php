<?php
require_once 'config/database.php';
session_start();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] );
    $password = $_POST['password'] ;

    if ($email && $password) {

        // Rechercher l'utilisateur
        $sql = "SELECT id, role_id, first_name, last_name, password 
                FROM users 
                WHERE email = :email 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            // Connexion réussie → session
           // Création de la session
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['role_id']   = $user['role_id'];
    $_SESSION['full_name'] = $user['first_name'].' '.$user['last_name'];

    // Redirection selon le rôle
    switch ($user['role_id']) {
        case 1: // ADMIN
            header('Location: admin/dashboard.php');
            break;

        case 2: // RECRUITER
            header('Location: recruiter/redashboard.php');
            break;

        case 3: // CANDIDATE
            header('Location: candidate/cadashboard.php');
            break;

        default:
            header('Location: login.php');
            break;
    }

    exit; // IMPORTANT

        } else {
            $message = "Email ou mot de passe incorrect.";
            $message_type = 'error';
        }

    } else {
        $message = "Veuillez remplir tous les champs.";
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Google Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="assets/images/mon_logo.ico" type="image">


    <!-- Ton CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="row">
        <div class="col s12 m8 offset-m2 l6 offset-l3">
<br><br><br><br><br><br>
            <div class="card">
                <div class="card-content">

                    <span class="card-title center-align">Connexion</span>

                    <!-- MESSAGE -->
                    <?php if (!empty($message)) : ?>
                        <div class="card-panel 
                            <?= $message_type === 'error' ? 'red lighten-4' : 'green lighten-4' ?>">
                            <span class="
                                <?= $message_type === 'error'
                                    ? 'red-text text-darken-4'
                                    : 'green-text text-darken-4' ?>">
                                <i class="material-icons left">
                                    <?= $message_type === 'error' ? 'error' : 'check_circle' ?>
                                </i>
                                <?= htmlspecialchars($message) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- FORMULAIRE -->
                    <form method="post">

                        <!-- Email -->
                        <div class="input-field">
                            <i class="material-icons prefix">email</i>
                            <input id="email" name="email" type="email" required>
                            <label for="email">Email</label>
                        </div>

                        <!-- Mot de passe + œil -->
                        <div class="input-field password-field">
                            <i class="material-icons prefix">lock</i>

                            <input id="password" name="password" type="password" required>

                            <span class="toggle-password">
                                <i class="material-icons" id="togglePassword">visibility</i>
                            </span>

                            <label for="password">Mot de passe</label>
                        </div>

                        <!-- Bouton -->
                        <div class="center-align">
                            <button class="btn waves-effect waves-light teal" type="submit">
                                Se connecter
                                <i class="material-icons right">login</i>
                            </button>
                        </div>

                    </form>

                    <p class="center-align" style="margin-top:20px;">
                        Pas encore de compte ?
                        <a href="register.php">S’inscrire</a>
                    </p>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- Materialize JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<!-- JS icône œil -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePassword');

    toggleIcon.addEventListener('click', function () {
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        this.textContent = type === 'password'
            ? 'visibility'
            : 'visibility_off';
    });
});
</script>

</body>
</html>
