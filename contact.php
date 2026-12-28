<?php
require_once 'users/config/config.php'; // getDB(), session
require_once 'includes/contact_messages.php';

if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(16));
}

$contactError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_csrf'])) {
    if (!is_string($_POST['contact_csrf']) || !hash_equals($_SESSION['contact_csrf'], $_POST['contact_csrf'])) {
        $contactError = 'Your session expired. Please send the message again.';
    } else {
        try {
            // "website" is hidden from people; only bots fill it in, so their message is dropped
            $contactError = empty($_POST['website'])
                ? (string)contactSaveMessage(getDB(), $_POST, $_SERVER['REMOTE_ADDR'] ?? '')
                : '';
        } catch (Throwable $e) {
            error_log('Contact form: ' . $e->getMessage());
            $contactError = 'We could not send your message right now. Please try again later.';
        }
        if ($contactError === '') {
            $_SESSION['contact_sent'] = true;
            header('Location: contact.php#contact-form-box');
            exit;
        }
    }
}
$contactSent = $contactError === '' && !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);
$old = fn($key) => htmlspecialchars(is_string($_POST[$key] ?? null) ? $_POST[$key] : '', ENT_QUOTES, 'UTF-8');
$oldTopic = is_string($_POST['service'] ?? null) ? $_POST['service'] : 'membership';
?>
<!DOCTYPE html>
<html lang="en">

<head>
<?php 
include 'includes/header.php';
?>
<title>Contact Us</title>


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
        
        <!-- Hidden Bar Wrapper -->
        <div class="hidden-bar-wrapper">
            
            <div class="logo">
                <a href="index.html"><img src="images/logo.png" alt="" /></a>
            </div>
            <div class="content-box">
                <h3>About Alpha Planet Bridge</h3>
                <div class="text">We empower entrepreneurs through training, networking, investments, and quality products across regions.</div>
                <a href="about.php" class="theme-btn btn-style-two"><div class="btn-title">Learn More</div></a>
            </div>
            <div class="contact-info">
                <h2>Contact Info</h2>
                <ul class="list-style-two">
                    <li><span class="icon fa fa-map-marker-alt"></span> Address: To be updated</li>
                    <li><span class="icon fa fa-phone-alt"></span><a href="tel:#">Phone: To be updated</a></li>
                    <li><span class="icon fa fa-envelope-open"></span> <a href="mailto:contact@alphaplanetbridge.com">contact@alphaplanetbridge.com</a></li>
                    <li><span class="icon fa fa-clock"></span>Week Days: 09.00 to 18.00 Sunday: Closed</li>
                </ul>
            </div>
        </div><!-- / Hidden Bar Wrapper -->
         
    </section>
    <!-- End / Hidden Bar -->


    <!-- Banner Section -->
    <section class="page-banner">
        <div class="image-layer" style="background-image:url(images/background/banner-image-1.jpg);"></div>

        <div class="banner-inner">
            <div class="faded-text light"><div class="f-text"><span>contact</span></div></div>
            <div class="auto-container">
                <div class="inner-container clearfix">
                    <h1>contact us</h1>
                    <div class="page-nav">
                        <ul class="bread-crumb clearfix">
                            <li><a href="index.html">Home</a></li>
                            <li class="active">contact</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--End Banner Section -->

    <!--Contact Section-->
    <section class="contact-section">
        <div class="auto-container">

            <div class="row clearfix">

                <div class="form-column col-lg-6 col-md-12">
                    <div class="inner">
                        <div class="sec-title left-aligned">
                            <div class="sub-title">get in touch</div>
                            <h2>send us a message</h2>
                        </div>
                        <div class="form-box">
                            <div class="default-form contact-form" id="contact-form-box" style="scroll-margin-top: 130px;">
                                <?php if ($contactSent): ?>
                                    <div class="alert alert-success" role="status">Thank you! We received your message and will reply soon.</div>
                                <?php elseif ($contactError): ?>
                                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($contactError); ?></div>
                                <?php endif; ?>
                                <form method="post" action="contact.php#contact-form-box" id="contact-form" novalidate="novalidate">
                                    <input type="hidden" name="contact_csrf" value="<?php echo $_SESSION['contact_csrf']; ?>">
                                    <div style="position: absolute; left: -9999px;" aria-hidden="true">
                                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                                    </div>
                                    <div class="service-select clearfix">
                                        <?php foreach (CONTACT_TOPICS as $value => $label): ?>
                                        <div class="radio-block">
                                            <input type="radio" name="service" id="topic-<?php echo $value; ?>" value="<?php echo $value; ?>" <?php echo $oldTopic === $value ? 'checked' : ''; ?>>
                                            <label for="topic-<?php echo $value; ?>"><?php echo $label; ?></label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>                       
                                    <div class="form-group">
                                        <div class="field-inner">
                                            <input type="text" name="username" placeholder="Enter your name" maxlength="150" required="" value="<?php echo $old('username'); ?>">
                                            <div class="field-icon"><span class="flaticon-people"></span></div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="field-inner">
                                            <input type="email" name="email" placeholder="Enter your email" maxlength="190" required="" value="<?php echo $old('email'); ?>">
                                            <div class="field-icon"><span class="flaticon-envelope"></span></div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="field-inner">
                                            <input type="tel" name="phone" placeholder="Enter your phone (optional)" maxlength="30" value="<?php echo $old('phone'); ?>">
                                            <div class="field-icon"><span class="fa fa-phone-alt"></span></div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <div class="field-inner">
                                            <textarea name="message" placeholder="Type your message" maxlength="5000" required=""><?php echo $old('message'); ?></textarea>
                                            <div class="field-icon"><span class="flaticon-edit"></span></div>
                                        </div>
                                    </div>
            
                                    <div class="form-group">
                                        <div class="btn-box">
                                            <button type="submit" class="theme-btn btn-style-two"><span class="btn-title">Submit Now</span></button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="map-column col-lg-6 col-md-12">
                    <div class="inner">
                        <!--Map Box-->
                        <div class="map-box">
                            <div class="map-canvas"
                                data-zoom="12"
                                data-lat="-37.817085"
                                data-lng="144.955631"
                                data-type="roadmap"
                                data-hue="#ffc400"
                                data-title="Singapore"
                                data-icon-path="images/icons/map-marker.png"
                                data-content="Singapore VIC 3000, USA<br><a href='mailto:info@youremail.com'>info@youremail.com</a>">
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!--Call To Section-->
    <section class="call-to-section">
        <div class="bubble-dotted">
            <span class="dotted dotted-1"></span>
            <span class="dotted dotted-2"></span>
            <span class="dotted dotted-3"></span>
            <span class="dotted dotted-4"></span>
            <span class="dotted dotted-5"></span>
            <span class="dotted dotted-6"></span>
            <span class="dotted dotted-7"></span>
            <span class="dotted dotted-8"></span>
            <span class="dotted dotted-9"></span>
            <span class="dotted dotted-10"></span>
        </div>
        <div class="auto-container">
            <div class="content">
                <div class="sub-title">Learn about Alpha Planet Bridge</div>
                <h2>Partner with Alpha for growth</h2>
                <div class="link-box">
                    <a href="about.php" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon flaticon-briefcase"></span> About us</span></a>
                    <a href="mailto:contact@alphaplanetbridge.com" class="theme-btn btn-style-one"><span class="btn-title">Email us</span></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Footer -->
    <?php
    include 'includes/footer.php';
    ?>
</div>
<!--End pagewrapper-->

<!--Scroll to top-->
<div class="scroll-to-top scroll-to-target" data-target="html"><span class="flaticon-up-arrow"></span></div>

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