<?php
session_start();
require_once '../config/database.php';

/* Accès réservé ADMIN */
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header('Location: login.php');
    exit;
}
/*
 + Affichage de toutes les offres 
*/
$sql = "SELECT 
            jo.id,
            jo.title,
            jo.contract_type,
            jo.location,
            jo.published_date,
            jo.expiration_date,
            (
                SELECT COUNT(*) 
                FROM job_applications ja
                INNER JOIN candidates c ON c.id = ja.candidate_id
                WHERE ja.job_offer_id = jo.id                  
            ) AS already_applied,
            (
                SELECT COUNT(*) 
                FROM job_applications ja
                INNER JOIN candidates c ON c.id = ja.candidate_id
                WHERE jo.expiration_date <= CURDATE()                 
            ) AS Expire
        FROM job_offers jo
        WHERE jo.status = 'active' 
        ORDER BY jo.published_date DESC";

$sqlExp = "SELECT expiration_date FROM job_offers where expiration_date <= CURDATE()";

$sqlEnc = "SELECT expiration_date FROM job_offers where expiration_date >= CURDATE()";

$sqlCand = "SELECT *FROM job_applications";

$sqlDem = "SELECT *from candidates";

$sqlRecr = "SELECT * FROM job_offers group by user_id";

$stmt = $pdo->prepare($sql);
$stmt1 = $pdo->prepare($sqlExp);
$stmt2 = $pdo->prepare($sqlEnc);
$stmt3 = $pdo->prepare($sqlCand);
$stmt4 = $pdo->prepare($sqlDem);
$stmt5 = $pdo->prepare($sqlRecr);

$stmt->execute([
    ':user_id' => $_SESSION['user_id']
]);

$stmt1->execute([]);
$stmt2->execute([]);
$stmt3->execute([]);
$stmt4->execute([]);
$stmt5->execute([]);

$offers = $stmt->fetchAll();
$exp=$stmt1->fetchAll();
$enc=$stmt2->fetchAll();
$sqlCand=$stmt3->fetchAll();
$sqlDem=$stmt4->fetchAll();
$sqlRecr=$stmt5->fetchAll();
$compteur=0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="../assets/images/mon_logo.ico" type="image">

         

    <script src="../assets/chart-master/Chart.js"></script>






</head>
<body>
<?php include '../headerRec.php'; ?>




