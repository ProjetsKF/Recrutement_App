<?php
session_start();
require_once '../config/database.php';

/* Accès réservé RECRUTEUR */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: login.php');
    exit;
}

/* Pagination */
$limit = 25;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* Compter le total des offres */
$countSql = "SELECT COUNT(*) 
             FROM job_offers
             WHERE user_id = :user_id";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([':user_id' => $_SESSION['user_id']]);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

/* Récupérer les offres paginées */
$sql = "SELECT 
            id,
            company_name,
            title,
            contract_type,
            location,
            status,
            published_date,
            expiration_date
        FROM job_offers
        WHERE user_id = :user_id
        ORDER BY created DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Recruteur</title>

   <link rel="stylesheet"href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">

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

</style>

</head>
<body>

<?php include '../header.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">
    <h4>Tableau de bord Recruteur</h4>

  <div class="row">

    <!-- OFFRES -->
    <div class="col s12 m6">
        <div class="card">
            <div class="card-content">
                <span class="card-title">
                    <i class="material-icons left" style="color:#0f3d91;">work</i>
                    Offres
                </span>
                <a href="offers_create.php">
                    Créer et gérer les offres d’emploi.
                </a>
            </div>
        </div>
    </div>

    <!-- CANDIDATURES -->
    <div class="col s12 m6">
        <div class="card">
            <div class="card-content">
                <span class="card-title">
                    <i class="material-icons left" style="color:#0f3d91;">groups</i>
                    Candidatures
                </span>
                <a href="applicants.php">
                    Consulter les candidatures reçues.
                </a>
            </div>
        </div>
    </div>

</div>
    <div class="section">

    <h5>Mes offres d’emploi</h5>

    <?php if (count($offers) > 0) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>Entreprise</th>
                    <th>Titre</th>
                    <th>Contrat</th>
                    <th>Lieu</th>
                    <th>Statut</th>
                    <th>Publication</th>
                    <th>Expiration</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($offers as $offer) : ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($offer['company_name']) ?></strong><br>
                            <small class="grey-text"><?= htmlspecialchars($offer['title']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($offer['title']) ?></td>
                        <td><?= htmlspecialchars($offer['contract_type']) ?></td>
                        <td><?= htmlspecialchars($offer['location']) ?></td>
                        <td>
                            <span class="chip 
                                <?= $offer['status'] === 'active'
                                    ? 'green lighten-3'
                                    : 'grey lighten-2' ?>">
                                <?= htmlspecialchars($offer['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($offer['published_date']) ?></td>
                        <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
                        <td>

                        <!-- Modifier -->
                        <a href="../recruiter/offers_edit.php?id=<?= (int)$offer['id'] ?>"
                           class="blue-text">
                            <i class="material-icons">edit</i>
                        </a>

                        <!-- Supprimer -->
                        <a href="../recruiter/offers_delete.php?id=<?= (int)$offer['id'] ?>"
                           class="red-text"
                           onclick="return confirm('Supprimer cette offre ?');">
                            <i class="material-icons">delete</i>
                        </a>

                        <!-- Voir l'offre complète -->
                        <a href="../recruiter/offer_view.php?id=<?= (int)$offer['id'] ?>">
                        <i class="material-icons" style="color:#0f3d91;">visibility</i>
                    </a>

                    </td>

                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

<div class="center-align" style="margin-top:30px;">

    <ul class="pagination">

        <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
            <li 
                class="<?= $i == $page ? 'active' : 'waves-effect' ?>"
                style="
                    <?= $i == $page 
                        ? 'background:#0f3d91; border-radius:6px;' 
                        : 'border-radius:6px;' 
                    ?>
                "
            >
                <a href="?page=<?= $i ?>" 
                   style="
                       color: <?= $i == $page ? '#fff' : '#0f3d91' ?>;
                       font-weight:500;
                   ">
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>

        <?php if ($page < $totalPages) : ?>
            <li class="waves-effect" style="border-radius:6px;">
                <a href="?page=<?= $page + 1 ?>" style="color:#0f3d91;">
                    Suivant →
                </a>
            </li>
        <?php endif; ?>

    </ul>

</div>

    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                <i class="material-icons left">info</i>
                Aucune offre publiée pour le moment.
            </span>
        </div>

    <?php endif; ?>

    </div>

</div>

<br><br>
<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
