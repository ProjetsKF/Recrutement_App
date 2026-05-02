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

    <style>
        
        .bg-video {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;

    object-fit: cover;
    z-index: -2;
}

/* Overlay pour lisibilité */
.video-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;

    background: rgba(0, 0, 0, 0.4); /* ajustable */
    z-index: -1;
}

/* Contenu au-dessus */
body {
    position: relative;
    z-index: 1;
}
.card {
    background: rgba(255, 255, 255, 0.12) !important; /* vraie transparence */
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);

    border-radius: 16px;
    padding: 10px;

    border: 1px solid rgba(255, 255, 255, 0.2);

    box-shadow: 
        0 8px 32px rgba(0, 0, 0, 0.3),
        inset 0 0 10px rgba(255, 255, 255, 0.1);
}
.footer-fixed {
    position: fixed;
    bottom: 20px;
    left: 0;
    width: 100%;

    display: flex;
    justify-content: center;
    align-items: center;

    text-align: center;

    color: rgba(255, 255, 255, 0.8) !important;
    font-size: 14px;
    letter-spacing: 1px;

    z-index: 999;

    text-shadow: 0 2px 10px rgba(0,0,0,0.7);
}
    </style>

    <style>
        
        /* ================= LOGIN DARK INPUT ================= */

/* Texte input */
.input-field input {
    color: #e0e0e0 !important;
}

/* Label normal */
.input-field label {
    color: #bdbdbd !important;
}

/* Label actif */
.input-field input:focus + label {
    color: #26a69a !important;
}

/* Ligne input */
.input-field input:focus {
    border-bottom: 1px solid #26a69a !important;
    box-shadow: 0 1px 0 0 #26a69a !important;
}

/* Icônes */
.input-field .prefix {
    color: #bdbdbd !important;
}

.input-field .prefix.active {
    color: #26a69a !important;
}

/* Icône oeil */
.toggle-password i {
    color: #bdbdbd;
    cursor: pointer;
}

.toggle-password i:hover {
    color: #ffffff;
}

/* Placeholder */
::placeholder {
    color: #9e9e9e;
}
    </style>


</head>
<body>

    <!-- VIDEO -->
<video autoplay muted loop playsinline class="bg-video">
    <source src="assets/images/ind1.mp4" type="video/mp4">
</video>

<div class="video-overlay"></div>



<div class="container">
    <div class="row">
        <div class="col s12 m8 offset-m2 l6 offset-l3">
<br><br><br><br><br><br><br><br>
            <div class="card">
                <div class="card-content">

                    <span class="card-title center-align" style="color:#3b82f6;">
                        Connexion
                    </span>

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
                            <button class="btn waves-effect waves-light" type="submit" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
                                Se connecter
                                <i class="material-icons right" style="color:#fff;">login</i>
                            </button>
                        </div>

                    </form>

                   <p class="center-align" style="margin-top:20px;color:#e5e7eb;">
                    Pas encore de compte ?
                    <a href="register.php" 
                       style="color:#3b82f6;font-weight:500;text-decoration:none;"
                       onmouseover="this.style.color='#14b8a6'" 
                       onmouseout="this.style.color='#3b82f6'">
                        S’inscrire
                    </a>
                </p>

                </div>
            </div>

        </div>
    </div>
</div>



<footer class="footer-fixed">
    Application de gestion de recrutement PFG ASSURE SERVICES SARL
    &copy; <span id="year"></span>
</footer>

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

<script>
    document.getElementById("year").textContent = new Date().getFullYear();
</script>

</body>
</html>
