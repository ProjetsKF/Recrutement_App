<?php
session_start();
require_once '../config/database.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);


/* Accès */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header('Location: login.php');
    exit;
}

/* ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: applicants.php');
    exit;
}

$application_id = (int) $_GET['id'];

/* ================= DONNÉES ================= */
$sql = "SELECT 
            ja.id,
            ja.status,
            ja.applied_at,
            c.first_name,
            c.last_name,
            c.phone,
            u.email,
            jo.title,
            jo.user_id
        FROM job_applications AS ja
        INNER JOIN candidates AS c ON ja.candidate_id = c.id
        INNER JOIN users AS u ON c.user_id = u.id
        INNER JOIN job_offers AS jo ON ja.job_offer_id = jo.id
        WHERE ja.id = :application_id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute(array(':application_id' => $application_id));

$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header('Location: applicants.php');
    exit;
}

/* Sécurité recruteur */
if ($application['user_id'] != $_SESSION['user_id']) {
    header('Location: applicants.php');
    exit;
}

/* ================= MISE A JOUR STATUT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {

    $new_status = trim($_POST['new_status']);

    $allowed = ['submitted', 'reviewing', 'accepted', 'rejected'];

    if (in_array($new_status, $allowed)) {

        $sqlUpdate = "UPDATE job_applications
                      SET status = :status
                      WHERE id = :id";

        $stmtUpdate = $pdo->prepare($sqlUpdate);

        $stmtUpdate->execute([
            ':status' => $new_status,
            ':id' => $application_id
        ]);

        $success_message = "Statut mis à jour avec succès.";

        header("Location: application_view.php?id=".$application_id);
        exit;
    }
}

/* ================= DOCUMENTS ================= */
$sqlDocs = "SELECT document_type, file_path 
            FROM documents 
            WHERE job_application_id = :id";

$stmtDocs = $pdo->prepare($sqlDocs);
$stmtDocs->execute(array(':id' => $application_id));

$documents = $stmtDocs->fetchAll(PDO::FETCH_ASSOC);

/* 🔥 CORRECTION ICI */
$cv = '';
$letter = '';

if (!empty($documents)) {
    foreach ($documents as $doc) {
        if (isset($doc['document_type']) && $doc['document_type'] == 'cv') {
            $cv = $doc['file_path'];
        }
        if (isset($doc['document_type']) && $doc['document_type'] == 'letter') {
            $letter = $doc['file_path'];
        }
    }
}

/* ================= IA (TABLE evaluations) ================= */
$ai = array(
    'score' => null,
    'skills_score' => null,
    'experience_score' => null,
    'education_score' => null
);

try {
    $sqlAI = "SELECT score, skills_score, experience_score, education_score
              FROM evaluations
              WHERE job_application_id = :id
              LIMIT 1";

    $stmtAI = $pdo->prepare($sqlAI);
    $stmtAI->execute(array(':id' => $application_id));

    $result = $stmtAI->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $ai = $result;
    }

} catch (Exception $e) {
    // éviter crash
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail Candidature</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="assets/images/mon_logo.ico" type="image/x-icon">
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

</style>

<style> 

.user-photo {
    width: 160px;
    height: 160px;
    object-fit: cover;
}

.info-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #eee;
    padding: 15px;
    margin-bottom: 10px;
    border-radius: 8px;
}

.info-box i {
    margin-right: 10px;
    color: teal;
}

.info-box strong {
    flex: 1;
}

.info-box span {
    flex: 2;
    text-align: right;
}
@media (max-width: 600px) {
    .user-photo {
        width: 90px;
        height: 90px;
        margin-bottom: 15px;
    }
}

</style>

