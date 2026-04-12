<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: offers.php');
    exit;
}

$offer_id = (int) $_GET['id'];

$sql = "SELECT company_name, title, description, contract_type, location, published_date, expiration_date
        FROM job_offers
        WHERE id = :id AND status = 'active'
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $offer_id]);

$offer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$offer) {
    header('Location: offers.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Détail de l'offre</title>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
     <link rel="icon" href="../assets/images/mon_logo.ico" type="image/x-icon">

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

<style> 

    /* CODES IMPRESSION */
@media print {

    body * {
        visibility: hidden;
    }

    #print-area, #print-area * {
        visibility: visible;
    }

    #print-area {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
    }

    nav, button, a {
        display: none !important;
    }

    /* garder les couleurs */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>


</head>
<body>

    <!-- NAVBAR -->
<nav class="teal">
    <div class="nav-wrapper container">

        <!-- Logo -->
        <a href="cadashboard.php" class="brand-logo logo-container">
            <img src="/Recrutement_App/assets/images/LOGO-PNG-1.png" alt="Logo">
        </a>

        <!-- Partie droite -->
        <ul class="right">

            <li>
                <a href="#" class="user-info">
                    <i class="material-icons">account_circle</i>
                    <?= htmlspecialchars($_SESSION['full_name']) ?>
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

<div class="container" id="print-area"  style="margin-top:40px;">

    <h4>
        <i class="material-icons teal-text left">work</i>
        <?= htmlspecialchars($offer['title']) ?>
    </h4>

    <h6 class="grey-text" style="margin-left:35px;">
        <i class="material-icons left">business</i>
        <?= htmlspecialchars($offer['company_name']) ?>
    </h6>

   <div class="card" style="margin-top:30px;">
    <div class="card-content">

        <!-- Contrat -->
        <div style="display:flex; align-items:center; margin-bottom:12px;">
            <i class="material-icons teal-text" style="margin-right:10px;">assignment</i>
            <strong style="margin-right:5px;">Contrat :</strong>
            <?= htmlspecialchars($offer['contract_type']) ?>
        </div>

        <!-- Lieu -->
        <div style="display:flex; align-items:center; margin-bottom:12px;">
            <i class="material-icons teal-text" style="margin-right:10px;">location_on</i>
            <strong style="margin-right:5px;">Lieu :</strong>
            <?= htmlspecialchars($offer['location']) ?>
        </div>

        <!-- Publication -->
        <div style="display:flex; align-items:center; margin-bottom:12px;">
            <i class="material-icons teal-text" style="margin-right:10px;">event</i>
            <strong style="margin-right:5px;">Publié le :</strong>
            <?= htmlspecialchars($offer['published_date']) ?>
        </div>

        <!-- Expiration -->
        <div style="display:flex; align-items:center; margin-bottom:20px;">
            <i class="material-icons teal-text" style="margin-right:10px;">schedule</i>
            <strong style="margin-right:5px;">Expiration :</strong>
            <?= htmlspecialchars($offer['expiration_date']) ?>
        </div>

        <div class="divider" style="margin-bottom:20px;"></div>

        <!-- Description -->
        <div style="margin-bottom:10px; display:flex; align-items:center;">
            <i class="material-icons teal-text" style="margin-right:10px;">description</i>
            <strong>Description du poste</strong>
        </div>

        <div style="padding:15px; background:#f5f5f5; border-radius:8px; line-height:1.6;">
            <?= nl2br(htmlspecialchars($offer['description'])) ?>
        </div>

    </div>
</div>


    <a href="offers.php" class="btn grey">
        <i class="material-icons left">arrow_back</i>
        Retour
    </a>
    <br>

    <div class="right-align" style="margin-bottom:20px;">
    <button onclick="printOffer()" class="btn teal">
        <i class="material-icons left">print</i>
        Imprimer
    </button>
</div>

</div>


<script>
function printOffer() {
    window.print();
}
</script>

</body>
</html>
