<?php
require_once 'config/database.php';

$message = '';
$message_type = '';

/* Vérifier si le formulaire est soumis */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Récupération et nettoyage des données
    $first_name = trim($_POST['first_name'] );
    $last_name  = trim($_POST['last_name'] );
    $email      = trim($_POST['email'] );
    $password   = $_POST['password'] ;
    $role_id    = isset($_POST['role_id']) ? (int) $_POST['role_id'] : 0;

    // 2. Vérification des champs obligatoires
    if ($first_name && $last_name && $email && $password && $role_id) {

        // 3. Vérifier si l'email existe déjà
        $checkSql = "SELECT id FROM users WHERE email = :email LIMIT 1";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([
            ':email' => $email
        ]);

        if ($checkStmt->fetch()) {

            $message = "Cet email est déjà utilisé.";
            $message_type = 'error';

        } else {

            // 4. Hash du mot de passe
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // 5. Insertion dans users
            $sql = "INSERT INTO users
                    (role_id, first_name, last_name, email, password, status, created)
                    VALUES
                    (:role_id, :first_name, :last_name, :email, :password, :status, NOW())";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':role_id'    => $role_id,
                ':first_name' => $first_name,
                ':last_name'  => $last_name,
                ':email'      => $email,
                ':password'   => $password_hash,
                ':status'     => 'active'
            ]);

            // 6. Récupérer l’ID de l’utilisateur créé
            $user_id = $pdo->lastInsertId();

            // 7. Création automatique du profil selon le rôle
            if ($role_id === 3) {
                // CANDIDATE
                $sqlCandidate = "INSERT INTO candidates
                                 (user_id, first_name, last_name, created)
                                 VALUES
                                 (:user_id, :first_name, :last_name, NOW())";

                $stmtCandidate = $pdo->prepare($sqlCandidate);
                $stmtCandidate->execute([
                    ':user_id'    => $user_id,
                    ':first_name' => $first_name,
                    ':last_name'  => $last_name
                ]);

            } elseif ($role_id === 2) {
                // RECRUITER
                $sqlRecruiter = "INSERT INTO recruiters
                                 (user_id, organization_name, created)
                                 VALUES
                                 (:user_id, :organization_name, NOW())";

                $stmtRecruiter = $pdo->prepare($sqlRecruiter);
                $stmtRecruiter->execute([
                    ':user_id' => $user_id,
                    ':organization_name' => 'Non défini'
                ]);
            }

            $message = "Utilisateur créé avec succès.";
            $message_type = 'success';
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
    <title>Inscription</title>

    <!-- Materialize CSS -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

    <!-- Google Icons -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" href="assets/images/mon_logo.ico" type="image">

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

/* TEXTE DANS INPUT */
.input-field input {
    color: #e0e0e0 !important; /* gris clair */
}

/* LABEL */
.input-field label {
    color: #bdbdbd !important;
}

/* LABEL ACTIF (quand on clique) */
.input-field input:focus + label {
    color: #26a69a !important; /* couleur teal */
}

/* LIGNE INPUT */
.input-field input:focus {
    border-bottom: 1px solid #26a69a !important;
    box-shadow: 0 1px 0 0 #26a69a !important;
}

/* PLACEHOLDER */
::placeholder {
    color: #9e9e9e;
}

/* ICONES */
.input-field .prefix {
    color: #bdbdbd;
}

.input-field .prefix.active {
    color: #26a69a;
}

/* SELECT */
.select-wrapper input.select-dropdown {
    color: #e0e0e0;
}

/* PASSWORD ICON (œil) */
.toggle-password i {
    color: #bdbdbd;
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

<br><br><br>
    <div class="row">
        <div class="col s12 m8 offset-m2 l6 offset-l3">

            <div class="card">
                <div class="card-content">
                    <span class="card-title center-align" style="color:#3b82f6;">
    Créer un compte
</span>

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


                    <form method="post" action="#">

                        <!-- Prénom -->
                        <div class="input-field">
                            <i class="material-icons prefix">person</i>
                            <input id="first_name" type="text" name="first_name" required>
                            <label for="first_name">Prénom</label>
                        </div>

                        <!-- Nom -->
                        <div class="input-field">
                            <i class="material-icons prefix">person_outline</i>
                            <input id="last_name" type="text" name="last_name" required>
                            <label for="last_name">Nom</label>
                        </div>

                        <!-- Email -->
                        <div class="input-field">
                            <i class="material-icons prefix">email</i>
                            <input id="email" type="email" name="email" required>
                            <label for="email">Email</label>
                        </div>

                        <!-- Mot de passe -->
                        <div class="input-field password-field">
                        <i class="material-icons prefix">lock</i>

                        <input id="password" name="password" type="password" required>

                        <span class="toggle-password">
                            <i class="material-icons" id="togglePassword">visibility</i>
                        </span>

                        <label for="password">Mot de passe</label>
                    </div>


                        <!-- Select Rôle -->
                        <div class="input-field">
                            <i class="material-icons prefix">assignment_ind</i>
                            <select name="role_id" required>
                                <option value="" disabled selected>Choisir un rôle</option>
                                <option value="2">Recruteur</option>
                                <option value="3">Candidat</option>
                            </select>
                            <label>Rôle</label>
                        </div>

                        <!-- Bouton -->
                        <div class="center-align">

                                    <?php if (isset($message_type) && $message_type === 'success') : ?>

                                        <!-- Bouton SE CONNECTER -->
                                        <a href="login.php" class="btn waves-effect waves-light teal">
                                            Se connecter
                                            <i class="material-icons right">login</i>
                                        </a>

                                    <?php else : ?>

                                        <!-- Bouton S’INSCRIRE -->
                                       <button type="submit" class="btn waves-effect waves-light" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
                                            S’inscrire
                                            <i class="material-icons right" style="color:#fff;">send</i>
                                        </button>
                                        <?php endif; ?>
                                        
                                <div style="margin-top:15px;">
                                    <span style="color:#e5e7eb;">Avez-vous déjà un compte ?</span>
                                    <a href="login.php" style="color:#3b82f6;font-weight:500;margin-left:5px;text-decoration:none;" onmouseover="this.style.color='#14b8a6'" onmouseout="this.style.color='#3b82f6'">
                                Se connecter
                            </a>
                                </div>

                            <a href="auth/google_login.php"
                           style="display:flex;align-items:center;justify-content:center;gap:12px;width:100%;padding:14px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.18);border-radius:8px;color:#fff;text-decoration:none;font-size:16px;font-weight:500;backdrop-filter:blur(10px);transition:0.3s;"
                           onmouseover="this.style.background='rgba(255,255,255,0.15)'"
                           onmouseout="this.style.background='rgba(255,255,255,0.08)'">

                            <img src="https://developers.google.com/identity/images/g-logo.png"
                                 alt="Google"
                                 style="width:22px;height:22px;">

                            Continuer avec Google

                        </a>

                        </div>


                    </form>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    var elems = document.querySelectorAll('select');
    M.FormSelect.init(elems);
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePassword');

    toggleIcon.addEventListener('click', function () {
        const type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordInput.type = type;
        this.textContent = type === 'password' ? 'visibility' : 'visibility_off';
    });
});
</script>

<script>
    document.getElementById("year").textContent = new Date().getFullYear();
</script>
</body>
</html>
