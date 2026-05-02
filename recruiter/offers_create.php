<?php
session_start();
require_once '../config/database.php';

/* Sécurité : recruteur uniquement */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: ../login.php');
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $company_name  = trim($_POST['company_name']);
    $title         = trim($_POST['title']);
    $description   = trim($_POST['description']);
    $contract_type = trim($_POST['contract_type']);
    $location      = trim($_POST['location']);
    $expiration    = $_POST['expiration_date'];

    if ($company_name && $title && $description && $contract_type && $location && $expiration) {

        $sql = "INSERT INTO job_offers
                (user_id, company_name, title, description, contract_type, location, status,
                 published_date, expiration_date, created)
                VALUES
                (:user_id, :company_name, :title, :description, :contract_type, :location,
                 'active', CURDATE(), :expiration_date, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id'         => $_SESSION['user_id'],
            ':company_name'    => $company_name,
            ':title'           => $title,
            ':description'     => $description,
            ':contract_type'   => $contract_type,
            ':location'        => $location,
            ':expiration_date' => $expiration
        ]);

        $message = "Offre créée avec succès.";
        $message_type = 'success';

    } else {
        $message = "Tous les champs sont obligatoires.";
        $message_type = 'error';
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer une offre</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">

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

/* INPUT + TEXTAREA */
input:focus,
textarea:focus {
    border-bottom: 2px solid #3b82f6 !important;
    box-shadow: 0 1px 0 0 #3b82f6 !important;
}

/* LABEL ACTIF */
.input-field input:focus + label,
.input-field textarea:focus + label {
    color: #3b82f6 !important;
}

/* ETAT NORMAL (gris doux) */
input,
textarea {
    border-bottom: 2px solid #cbd5f5 !important;
}

/* DATE INPUT (important) */
input[type="date"]:focus {
    border-bottom: 2px solid #3b82f6 !important;
    box-shadow: 0 1px 0 0 #3b82f6 !important;
}

/* SUPPRIMER LE VERT MATERIALIZE */
input.valid,
textarea.valid,
input.invalid,
textarea.invalid {
    border-bottom: 2px solid #3b82f6 !important;
    box-shadow: 0 1px 0 0 #3b82f6 !important;
}

</style>


</head>
<body>

<?php include '../header.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">

    <h4 style="display:flex;align-items:center;gap:10px;color:#3b82f6;">
    <i class="material-icons">add</i>
    Créer une offre d’emploi
</h4>

    <!-- Message -->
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

    <form method="post">

        <div class="input-field">
            <input type="text" name="company_name" required>
            <label>Nom de l'entreprise</label>
        </div>

        <div class="input-field">
            <input id="title" name="title" type="text" required>
            <label for="title">Titre du poste</label>
        </div>

        <div class="input-field">
            <textarea id="description" name="description"
                      class="materialize-textarea" required></textarea>
            <label for="description">Description</label>
        </div>

        <div class="input-field">
            <input id="contract_type" name="contract_type" type="text" required>
            <label for="contract_type">Type de contrat</label>
        </div>

        <div class="input-field">
            <input id="location" name="location" type="text" required>
            <label for="location">Lieu</label>
        </div>

        <div class="input-field">
            <input id="expiration_date" name="expiration_date" type="date" required>
            <label for="expiration_date" class="active">Date d’expiration</label>
        </div>

        <div class="center-align">
            <button 
            class="btn waves-effect waves-light"
            type="submit"
            style="
                background:#0f3d91;
                border-radius:6px;
            "
            onmouseover="this.style.background='#14b8a6'"
            onmouseout="this.style.background='#0f3d91'"
        >
            Publier l’offre
            <i class="material-icons right">send</i>
        </button>
        </div>

    </form>

</div>

<br><br>

<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
