<!DOCTYPE html>
<html lang="en">

<?php
require_once 'users/config/config.php';

$notifyMessage = '';
$notifyStatus = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notify_email'])) {
    $email = trim($_POST['notify_email']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $notifyMessage = 'Please enter a valid email address.';
        $notifyStatus = 'error';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                INSERT INTO notify_waitlist (email, ip_address)
                VALUES (:email, :ip)
            ");
            $stmt->execute([
                ':email' => strtolower($email),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
            $notifyMessage = 'Thank you! You are officially on the early access list.';
            $notifyStatus = 'success';
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $notifyMessage = 'This email is already saved in the notify list.';
                $notifyStatus = 'error';
            } else {
                error_log('Notify waitlist insert error: ' . $e->getMessage());
                $notifyMessage = 'We could not save your email right now. Please try again soon.';
                $notifyStatus = 'error';
            }
        }
    }
}
?>

<head>
<style>
    .coming-soon-hero {
        position: relative;
        padding: 140px 0 110px;
        background: radial-gradient(circle at top left, #fdf4c4, #f5b914);
        overflow: hidden;
    }
    .coming-soon-hero::after {
        content: "";
        position: absolute;
        inset: 0;
        background-image: url('images/background/pattern-3.png');
        opacity: 0.18;
        pointer-events: none;
    }
    .coming-soon-content {
        position: relative;
        z-index: 2;
        max-width: 760px;
    }
    .coming-soon-content h1 {
        font-size: 52px;
        font-weight: 800;
        color: #1f1f1f;
        line-height: 1.2;
    }
    .coming-soon-content p {
        font-size: 18px;
        color: #4b4b4b;
        margin-top: 18px;
        max-width: 620px;
    }
    .team-pill {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        background: rgba(255,255,255,0.8);
        border-radius: 999px;
        padding: 10px 22px;
        font-weight: 600;
        color: #cd8700;
        margin-bottom: 30px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    }
    .notify-card {
        background: #fff;
        border-radius: 18px;
        padding: 22px;
        box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        margin-top: 25px;
        max-width: 420px;
    }
    .notify-card h4 {
        margin-bottom: 12px;
        font-weight: 700;
    }
    .notify-card form {
        display: flex;
        gap: 12px;
    }
    .notify-card input {
        flex: 1;
        border: 1px solid #f8cc65;
        border-radius: 999px;
        padding: 12px 18px;
    }
    .notify-card button {
        border: none;
        border-radius: 999px;
        background: #f6a700;
        color: #fff;
        font-weight: 600;
        padding: 12px 22px;
    }
    .contact-cards {
        padding: 80px 0;
        background: #fffaf0;
    }
    .contact-card {
        background: #fff;
        border-radius: 18px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        transition: transform .3s ease;
        height: 100%;
    }
    .contact-card:hover {
        transform: translateY(-6px);
    }
    .contact-card h5 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .contact-card span {
        display: inline-block;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: #b47400;
        margin-bottom: 18px;
    }
    .contact-card a {
        color: #f58b00;
        font-weight: 600;
    }
    .timeline-section {
        padding: 90px 0;
    }
    .timeline-box {
        background: #101828;
        border-radius: 20px;
        padding: 36px 40px;
        color: #fff;
    }
    .timeline-steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
        margin-top: 24px;
    }
    .timeline-item {
        background: rgba(255,255,255,0.08);
        border-radius: 16px;
        padding: 18px;
    }
    .timeline-item h6 {
        text-transform: uppercase;
        letter-spacing: 0.18em;
        color: #fbbf24;
        font-size: 12px;
    }
    .timeline-item p {
        margin: 8px 0 0;
        color: #e2e8f0;
        font-size: 14px;
    }
    .support-cta {
        padding: 80px 0 120px;
    }
    .support-cta .cta-block {
        background: linear-gradient(135deg, #f59e0b, #f97316);
        border-radius: 24px;
        padding: 50px;
        color: #fff;
        text-align: center;
        box-shadow: 0 15px 35px rgba(244,114,33,0.4);
    }
    .support-cta .cta-block h3 {
        font-size: 32px;
        font-weight: 800;
    }
    .support-cta .cta-links {
        margin-top: 25px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        font-size: 16px;
    }
    .support-cta .cta-links a {
        color: #111;
        font-weight: 700;
        background: rgba(255,255,255,0.9);
        border-radius: 999px;
        padding: 10px 20px;
        display: inline-flex;
        justify-content: center;
        gap: 8px;
    }
    .notify-popup {
        position: fixed;
        inset: 0;
        background: rgba(15,15,15,0.65);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 5000;
    }
    .notify-popup.active {
        display: flex;
    }
    .notify-popup .popup-card {
        background: #fff;
        border-radius: 18px;
        padding: 32px;
        width: calc(100% - 40px);
        max-width: 420px;
        text-align: center;
        box-shadow: 0 25px 60px rgba(0,0,0,0.25);
        animation: popupFade 0.3s ease;
    }
    .popup-card.success h4 { color: #16a34a; }
    .popup-card.error h4 { color: #dc2626; }
    .popup-card button {
        margin-top: 18px;
        border: none;
        border-radius: 999px;
        background: #f59e0b;
        color: #fff;
        font-weight: 600;
        padding: 10px 22px;
        cursor: pointer;
    }
    @keyframes popupFade {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    /* .main-header.header-style-one {
        position: relative;
        z-index: 1000;
        background: #ffffff;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }
    .main-header.header-style-one .header-upper {
        background: #ffffff !important;
    }
    .main-header .main-menu .navigation > li > a {
        color: #111 !important;
    } */
    @media (max-width: 991px) {
        .coming-soon-content h1 {
            font-size: 38px;
        }
        .notify-card {
            max-width: 100%;
        }
        .notify-card form {
            flex-direction: column;
        }
    }
</style>
<?php 
include 'includes/header.php';
?>
<title>Join Alpha Planet Bridge &mdash; General System Launching Soon</title>

</head>

<body>

<div class="page-wrapper">
    <!-- Preloader -->

    <!-- Main Header -->
    <?php include 'includes/menu_nav.php'; ?>
    <!-- End Main Header -->

    <!--Search Popup-->
    <div id="search-popup" class="search-popup">
        <div class="close-search theme-btn"><span class="flaticon-targeting-cross"></span></div>
        <div class="popup-inner">
            <div class="overlay-layer"></div>
            <div class="search-form">
                <form method="post" action="#">
                    <div class="form-group">
                        <fieldset>
                            <input type="search" class="form-control" name="search-input" value="" placeholder="Search Here" required >
                            <input type="submit" value="Search Now!" class="theme-btn">
                        </fieldset>
                    </div>
                </form>
                
                <br>
                <h3>Recent Search Keywords</h3>
                <ul class="recent-searches">
                    <li><a href="#">Finance</a></li>
                    <li><a href="#">Idea</a></li>
                    <li><a href="#">Service</a></li>
                    <li><a href="#">Growth</a></li>
                    <li><a href="#">Plan</a></li>
                </ul>
            
            </div>
            
        </div>
    </div>

    <!-- Hidden Navigation Bar -->
    <section class="hidden-bar right-align">
        
        <div class="hidden-bar-closer">
            <button><span class="flaticon-letter-x"></span></button>
        </div>
        
        <div class="hidden-bar-wrapper">
            
            <div class="logo">
                <a href="index.php"><img src="images/logo.png" alt="" /></a>
            </div>
            <div class="content-box">
                <h3>Contact Us</h3>
                <div class="text">We are launching a new contact hub very soon. Meanwhile, connect with our team at <a href="mailto:contact@alphaplanetbridge.com">contact@alphaplanetbridge.com</a>.</div>
                <a href="mailto:contact@alphaplanetbridge.com" class="theme-btn btn-style-one"><span class="txt">Email Alpha Planet Bridge</span></a>
            </div>
            <div class="contact-info">
                <h4>Need Help?</h4>
                <ul>
                    <li>+234 810 792 0636</li>
                    <li>support@alphaplanetbridge.com</li>
                </ul>
            </div>
        </div> 

    </section>
    <!-- End Hidden Bar -->

    <!-- Coming Soon Hero -->
    <section class="coming-soon-hero">
        <div class="auto-container">
            <div class="coming-soon-content">
                <span class="team-pill"><i class="flaticon-rocket"></i> Alpha Wealth System in Final Testing</span>
                <h1>Join Alpha &amp; Unlock Wealth<br>The new account hub drops shortly</h1>
                <p>We are putting the finishing touches on the unified system that manages every Alpha Planet Bridge member account, commissions, and packages. While engineers certify the launch, use the channels below to reserve your spot and get early guidance from our core teams.</p>
                
                <div class="notify-card">
                    <h4>Get on the early wealth list</h4>
                    <p style="margin-bottom:16px;">Drop your best email and we’ll ping you as soon as the system is live, along with the exact onboarding steps.</p>
                    <form method="post" action="">
                        <input type="email" name="notify_email" placeholder="Your best email" required>
                        <button type="submit">Notify me</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Interim Contact Options -->
 

    <!-- Timeline -->
    <section class="timeline-section">
        <div class="auto-container">
            <div class="timeline-box">
                <h3 style="margin:0;">General System Launch Roadmap</h3>
                <p style="opacity:0.8;margin-top:8px;">Milestones we are closing out before you receive the brand-new wealth dashboard.</p>
                <div class="timeline-steps">
                    <div class="timeline-item">
                        <h6>Stage 01</h6>
                        <p>Unified account core finished and now synchronizing wallets, points, and alpha keys.</p>
                    </div>
                    <div class="timeline-item">
                        <h6>Stage 02</h6>
                        <p>Automation rules for referrals, commissions, and onboarding scripts in QA.</p>
                    </div>
                    <div class="timeline-item">
                        <h6>Stage 03</h6>
                        <p>Member dashboard UI polish, wealth tracker, and mobile optimizations.</p>
                    </div>
                    <div class="timeline-item">
                        <h6>Stage 04</h6>
                        <p>Live switch flipped. Early waitlist members onboarded first, then general roll-out.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="support-cta">
        <div class="auto-container">
            <div class="cta-block">
                <h3>Need Alpha access right now?</h3>
                <p style="margin:14px 0 0;font-size:16px;">Ping any of these and we’ll personally walk you through the pre-launch enrollment.</p>
                <div class="cta-links">
                    <a href="mailto:contact@alphaplanetbridge.com"><i class="flaticon-email"></i> contact@alphaplanetbridge.com</a>
                    <a href="tel:+2348107920636"><i class="flaticon-phone-call"></i> +234 810 792 0636</a>
                    <a href="https://wa.me/2348107920636" target="_blank"><i class="flaticon-whatsapp"></i> WhatsApp Support Desk</a>
                </div>
            </div>
        </div>
    </section>

<?php include 'includes/footer.php'; ?>

</div>

<?php if (!empty($notifyMessage)): ?>
<div class="notify-popup active" id="notifyPopup">
    <div class="popup-card <?php echo $notifyStatus === 'success' ? 'success' : 'error'; ?>">
        <h4><?php echo $notifyStatus === 'success' ? 'Awesome!' : 'Heads Up'; ?></h4>
        <p><?php echo htmlspecialchars($notifyMessage); ?></p>
        <button type="button" onclick="document.getElementById('notifyPopup').classList.remove('active');">Close</button>
    </div>
</div>
<?php endif; ?>

<script src="js/jquery.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery-ui.js"></script>
<script src="js/jquery.fancybox.js"></script>
<script src="js/owl.js"></script>
<script src="js/scrollbar.js"></script>
<script src="js/validate.js"></script>
<script src="js/appear.js"></script>
<script src="js/wow.js"></script>
<script src="js/element-in-view.js"></script>
<script src="js/custom-script.js"></script>

<!--Google Map-->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBHJe2MPH8B-gLzZu5QI0Alc73nvkLuuqQ"></script>
<script src="js/map-script.js"></script>
</body>
</html>

