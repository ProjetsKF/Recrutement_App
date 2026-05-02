<?php
session_start();
require_once '../config/database.php';

/* Accès réservé CANDIDAT */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header('Location: ../login.php');
    exit;
}

/* Récupérer candidate_id */
$sqlCandidate = "SELECT id FROM candidates WHERE user_id = :user_id LIMIT 1";
$stmtCandidate = $pdo->prepare($sqlCandidate);
$stmtCandidate->execute([
    ':user_id' => $_SESSION['user_id']
]);

$candidate = $stmtCandidate->fetch();

if (!$candidate) {
    header('Location: cadashboard.php');
    exit;
}

$candidate_id = (int) $candidate['id'];

/* Pagination */
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* Total */
$countSql = "SELECT COUNT(*) 
             FROM job_offers
             WHERE status = 'active'
             AND expiration_date >= CURDATE()";

if (!empty($search)) {
    $countSql .= " AND (
        company_name LIKE :search
        OR title LIKE :search
        OR location LIKE :search
        OR contract_type LIKE :search
    )";
}

$countStmt = $pdo->prepare($countSql);

if (!empty($search)) {
    $countStmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}

$countStmt->execute();
$totalOffers = $countStmt->fetchColumn();
$totalPages = ceil($totalOffers / $limit);

/* search */
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

/* Offres */
$sql = "SELECT 
            id,
            company_name,
            title,
            contract_type,
            location,
            published_date,
            expiration_date
        FROM job_offers
        WHERE status = 'active'
        AND expiration_date >= CURDATE()";

if (!empty($search)) {
    $sql .= " AND (
        company_name LIKE :search
        OR title LIKE :search
        OR location LIKE :search
        OR contract_type LIKE :search
    )";
}

$sql .= " ORDER BY published_date DESC
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

if (!empty($search)) {
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$offers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$compteur = $offset;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Offres d’emploi</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="icon" href="../assets/images/mon_logo.ico">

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

/* INPUT NORMAL */
#search {
    border-bottom: 2px solid #cbd5f5 !important;
}

/* INPUT FOCUS */
#search:focus {
    border-bottom: 2px solid #3b82f6 !important;
    box-shadow: 0 1px 0 0 #3b82f6 !important;
}

/* LABEL */
.input-field input:focus + label {
    color: #3b82f6 !important;
}

/* LABEL ACTIF */
.input-field label.active {
    color: #3b82f6 !important;
}

/* ICONE */
.input-field .prefix {
    color: #3b82f6 !important;
}

/* ICONE FOCUS */
.input-field .prefix.active {
    color: #0f3d91 !important;
}

</style>


</head>

<body>

<!-- NAVBAR -->
<?php include '../headerCa.php'; ?>



<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">
<h4>Offres disponibles</h4>

<?php if (count($offers) > 0) : ?>

<table class="highlight responsive-table">
    <form method="GET" style="margin-bottom:25px;">

    <div style="display:flex; align-items:center; justify-content:space-between; gap:15px; flex-wrap:wrap;">

        <!-- Champ recherche -->
        <div class="input-field" style="flex:1; margin:0;">
            <i class="material-icons prefix">search</i>
            <input type="text" name="search" id="search"
                   value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            <label for="search" class="active">Rechercher une offre...</label>
        </div>

        <!-- Bouton toutes les offres -->
        <div>
            <a href="offers.php" class="btn grey lighten-1">
                Toutes les offres
            </a>
        </div>

    </div>

</form>

<thead>
<tr>
<th>N°</th>
<th>Entreprise</th>
<th>Titre</th>
<th>Contrat</th>
<th>Lieu</th>
<th>Publié</th>
<th>Expiration</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php foreach ($offers as $offer) : $compteur++; ?>

<?php
/* Vérifier candidature */
$sqlCheck = "SELECT id, status 
             FROM job_applications 
             WHERE job_offer_id = :job_offer_id 
             AND candidate_id = :candidate_id 
             LIMIT 1";

$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([
    ':job_offer_id' => $offer['id'],
    ':candidate_id' => $candidate_id
]);

$app = $stmtCheck->fetch();
?>

<tr>
<td><?= $compteur ?></td>
<td><strong><?= htmlspecialchars($offer['company_name']) ?></strong></td>
<td><?= htmlspecialchars($offer['title']) ?></td>
<td><?= htmlspecialchars($offer['contract_type']) ?></td>
<td><?= htmlspecialchars($offer['location']) ?></td>
<td><?= htmlspecialchars($offer['published_date']) ?></td>
<td><?= htmlspecialchars($offer['expiration_date']) ?></td>

<td style="white-space:nowrap;">

    <!-- Lire -->
    <a href="new_offer_view.php?id=<?= (int)$offer['id'] ?>"
       class="btn-small blue lighten-1"
       style="margin-right:5px;">
        <i class="material-icons left" style="font-size:16px;">visibility</i>
        Lire
    </a>

    <?php if ($app): ?>

        <?php if ($app['status'] === 'submitted'): ?>

            <button class="btn-small grey lighten-1" disabled>
                Déjà postulé
            </button>

        <?php elseif ($app['status'] === 'draft'): ?>

            <a href="apply_documents.php?application_id=<?= $app['id'] ?>"
               class="btn-small orange"
               style="margin-left:5px;">
                <i class="material-icons left">edit</i>
                Continuer
            </a>

        <?php endif; ?>

    <?php else: ?>

       <a href="apply.php?id=<?= (int)$offer['id'] ?>" 
           class="btn-small"
           style="background:#0f3d91;color:#fff;border-radius:6px;"
           onclick="return confirm('Voulez-vous vraiment postuler à cette offre ?');"
           onmouseover="this.style.background='#14b8a6'"
           onmouseout="this.style.background='#0f3d91'">
            <i class="material-icons left" style="color:#fff;">send</i>
            Postuler
        </a>

    <?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>
<!-- Pagination -->
<?php if ($totalPages > 1): ?>

<div class="center" style="margin-top:30px;">
    <ul class="pagination">

    <!-- Précédent -->
    <?php if ($page > 1): ?>
        <li class="waves-effect">
            <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" style="color:#0f3d91;">
                <i class="material-icons">chevron_left</i>
            </a>
        </li>
    <?php endif; ?>

    <!-- Numéros -->
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="<?= $i == $page ? 'active' : 'waves-effect' ?>"
            style="<?= $i == $page ? 'background:#0f3d91;border-radius:6px;' : '' ?>">
            
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
               style="<?= $i == $page ? 'color:#fff;' : 'color:#0f3d91;' ?>"
               onmouseover="this.style.color='#14b8a6'"
               onmouseout="this.style.color='<?= $i == $page ? '#fff' : '#0f3d91' ?>'">
                <?= $i ?>
            </a>

        </li>
    <?php endfor; ?>

    <!-- Suivant -->
    <?php if ($page < $totalPages): ?>
        <li class="waves-effect">
            <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" style="color:#0f3d91;">
                <i class="material-icons">chevron_right</i>
            </a>
        </li>
    <?php endif; ?>

</ul>
</div>

<?php endif; ?>

<?php else : ?>

<div class="card-panel yellow lighten-4">
<i class="material-icons left">info</i>
Aucune offre disponible.
</div>

<?php endif; ?>

</div>

<br><br>
<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>

</body>
</html>