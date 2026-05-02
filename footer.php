<footer style="background: linear-gradient(135deg, #0f3d91, #020617);">

    <style>
        .footer-container {
            width: 90%;
            margin: auto;
        }

        .footer-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .footer-col {
            width: 18%;
            min-width: 180px;
            margin-bottom: 20px;
        }

        /* 🔵 Couleur logo */
        .footer-col h5,
        .footer-col h6 {
            color: #0ea5e9;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .footer-col a {
            color: #cbd5f5;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            transition: 0.3s;
        }

        /* 🔵 Hover bleu clair */
        .footer-col a:hover {
            color: #14b8a6;
        }

        .footer-desc {
            font-size: 0.9rem;
            color: #94a3b8;
        }

        .footer-bottom {
            border-top: 1px solid #1e293b;
            margin-top: 20px;
            padding-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        /* 🔵 ICONES CONTACT */
        .footer-contact i {
            margin-right: 8px;
            color: #0ea5e9;
        }

        /* 🔵 ICONES SOCIALES */
        .social-icons a {
            width: 35px;
            height: 35px;
            background: #0f3d91;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            text-decoration: none;
            transition: 0.3s;
        }

        .social-icons i {
            color: #fff;
            font-size: 16px;
        }

        /* 🔴 Hover rouge (logo) */
        .social-icons a:hover {
            background: #8b0c0c;
        }
        footer,
            footer p,
            footer span,
            footer a,
            footer li,
            footer h5,
            footer h6 {
                color: #e5e7eb !important;
            }
            footer a {
                color: #cbd5f5 !important;
            }

            footer a:hover {
                color: #14b8a6 !important;
            }
            .footer-contact i {
                color: #0ea5e9 !important;
            }
    </style>

    <div class="footer-container">

        <div class="footer-row">

            <!-- LOGO -->
            <div class="footer-col">
                <br>
                <img src="/Recrutement_App/assets/images/logo_gris.png"
                     alt="Logo"
                     style="height:60px; width:auto;">

                <p class="footer-desc" style="margin-top:10px;">
                    Plateforme intelligente de gestion de recrutement moderne et automatisée.
                </p>
            </div>

            <!-- LIENS UTILES -->
            <div class="footer-col">
    <h6 style="font-size:1.2rem;font-weight:600;position:relative;padding-bottom:5px;">
        Liens utiles
        <span style="position:absolute;left:0;bottom:0;width:40px;height:3px;background:#b91c1c;"></span>
    </h6>
    <a href="#">Conditions d'utilisation</a>
    <a href="#">Politique de confidentialité</a>
    <a href="#">Termes de paiement</a>
</div>

<!-- LIENS RAPIDES -->
<div class="footer-col">
    <h6 style="font-size:1.2rem;font-weight:600;position:relative;padding-bottom:5px;">
        Liens rapides
        <span style="position:absolute;left:0;bottom:0;width:40px;height:3px;background:#b91c1c;"></span>
    </h6>
    <a href="#">À propos</a>
    <a href="#">Mentions légales</a>
</div>

<!-- RESSOURCES -->
<div class="footer-col">
    <h6 style="font-size:1.2rem;font-weight:600;position:relative;padding-bottom:5px;">
        Ressources
        <span style="position:absolute;left:0;bottom:0;width:40px;height:3px;background:#b91c1c;"></span>
    </h6>
    <a href="#">FAQ</a>
    <a href="#">Aide</a>
</div>
            <!-- CONTACT -->
            <div class="footer-col footer-contact">
                <h6 style="font-size:1.2rem;font-weight:600;position:relative;padding-bottom:5px;">
        Contacts
        <span style="position:absolute;left:0;bottom:0;width:40px;height:3px;background:#b91c1c;"></span>
    </h6>

                <p style="display:flex; align-items:center;">
                    <i class="material-icons">location_on</i>
                    Kolwezi, RD Congo
                </p>

                <p style="display:flex; align-items:center;">
                    <i class="material-icons">phone</i>
                    +243 821 222 509
                </p>

                <p style="display:flex; align-items:center;">
                    <i class="material-icons">email</i>
                    contact@pfgassureservices.com
                </p>
            </div>

        </div>

        <!-- BAS -->
        <div class="footer-bottom">
            <p style="margin:0;">
                © <?php echo date('Y'); ?> PFG ASSURE SERVICES. Tous droits réservés.
            </p>

            <div class="social-icons" style="display:flex; gap:12px;">
                <a href="#"><i class="fab fa-whatsapp"></i></a>
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>

    </div>

</footer>