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

/* Compter le total des candidatures */
$countSql = "SELECT COUNT(*) 
             FROM job_applications ja
             INNER JOIN job_offers jo 
                 ON ja.job_offer_id = jo.id
             WHERE jo.user_id = :user_id
             AND ja.status != 'draft'";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([':user_id' => $_SESSION['user_id']]);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

/* Récupérer les candidatures paginées */
$sql = "SELECT 
            ja.id,
            ja.status,
            ja.applied_at,
            CONCAT(c.first_name, ' ', c.last_name) AS full_name,
            jo.title,
            jo.company_name,
            e.score
        FROM job_applications AS ja
        INNER JOIN candidates AS c 
            ON ja.candidate_id = c.id
        INNER JOIN job_offers AS jo 
            ON ja.job_offer_id = jo.id
        LEFT JOIN evaluations AS e
            ON e.job_application_id = ja.id
        WHERE jo.user_id = :user_id
        AND ja.status != 'draft'";

if (!empty($_GET['offer_id'])) {
    $sql .= " AND ja.job_offer_id = :offer_id";
}

$sql .= " ORDER BY ja.applied_at DESC
          LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);

$stmt = $pdo->prepare($sql);

$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);

if (!empty($_GET['offer_id'])) {
    $stmt->bindValue(':offer_id', (int)$_GET['offer_id'], PDO::PARAM_INT);
}

$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();

$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Candidatures reçues</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

/* TEXTE DES OPTIONS */
.dropdown-content li > a,
.dropdown-content li > span {
    color: #0f3d91 !important;
}

/* OPTION SURVOLÉE */
.dropdown-content li:hover {
    background-color: #e0e7ff !important;
}

/* TEXTE SELECT (champ affiché) */
.select-dropdown {
    color: #0f3d91 !important;
}

/* LABEL */
.input-field label {
    color: #64748b !important;
}

.input-field label.active {
    color: #3b82f6 !important;
}

</style>

</head>
<body>

<?php include '../header.php'; ?>

<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">

    <h4>Candidatures reçues</h4>

    <form method="GET" style="margin-bottom:20px;">
    <div class="input-field" style="max-width:900px;">
        <select name="offer_id" onchange="this.form.submit()">
            <option value="">Toutes les offres</option>

            <?php
            $offers = $pdo->prepare("SELECT id, title FROM job_offers WHERE user_id = :user_id");
            $offers->execute([':user_id' => $_SESSION['user_id']]);

            foreach ($offers as $offer):
            ?>
                <option value="<?= $offer['id'] ?>"
                    <?= (isset($_GET['offer_id']) && $_GET['offer_id'] == $offer['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($offer['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Filtrer par offre</label>
    </div>
</form>

    <?php if (!empty($applications)) : ?>

        <table class="highlight responsive-table">
            <thead>
                <tr>
                    <th>Candidat</th>
                    <th>Offre</th>
                    <th>Entreprise</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Score IA</th>
                    <th>Actions</th>

                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app) : ?>

                   <tr>
                        <td><?= htmlspecialchars($app['full_name']) ?></td>
                        <td><?= htmlspecialchars($app['title']) ?></td>
                        <td><?= htmlspecialchars($app['company_name']) ?></td>
                        <td><?= htmlspecialchars($app['status']) ?></td>
                        <td><?= htmlspecialchars($app['applied_at']) ?></td>
                       <td>
                        <?php if (!empty($app['score'])): ?>

                            <?php
                            $score = $app['score'];

                            $color = 'grey lighten-2';

                            if ($score >= 75) {
                                $color = 'green lighten-3';
                            } elseif ($score >= 50) {
                                $color = 'orange lighten-3';
                            } elseif ($score > 0) {
                                $color = 'red lighten-3';
                            }
                            ?>

                            <span class="chip <?php echo $color; ?>">
                                <?php echo htmlspecialchars($score); ?>%
                            </span>

                        <?php else: ?>

                            <span class="grey-text">Analyse IA non disponible</span>

                        <?php endif; ?>
                        </td>
                        <td>
                           <a href="application_view.php?id=<?= (int)$app['id'] ?>" 
                       class="btn-small"
                       style="
                           background:#0f3d91;
                           color:#fff;
                           border-radius:6px;
                       "
                       onmouseover="this.style.background='#14b8a6'"
                       onmouseout="this.style.background='#0f3d91'"  >
                        Voir
                    </a>
                        </td>
                    </tr>

                <?php endforeach; ?>
            </tbody>


        </table>

        <div class="center-align" style="margin-top:30px;">
    <ul class="pagination" style="display:inline-flex; gap:8px;">

        <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
            <li 
                class="<?= $i == $page ? 'active' : 'waves-effect' ?>"
                style="
                    <?= $i == $page 
                        ? 'background:#0f3d91;' 
                        : 'background:#f1f5f9;' ?>
                    border-radius:8px;
                    min-width:40px;
                    text-align:center;
                "
            >
                <a href="?page=<?= $i ?>"
                   style="
                       color: <?= $i == $page ? '#ffffff' : '#0f3d91' ?>;
                       display:block;
                       padding:10px;
                       font-weight:500;
                   "
                   onmouseover="this.parentNode.style.background='#14b8a6'; this.style.color='#fff';"
                   onmouseout="this.parentNode.style.background='<?= $i == $page ? '#0f3d91' : '#f1f5f9' ?>'; this.style.color='<?= $i == $page ? '#fff' : '#0f3d91' ?>';"
                >
                    <?= $i ?>
                </a>
            </li>
        <?php endfor; ?>

        <?php if ($page < $totalPages) : ?>
            <li style="background:#f1f5f9; border-radius:8px;">
                <a href="?page=<?= $page + 1 ?>"
                   style="color:#0f3d91; padding:10px; display:block;"
                >
                    →
                </a>
            </li>
        <?php endif; ?>

    </ul>
</div>
    <?php else : ?>

        <div class="card-panel yellow lighten-4">
            <span class="yellow-text text-darken-4">
                Aucune candidature reçue.
            </span>
        </div>

    <?php endif; ?>

</div>

<br><br>

<div class="my-footer">
    <?php include '../footer.php'; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var elems = document.querySelectorAll('select');
    M.FormSelect.init(elems);
});
</script>

</body>
</html>
