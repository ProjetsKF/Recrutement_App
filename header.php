<nav style="background: linear-gradient(135deg, #0f3d91, #020617);">
    <div class="nav-wrapper container">

        <!-- Logo -->
        <a href="/Recrutement_App/recruiter/redashboard.php" class="brand-logo logo-container">
            <img src="/Recrutement_App/assets/images/LOGO-PNG-1.png" alt="Logo" style="height:50px;">
        </a>

        <!-- Partie droite -->
        <ul class="right">

            <li>
                <a href="#" class="user-info" style="color:#fff;">
                    <i class="material-icons left" style="color:#fff;">account_circle</i>
                    <?= htmlspecialchars($_SESSION['full_name']) ?>
                </a>
            </li>

            <li>
                <a href="/Recrutement_App/logout.php" style="color:#fff;">
                    <i class="material-icons">logout</i>
                </a>
            </li>

        </ul>

    </div>
</nav>