<div class="container" style="margin-top:40px;background:#f1f5f9;padding:30px;border-radius:10px;">
    <h4>Statistiques d'offres</h4>
     <div class="row">

        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">

                    <div class="col-sm-6 col-xs-6 goleft center">
                        <div class="custom-bar-chart"  >
                              
                            <div class="row ">
                                <div class="grey-panel pn donut-chart">
                                    <div class="grey-header">
                                      <canvas id="serverstatus01" height="220" width="220"></canvas> 
                                      <script>
                                        
                                          var doughnutData = [{
                                            
                                              value: <?= count($offers)  ?>,
                                              color: "#FF6B6B"
                                          },
                                            {
                                                value: <?= count($exp) ?>,    
                                                color: "yellow"
                                            },
                                            {
                                                value: <?= count($enc) ?>,
                                                color: "gray"
                                            }
                                          ];
                                          var myDoughnut = new Chart(document.getElementById("serverstatus01").getContext("2d")).Doughnut(doughnutData);    
                                      </script>
                                      
                                        <div class="row">
                                            <div class="col-sm-6 col-xs-6 goleft">
                                              <br>Rouge : <?= count($offers)  ?>  (Nombre d'offres publiées)</br>
                                              <br>Jaune : <?= count($exp) ?> (Nombre d'offres expirées)</br>
                                              <br>Gris : <?= count($enc) ?> (Nombre d'offres en cours)</br>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>


        <div class="col s12 m6">
            <div class="card">
                <div class="card-content">
                    

                    <div class="col-sm-6 col-xs-6 goleft center">
                        <div class="custom-bar-chart"  >
                                  
                            <div class="row ">
                                <div class="grey-panel pn donut-chart">
                                    <div class="grey-header">
                                            
                                              <canvas id="serverstatus02" height="220" width="220"></canvas>
                                              
                                              <script> 
                                                  var doughnutData1 = [
                                                    {
                                                        value: <?= count($sqlDem) ?>,    
                                                        color: "black"
                                                    },
                                                    {
                                                    
                                                      value: <?= count($sqlCand)  ?>,
                                                      color: "turquoise"
                                                    },
                                                    {
                                                        value: <?= count($sqlRecr) ?>,
                                                        color: "blue"
                                                    }
                                                  ];
                                                  var myDoughnut1 = new Chart(document.getElementById("serverstatus02").getContext("2d")).Doughnut(doughnutData1);
                                              </script> 
                                            <div class="row">
                                                <div class="col-sm-6 col-xs-6 goleft">
                                                  <br>Turquoise : <?= count($sqlCand)  ?>  (Nombre des candidatures)</br>
                                                  <br>Noire : <?= count($sqlDem) ?> (Nombre des demandeurs)</br>
                                                  <br>Bleu : <?= count($sqlRecr) ?> (Nombre des recruteurs)</br>
                                                </div> 
                                            </div>
                                    </div> 
                                </div>
                            </div>
                        </div>
                    </div>
                   
                </div>
            </div>
        </div>


        <div class="col s12 m12 ">
            <div class="card ">
                <div class="card-content center">

                    <div class="panel terques-chart">
                      <div class="panel-body">
                        <div class="chart">
                        
                          <br>
                          <div class="sparkline" data-type="line" data-resize="true" data-height="75" data-width="90%" data-line-width="1" data-line-color="black" data-spot-color="black" data-fill-color="" data-highlight-line-color="Turquoise" data-spot-radius="4" data-data="[<?= count($sqlCand)  ?>,<?= count($sqlDem) ?>,<?= count($sqlRecr) ?>]"></div>
                        </div>
                      </div>
                    </div>

                                            <div class="row">
                                                <div class="col-sm-6 col-xs-6 goleft">
                                                  <br>Nombre des candidatures : <?= count($sqlCand)  ?> </br>
                                                  <br>Nombre des demandeurs : <?= count($sqlDem) ?> </br>
                                                  <br>Nombre des recruteurs : <?= count($sqlRecr) ?> </br>
                                                </div> 
                                            </div>

                </div>
            </div>
        </div>
        

            <?php if (count($offers) > 0) : ?>

                <table class="highlight responsive-table">
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Titre</th>
                            <th>Contrat</th>
                            <th>Lieu</th>
                            <th>Publié le</th>
                            <th>Expiration</th>
                            <th>Candidatures</th>
                            <th>Voir détails</th>
                        </tr>
                    </thead>
                    <tbody>
            <?php foreach ($offers as $offer) : $compteur++; ?>

            <tr>
                <td><?= htmlspecialchars($compteur) ?></td>
                <td><?= htmlspecialchars($offer['title']) ?></td>
                <td><?= htmlspecialchars($offer['contract_type']) ?></td>
                <td><?= htmlspecialchars($offer['location']) ?></td>
                <td><?= htmlspecialchars($offer['published_date']) ?></td>
                <td><?= htmlspecialchars($offer['expiration_date']) ?></td>
                <td><?= htmlspecialchars($offer['already_applied']) ?></td>
                <td>
    <?php if ((int)$offer['already_applied'] > 0 && ((int)$offer['Expire'] == 0)) : ?>
        <!-- EN COURS (BLEU FONCÉ) -->
        <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>"
           class="btn-small"
           style="background:#0f3d91;color:#fff;border-radius:6px;">
            En cours
        </a>

    <?php elseif ((int)$offer['Expire'] > 0 && (int)$offer['already_applied'] > 0) : ?>
        <!-- EXPIRE (BLEU CLAIR) -->
        <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>"
           class="btn-small"
           style="background:#3b82f6;color:#fff;border-radius:6px;">
            Expiré
        </a>

    <?php else : ?>
        <!-- EN COURS (BLEU FONCÉ + HOVER) -->
        <a href="detailsOffre.php?tit=<?= htmlspecialchars($offer['title']) ?>"
           class="btn-small"
           style="background:#0f3d91;color:#fff;border-radius:6px;"
           onclick="return confirm('Voulez-vous vraiment activer cette offre ?');"
           onmouseover="this.style.background='#14b8a6'"
           onmouseout="this.style.background='#0f3d91'">
            En cours
        </a>

    <?php endif; ?>
</td>
            </tr>
        <?php endforeach; ?>
        </tbody>

                </table>

            <?php else : ?>

                <div class="card-panel yellow lighten-4">
                    <span class="yellow-text text-darken-4">
                        <i class="material-icons left">info</i>
                        Aucune offre disponible pour le moment.
                    </span>
                </div>

            <?php endif; ?>

    </div>
</div>



<br><br>
    <?php include '../footer.php'; ?>
</div>

 <script src="../Content/lib/jquery/jquery.min.js"></script>

  <script src="../Content/lib/bootstrap/js/bootstrap.min.js"></script>
  <script class="include" type="text/javascript" src="../Content/lib/jquery.dcjqaccordion.2.7.js"></script>
  <script src="../Content/lib/jquery.scrollTo.min.js"></script>
  <script src="../Content/lib/jquery.nicescroll.js" type="text/javascript"></script>
  <script src="../Content/lib/jquery.sparkline.js"></script>

      <script src="../Content/lib/common-scripts.js"></script>
  <script type="text/javascript" src="../Content/lib/gritter/js/jquery.gritter.js"></script>
  <script type="text/javascript" src="../Content/lib/gritter-conf.js"></script>

    <script src="../assets/chart-master/sparkline-chart.js"></script>
    <script src="../Content/lib/jquery.sparkline.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>
</body>
</html>