<style>
@media print {

    body * {
        visibility: hidden;
    }

    #printSection {
        visibility: visible !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    #printSection * {
        visibility: visible !important;
    }

    body {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

</head>
<body>

<?php include '../header.php'; ?>


<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">


<button onclick="window.print()" class="btn" style="background:#0f3d91;color:#fff;border-radius:6px;" onmouseover="this.style.background='#14b8a6'" onmouseout="this.style.background='#0f3d91'">
    <i class="material-icons left" style="color:#fff;">print</i>
    Imprimer
</button>


<button onclick="sendEmail()" class="btn blue" style="margin-left:10px;">
    <i class="material-icons left">email</i>
    Inviter à l'entretien
</button>

<div class="input-field" style="margin-left:10px; display:inline-block; width:220px;">
    <i class="material-icons prefix">event</i>
    <input type="text" id="interviewDate" class="datepicker">
    <label for="interviewDate">Date entretien</label>
</div>

<div class="input-field" style="display:inline-block; width:150px;">
    <i class="material-icons prefix">access_time</i>
    <input type="text" id="interviewTime" class="timepicker">
    <label for="interviewTime">Heure</label>
</div>

    <h4>Détail de la candidature</h4>

    <div id="printSection" class="card-content" style="font-size: 1.4em;">




<div  class="row" style="margin-top:30px;">

    <!-- IMAGE À GAUCHE -->
<div class="col s12 m3 center-align">
    <img src="/Recrutement_App/assets/images/user1.png"
         alt="User"
         class="responsive-img circle z-depth-2 user-photo">

    <!-- ================= SCORE GLOBAL UNIQUEMENT ================= -->
    <?php if (!empty($ai) && isset($ai['score']) && $ai['score'] !== null): ?>
        
        <div class="card-panel" style="margin-top:20px; padding:15px;">

            <h6 class="teal-text" ><strong >Score global IA</strong></h6>

            <span class="chip teal lighten-3" style="font-size:20px;">
                <?php echo htmlspecialchars(isset($ai['score']) ? $ai['score'] : 0); ?>%
            </span>

            <?php if (isset($ai['score']) && $ai['score'] >= 75): ?>
                <div style="margin-top:10px;">
                    <span class="new badge green" data-badge-caption="Bon candidat"></span>
                </div>
            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="card-panel grey lighten-4" style="margin-top:20px;">
            <span class="grey-text">
                Analyse IA non disponible
            </span>
        </div>

    <?php endif; ?>
</div>
    <!-- TABLE À DROITE -->
    <div class="col s12 m9">

       <table class="striped responsive-table">
    <tbody>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">person</i>
                Candidat(e)
            </th>
            <td>
                <?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">email</i>
                Email
            </th>
            <td>
                <?php echo htmlspecialchars($application['email']); ?>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">phone</i>
                Téléphone
            </th>
            <td>
                <?php echo htmlspecialchars($application['phone']); ?>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">work</i>
                Offre
            </th>
            <td>
                <?php echo htmlspecialchars($application['title']); ?>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">info</i>
                Statut
            </th>
            <td>
                <span class="chip 
                    <?php echo ($application['status'] === 'submitted') ? 'blue lighten-3'
                    : (($application['status'] === 'accepted') ? 'green lighten-3'
                    : (($application['status'] === 'rejected') ? 'red lighten-3'
                    : 'grey lighten-2')); ?>">
                    <?php echo htmlspecialchars($application['status']); ?>
                </span>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">event</i>
                Date de candidature
            </th>
            <td>
                <?php echo htmlspecialchars($application['applied_at']); ?>
            </td>
        </tr>

        <!-- ================= IA ================= -->
        <?php if (!empty($ai) && isset($ai['score']) && $ai['score'] !== null): ?>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">analytics</i>
               Détails score IA 
            </th>
            <td>
                

            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">psychology</i>
                Compétences
            </th>
            <td>
                <span class="chip blue lighten-3">
                    <?php echo htmlspecialchars(isset($ai['skills_score']) ? $ai['skills_score'] : 0); ?>%
                </span>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">work_history</i>
                Expérience
            </th>
            <td>
                <span class="chip orange lighten-3">
                    <?php echo htmlspecialchars(isset($ai['experience_score']) ? $ai['experience_score'] : 0); ?>%
                </span>
            </td>
        </tr>

        <tr>
            <th>
                <i class="material-icons" style="color:#0f3d91;">school</i>
                Éducation
            </th>
            <td>
                <span class="chip grey lighten-2">
                    <?php echo htmlspecialchars(isset($ai['education_score']) ? $ai['education_score'] : 0); ?>%
                </span>
            </td>
        </tr>

        <?php endif; ?>

    </tbody>
</table>

    </div>

</div>
    <?php if (!empty($success_message)) : ?>
    <div class="card-panel green lighten-4 green-text text-darken-4">
        <?= $success_message ?>
    </div>
<?php endif; ?>


    <?php
$current = $application['status'];

$steps = [
    'submitted' => 'Submitted',
    'reviewing' => 'Reviewing',
    'accepted'  => 'Accepted',
    'rejected'  => 'Rejected'
];

function isCompleted($step, $current) {
    $order = ['submitted', 'reviewing', 'accepted', 'rejected'];
    return array_search($step, $order) < array_search($current, $order);
}
?>

<div style="margin-top:20px; display:flex; gap:10px;">

    <?php if (!empty($cv)): ?>
        <a href="<?php echo htmlspecialchars($cv); ?>" target="_blank" class="btn teal">
            <i class="material-icons left">description</i>
            Voir CV
        </a>
    <?php else: ?>
        <span class="grey-text">CV non disponible</span>
    <?php endif; ?>

    <?php if (!empty($letter)): ?>
        <a href="<?php echo htmlspecialchars($letter); ?>" target="_blank" class="btn blue">
            <i class="material-icons left">article</i>
            Voir Lettre
        </a>
    <?php else: ?>
        <span class="grey-text" style="margin-left:10px;">Lettre non disponible</span>
    <?php endif; ?>

</div>
<div style="margin-top:30px; text-align:center;">

    <form method="POST" style="display:inline-block;">

        <div class="input-field" style="min-width:250px; display:inline-block;">
           <?php $current = $application['status']; ?>

            <select name="new_status" required>
                <option value="" disabled selected>Changer le statut</option>

                <?php if ($current !== 'submitted'): ?>
                    <option value="submitted">Submitted</option>
                <?php endif; ?>

                <?php if ($current !== 'reviewing'): ?>
                    <option value="reviewing">Reviewing</option>
                <?php endif; ?>

                <?php if ($current !== 'accepted'): ?>
                    <option value="accepted">Accepted</option>
                <?php endif; ?>

                <?php if ($current !== 'rejected'): ?>
                    <option value="rejected">Rejected</option>
                <?php endif; ?>
            </select>

        </div>

      <button  type="submit" class="btn" style=" background:#0f3d91;
        color:#fff;
        border-radius:6px;
        margin-left:20px;
            "
            onmouseover="this.style.background='#14b8a6'"
            onmouseout="this.style.background='#0f3d91'">
            <i class="material-icons left" style="color:#fff;">save</i>
            Mettre à jour
        </button>

    </form>

    </div>

    </div>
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


<script>
function printSection() {
    var content = document.getElementById("printSection").innerHTML;
    var originalContent = document.body.innerHTML;

    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = originalContent;

    location.reload(); // recharge la page après impression
}
</script>

<script>
function sendEmail() {

    var date = document.getElementById("interviewDate").value;
    var time = document.getElementById("interviewTime").value;

    if (!date || !time) {
        alert("Veuillez choisir la date et l'heure de l'entretien");
        return;
    }

    var formattedDate = date + " à " + time;

    var email = "<?php echo htmlspecialchars($application['email']); ?>";
    var name = "<?php echo htmlspecialchars($application['first_name']); ?>";
    var job = "<?php echo htmlspecialchars($application['title']); ?>";

    var subject = "Invitation à un entretien";

    var body = "Bonjour " + name + ",\n\n";
    body += "Nous avons le plaisir de vous inviter à un entretien pour le poste de " + job + ".\n\n";
    body += "Date de l'entretien : " + formattedDate + "\n\n";
    body += "Merci de confirmer votre disponibilité.\n\n";
    body += "Cordialement.";

    var mailtoLink = "mailto:" + email +
        "?subject=" + encodeURIComponent(subject) +
        "&body=" + encodeURIComponent(body);

    window.location.href = mailtoLink;
}
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {

    var dateElems = document.querySelectorAll('.datepicker');
    M.Datepicker.init(dateElems, {
        format: 'dd mmmm yyyy',
        autoClose: true
    });

    var timeElems = document.querySelectorAll('.timepicker');
    M.Timepicker.init(timeElems, {
        twelveHour: false,
        autoClose: true
    });

});
</script>

</body>
</html>
