<?php
session_start();
require_once '../config/database.php';

/* Accès réservé RECRUTEUR */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: login.php');
    exit;
}

/* Vérifier ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$offer_id = (int) $_GET['id'];

/* Récupérer les détails de l'offre */
$sql = "SELECT 
            id,
            company_name,
            title,
            description,
            contract_type,
            location,
            status,
            published_date,
            expiration_date,
            user_id
        FROM job_offers
        WHERE id = :offer_id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':offer_id' => $offer_id
]);

$offer = $stmt->fetch(PDO::FETCH_ASSOC);

/* Vérifier que l'offre existe */
if (!$offer) {
    header('Location: redashboard.php');
    exit;
}

/* Vérifier que l'offre appartient au recruteur connecté */
if ($offer['user_id'] != $_SESSION['user_id']) {
    header('Location: redashboard.php');
    exit;
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail Offre</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/mon_logo.ico">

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
    @media print {

    body * {
        visibility: hidden;
    }

    #print-area, #print-area * {
        visibility: visible;
    }

    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    nav, button {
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

<?php include '../header.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">
    <h4 style="display:flex;align-items:center;gap:10px;color:#3b82f6;">
    <i class="material-icons">description</i>
    Détail de l'offre
</h4>

    <div class="right-align" style="margin-bottom: 20px;">
        <button onclick="printOffer()" class="btn" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
            <i class="material-icons left" style="color:#fff;">print</i>
            Imprimer
        </button>
    </div>

    <div class="card" id="print-area">
        <div class="card-content">

            <table class="striped responsive-table">
                <tbody>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">business</i> Entreprise</th>
                        <td><?= htmlspecialchars($offer['company_name']) ?></td>
                    </tr>
                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">badge</i> Type de contrat</th>
                        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
                    </tr>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">location_on</i> Lieu</th>
                        <td><?= htmlspecialchars($offer['location']) ?></td>
                    </tr>
                     <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">info</i> Statut</th>
                        <td>
                            <span class="chip 
                                <?= $offer['status'] === 'active' ? 'green lighten-3'
                                : ($offer['status'] === 'draft' ? 'grey lighten-2'
                                : 'red lighten-3') ?>">
                                <?= htmlspecialchars($offer['status']) ?>
                            </span>
                        </td>
                    </tr>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">event</i> Date publication</th>
                        <td><?= htmlspecialchars($offer['published_date']) ?></td>
                    </tr>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">schedule</i> Date expiration</th>
                        <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
                    </tr>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">work</i> Titre</th>
                        <td><?= htmlspecialchars($offer['title']) ?></td>
                    </tr>

                    <tr>
                        <th><i class="material-icons" style="color:#0f3d91;">description</i> Description</th>
                        <td><?= nl2br(htmlspecialchars($offer['description'])) ?></td>
                    </tr>

                </tbody>
            </table>

        </div>
    </div>

</div>

<br><br>

<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script>
function printOffer() {
    window.print();
}
</script>
</body>
</html>
