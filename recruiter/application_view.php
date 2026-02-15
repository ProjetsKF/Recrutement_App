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
    header('Location: applicants.php');
    exit;
}

$application_id = (int) $_GET['id'];

/* Récupérer les détails de la candidature */
$sql = "SELECT 
            ja.id,
            ja.status,
            ja.applied_at,
            c.first_name,
            c.last_name,
            c.phone,
            jo.title,
            jo.user_id
        FROM job_applications AS ja
        INNER JOIN candidates AS c 
            ON ja.candidate_id = c.id
        INNER JOIN job_offers AS jo 
            ON ja.job_offer_id = jo.id
        WHERE ja.id = :application_id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':application_id' => $application_id
]);

$application = $stmt->fetch(PDO::FETCH_ASSOC);

/* Vérifier que la candidature existe */
if (!$application) {
    header('Location: applicants.php');
    exit;
}

/* Vérifier que la candidature appartient au recruteur connecté */
if ($application['user_id'] != $_SESSION['user_id']) {
    header('Location: applicants.php');
    exit;
}

$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {

    $new_status = $_POST['new_status'];

    $update = $pdo->prepare("
        UPDATE job_applications
        SET status = :status, modified = NOW()
        WHERE id = :id
    ");

    $update->execute([
        ':status' => $new_status,
        ':id'     => $application_id
    ]);

    $success_message = "Statut mis à jour avec succès.";
    
    $application['status'] = $new_status;
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail Candidature</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" href="assets/images/mon_logo.ico" type="image/x-icon">
</head>
<body>

<nav class="teal">
    <div class="nav-wrapper container">
        <a href="applicants.php" class="brand-logo">Retour</a>
    </div>
</nav>

<div class="container" style="margin-top:40px;">

    <h4>Détail de la candidature</h4>

    <div class="card-content" style="font-size: 1.4em;">


    <table class="striped responsive-table">

        <tbody>
            <tr>
                <th>
                    <i class="material-icons teal-text">person</i>
                    Candidat
                </th>
                <td>
                    <?= htmlspecialchars($application['first_name'] . ' ' . $application['last_name']) ?>
                </td>
            </tr>

            <tr>
                <th>
                    <i class="material-icons teal-text">phone</i>
                    Téléphone
                </th>
                <td>
                    <?= htmlspecialchars($application['phone']) ?>
                </td>
            </tr>

            <tr>
                <th>
                    <i class="material-icons teal-text">work</i>
                    Offre
                </th>
                <td>
                    <?= htmlspecialchars($application['title']) ?>
                </td>
            </tr>

            <tr>
                <th>
                    <i class="material-icons teal-text">info</i>
                    Statut
                </th>
                <td>
                    <span class="chip 
                        <?= $application['status'] === 'submitted' ? 'blue lighten-3'
                        : ($application['status'] === 'accepted' ? 'green lighten-3'
                        : ($application['status'] === 'rejected' ? 'red lighten-3'
                        : 'grey lighten-2')) ?>">
                        <?= htmlspecialchars($application['status']) ?>
                    </span>
                </td>
            </tr>

            <tr>
                <th>
                    <i class="material-icons teal-text">event</i>
                    Date de candidature
                </th>
                <td>
                    <?= htmlspecialchars($application['applied_at']) ?>
                </td>
            </tr>
        </tbody>

    </table>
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

        <button type="submit" class="btn teal" style="margin-left:20px;">
            <i class="material-icons left">save</i>
            Mettre à jour
        </button>

    </form>

</div>



</div>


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
