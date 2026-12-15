<!DOCTYPE html>
<html lang="en">

<head>
<?php include 'includes/header.php'; 
require_once 'users/config/config.php';

// Function to normalize image paths from database
function normalizeImagePath($path) {
    if (empty($path)) {
        return '';
    }
    
    // If path starts with "uploads/", it's from super folder, prepend "super/"
    if (strpos($path, 'uploads/') === 0) {
        return 'super/' . $path;
    }
    
    // If path doesn't start with "http://" or "https://", return as is
    // (assuming it's a relative path from root)
    return $path;
}

$page_title = "About Alpha Planet Bridge | Building a Future of Financial Growth";
$page_description = "Learn how Alpha Planet Bridge empowers communities through education, business collaboration, and investment opportunities.";

// Fetch recent blog posts for news section
$recentBlogPosts = [];
try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, title, excerpt, content, featured_image, category, author_name, created_at, views
        FROM blog_post 
        WHERE status = 'published' 
        ORDER BY created_at DESC 
        LIMIT 6
    ");
    $stmt->execute();
    $recentBlogPosts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("About page blog posts error: " . $e->getMessage());
    $recentBlogPosts = [];
}

include 'includes/header.php';
?>
</head>

<body>

<div class="page-wrapper">
    <!-- Preloader -->
    <div class="preloader"><div class="spinner"><div class="inner"><div class="disc"></div><div class="disc"></div><div class="disc"></div></div></div></div>

    <!-- Main Header -->
    <header class="main-header header-style-one">

        <!-- Header Upper -->
       <?php 
       include 'includes/menu_nav.php';
       ?>
        <!--End Header Upper-->

        <!-- Mobile Menu  -->
        <div class="mobile-menu">
            <div class="menu-backdrop"></div>
            <div class="close-btn"><span class="icon flaticon-targeting-cross"></span></div>
            
            <nav class="menu-box">
                <div class="nav-logo"><a href="index.html"><img src="images/logo.png" alt="" title=""></a></div>
                <div class="menu-outer"><!--Here Menu Will Come Automatically Via Javascript / Same Menu as in Header--></div>
				<!--Social Links-->
				<div class="social-links">
					<ul class="clearfix">
						<li><a href="#"><span class="fab fa-twitter"></span></a></li>
						<li><a href="#"><span class="fab fa-facebook-square"></span></a></li>
						<li><a href="#"><span class="fab fa-pinterest-p"></span></a></li>
						<li><a href="#"><span class="fab fa-instagram"></span></a></li>
						<li><a href="#"><span class="fab fa-youtube"></span></a></li>
					</ul>
                </div>
            </nav>
        </div><!-- End Mobile Menu -->
    </header>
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
                <h3>Get In Touch</h3>
                <div class="text">We must explain to you how all seds this mistakens idea off denouncing pleasures and praising pain was born and I will give you a completed accounts..</div>
                <a href="about.html" class="theme-btn btn-style-two"><div class="btn-title">Consultation</div></a>
            </div>
            <div class="contact-info">
                <h2>Contact Info</h2>
                <ul class="list-style-two">
                    <li><span class="icon fa fa-map-marker-alt"></span>Sailing 26, Old Brozon Mall, Newyrok NY 10005</li>
                    <li><span class="icon fa fa-phone-alt"></span><a href="tel:555626-0234">555 626-0234</a></li>
                    <li><span class="icon fa fa-envelope-open"></span> <a href="mailto:support@sailing.com">support@sailing.com</a></li>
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
            <div class="faded-text light"><div class="f-text"><span>About</span></div></div>
            <div class="auto-container">
                <div class="inner-container clearfix">
                    <h1>About Alpha Planet Bridge</h1>
                    <div class="page-nav">
                        <ul class="bread-crumb clearfix">
                            <li><a href="index.php">Home</a></li>
                            <li class="active">About Alpha Planet Bridge</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--End Banner Section -->

    <!--Welcome Section-->
    <section class="welcome-section">
        <div class="auto-container">
            <div class="content">
                <div class="icon-box">
                    <img src="images/icons/about-icon.png" alt="">
                </div>
                <div class="sub-title">Empowering Global Entrepreneurs</div>
                <h2>About Alpha Planet Bridge</h2>
                <div class="lower-text" style="font-size: 15px;">At Alpha Planet Bridge, we believe that every individual has the potential to grow, lead, and prosper. Our mission is to bridge people with opportunities to create financial freedom and a better quality of life.</div>
              
                <div class="links">
                    <a href="register.php" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon flaticon-briefcase"></span> join us</span></a>
                    <a href="contact.php" class="theme-btn btn-style-one"><span class="btn-title">contact us</span></a>
                </div>
            </div>
        </div>
    </section>

    <!--Counter Section-->
    <section class="counter-section-two">
        <div class="auto-container">
            <div class="row clearfix">
                <!-- Counter Block -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="#06303d" data-width="200" data-height="200" data-linecap="normal"  value="73" data-thickness="0.07">
                            <div class="icon-box"><span class="pe-7s-arc"></span></div>
                        </div>
                        <div class="inner-text count-box"><span class="count-text" data-stop="73" data-speed="2000"></span><span class="sign">%</span></div>
                        <div class="title">Member Satisfaction</div>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="#06303d" data-width="200" data-height="200" data-linecap="normal"  value="65" data-thickness="0.07">
                            <div class="icon-box"><span class="pe-7s-diamond"></span></div>
                        </div>
                        <div class="inner-text count-box"><span class="count-text" data-stop="65" data-speed="2000"></span><span class="sign">%</span></div>
                        <div class="title">Network Growth</div>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="#06303d" data-width="200" data-height="200" data-linecap="normal"  value="56" data-thickness="0.07">
                            <div class="icon-box"><span class="pe-7s-magic-wand"></span></div>
                        </div>
                        <div class="inner-text count-box"><span class="count-text" data-stop="56" data-speed="2000"></span><span class="sign">%</span></div>
                        <div class="title">Countries Covered</div>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="#06303d" data-width="200" data-height="200" data-linecap="normal"  value="39" data-thickness="0.07">
                            <div class="icon-box"><span class="pe-7s-world"></span></div>
                        </div>
                        <div class="inner-text count-box"><span class="count-text" data-stop="39" data-speed="2000"></span><span class="sign">%</span></div>
                        <div class="title">Investment Success</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--Services Section-->
    <section class="services-section-four">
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
        <div class="faded-text"><div class="f-text"><span>services</span></div></div>
        <div class="auto-container">
            <div class="sec-title centered">
                <div class="sub-title">our platform</div>
                <h2>What We Offer</h2>
            </div>

            <div class="tabs-box services-tabs">
                <div class="tab-buttons">
                    <div class="row clearfix justify-content-center">
                        <div class="col-lg-2 col-md-4 col-md-4 col-sm-6">
                            <div class="btn-inner tab-btn active-btn" data-tab="#tab-1">
                                <span class="icon-bg pe-7s-target"></span>
                                <span class="icon pe-7s-target"></span>
                                <span class="txt">training</span>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-md-4 col-sm-6">
                            <div class="btn-inner tab-btn" data-tab="#tab-2">
                                <span class="icon-bg pe-7s-star"></span>
                                <span class="icon pe-7s-star"></span>
                                <span class="txt">networking</span>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-md-4 col-sm-6">
                            <div class="btn-inner tab-btn" data-tab="#tab-3">
                                <span class="icon-bg pe-7s-science"></span>
                                <span class="icon pe-7s-science"></span>
                                <span class="txt">investment</span>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-4 col-md-4 col-sm-6">
                            <div class="btn-inner tab-btn" data-tab="#tab-4">
                                <span class="icon-bg pe-7s-disk"></span>
                                <span class="icon pe-7s-disk"></span>
                                <span class="txt">products</span>
                            </div>
                        </div>
                       
                    </div>
                </div>

                <div class="tabs-content">
                    <!--Tab-->
                    <div class="tab active-tab" id="tab-1">
                        <div class="tab-inner">
                            <div class="featured-service">
                                <div class="row clearfix">
                                    <!-- Image Column -->
                                    <div class="image-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="image-box">
                                                <img src="images/resource/featured-image-16.jpg" alt="">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Text Column -->
                                    <div class="text-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="sec-title left-aligned">
                                                <div class="sub-title">Training & Education</div>
                                                <h2>Empower Your Knowledge</h2>
                                            </div>
                                            <div class="text">We provide comprehensive training and education programs designed to enhance your skills and knowledge. Our educational platform helps you grow personally and professionally through structured learning paths.</div>
                                            <div class="link-box clearfix">
                                                <a href="contact.html" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon fa fa-graduation-cap"></span> Start Learning</span></a>
                                                <a href="contact.html" class="theme-btn btn-style-one"><span class="btn-title">join us</span></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!--Tab-->
                    <div class="tab" id="tab-2">
                        <div class="tab-inner">
                            <div class="featured-service">
                                <div class="row clearfix">
                                    <!-- Image Column -->
                                    <div class="image-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="image-box">
                                                <img src="images/resource/featured-image-16.jpg" alt="">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Text Column -->
                                    <div class="text-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="sec-title left-aligned">
                                                <div class="sub-title">Global Networking</div>
                                                <h2>Connect Worldwide</h2>
                                            </div>
                                            <div class="text">Join our international network of entrepreneurs across Africa, Middle East, and Europe. Build meaningful relationships and expand your business opportunities through our global community.</div>
                                            <div class="link-box clearfix">
                                                <a href="contact.html" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon fa fa-users"></span> Join Network</span></a>
                                                <a href="contact.html" class="theme-btn btn-style-one"><span class="btn-title">contact us</span></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!--Tab-->
                    <div class="tab" id="tab-3">
                        <div class="tab-inner">
                            <div class="featured-service">
                                <div class="row clearfix">
                                    <!-- Image Column -->
                                    <div class="image-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="image-box">
                                                <img src="images/resource/featured-image-16.jpg" alt="">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Text Column -->
                                    <div class="text-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="sec-title left-aligned">
                                                <div class="sub-title">Investment Opportunities</div>
                                                <h2>Build Your Wealth</h2>
                                            </div>
                                            <div class="text">Invest in sustainable ventures like real estate and ride-hailing services with our proven investment strategies. Start small, dream big, and create lasting wealth through our investment platform.</div>
                                            <div class="link-box clearfix">
                                                <a href="contact.html" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon fa fa-chart-line"></span> Invest Now</span></a>
                                                <a href="contact.html" class="theme-btn btn-style-one"><span class="btn-title">contact us</span></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!--Tab-->
                    <div class="tab" id="tab-4">
                        <div class="tab-inner">
                            <div class="featured-service">
                                <div class="row clearfix">
                                    <!-- Image Column -->
                                    <div class="image-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="image-box">
                                                <img src="images/resource/featured-image-16.jpg" alt="">
                                            </div>
                                        </div>
                                    </div>
                                    <!-- Text Column -->
                                    <div class="text-column col-lg-6 col-md-12 col-sm-12">
                                        <div class="inner">
                                            <div class="sec-title left-aligned">
                                                <div class="sub-title">Quality Products</div>
                                                <h2>Sell & Promote</h2>
                                            </div>
                                            <div class="text">Sell and promote top-quality products through our extensive global network of distributors and partners. Earn income while providing value to customers worldwide.</div>
                                            <div class="link-box clearfix">
                                                <a href="contact.html" class="theme-btn btn-style-two"><span class="btn-title"><span class="icon fa fa-shopping-cart"></span> Start Selling</span></a>
                                                <a href="contact.html" class="theme-btn btn-style-one"><span class="btn-title">contact us</span></a>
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
    </section>

    

    <!--Testimonial Section-->
    <style>
        .testimonial-section .testimonial-block .image {
            margin-bottom: 8px !important;
        }
        .testimonial-section .testimonial-block .image img {
            width: 80px;
            height: 80px;
            object-fit: cover;
        }
        .testimonial-section .testimonial-block .content .text {
            font-size: 13px !important;
            line-height: 1.6;
            margin-top: 8px !important;
        }
        .testimonial-section .testimonial-block .info {
            margin-top: 5px !important;
            margin-bottom: 5px !important;
        }
        .testimonial-section .testimonial-block .info h4 {
            font-size: 16px;
            margin-bottom: 3px;
        }
        .testimonial-section .testimonial-block .designation {
            font-size: 12px;
            margin-bottom: 5px;
        }
        .testimonial-section .testimonial-block .inner-box {
            padding: 20px;
        }
        .testimonial-section .testimonial-block .content > * {
            margin-top: 0;
        }
        .testimonial-section .testimonial-block .content .image + .info {
            margin-top: 8px !important;
        }
        
        /* Mobile Styles - Center Images */
        @media (max-width: 991px) {
            .testimonial-section .testimonial-block .image {
                display: flex;
                justify-content: center;
                align-items: center;
                margin-left: auto;
                margin-right: auto;
                text-align: center;
                width: 100%;
            }
            .testimonial-section .testimonial-block .image img {
                margin: 0 auto;
            }
            .testimonial-section .testimonial-block .content {
                text-align: center;
                align-items: center;
                display: flex;
                flex-direction: column;
            }
        }
    </style>
    <section class="testimonial-section">
        <div class="image-layer" style="background-image: url(images/background/image-1.jpg);"></div>
        <div class="auto-container">
            <div class="testimonial-carousel owl-theme owl-carousel">
                
                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="" title=""></div>
                                <div class="info">
                                    <h4>Sarah M. Johnson</h4>
                                    <div class="designation">Entrepreneur, Nigeria</div>
                                </div>
                                <div class="text" style="font-size: 13px;">Alpha Planet Bridge transformed my life completely. Through their training programs and networking opportunities, I've built a successful business and achieved financial freedom I never thought possible.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="" title=""></div>
                                <div class="info">
                                    <h4>Ahmed Hassan</h4>
                                    <div class="designation">Network Leader, Egypt</div>
                                </div>
                                <div class="text" style="font-size: 13px;">The investment opportunities through Alpha Planet Bridge have been incredible. I started small and now I have multiple income streams that provide security for my family.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="" title=""></div>
                                <div class="info">
                                    <h4>Maria Rodriguez</h4>
                                    <div class="designation">Product Distributor, Spain</div>
                                </div>
                                <div class="text" style="font-size: 13px;">The global network and support system at Alpha Planet Bridge is amazing. I've connected with entrepreneurs from three continents and grown my business exponentially.</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

     <!--News Section-->
     <section class="news-section-two">
        <div class="auto-container">
            <div class="sec-title-three left-aligned">
                <div class="sub-title">blog</div>
                <h2>News Feeds</h2>
            </div>
            <div class="news-carousel owl-theme owl-carousel">
                <?php if (empty($recentBlogPosts)): ?>
                    <!--No Posts Available-->
                    <div class="news-block alternate">
                        <div class="inner">
                            <div class="lower-box">
                                <h4>No blog posts available</h4>
                                <div class="text">Please check back later for updates.</div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentBlogPosts as $post): 
                        $postDate = date('jS F Y', strtotime($post['created_at']));
                        $featuredImage = !empty($post['featured_image']) ? normalizeImagePath($post['featured_image']) : 'images/resource/news-image-1.jpg';
                        $postExcerpt = !empty($post['excerpt']) ? $post['excerpt'] : (strlen($post['content']) > 120 ? substr($post['content'], 0, 120) . '...' : $post['content']);
                    ?>
                    <!--Block-->
                    <div class="news-block alternate">
                        <div class="inner">
                            <figure class="image-box">
                                <a href="blog-single.php?id=<?php echo $post['id']; ?>">
                                    <img src="<?php echo htmlspecialchars($featuredImage); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                </a>
                            </figure>
                            <div class="lower-box">
                                <div class="category"><a href="blog.php?category=<?php echo urlencode($post['category']); ?>"><?php echo htmlspecialchars($post['category']); ?></a></div>
                                <h4><a href="blog-single.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h4>
                                <div class="text"><?php echo htmlspecialchars($postExcerpt); ?></div>
                                <div class="post-meta">
                                    <ul class="clearfix">
                                        <li class="date"><span class="icon flaticon-business"></span> <a href="#"><?php echo $postDate; ?></a></li>
                                        <li class="author"><span class="icon flaticon-user-3"></span> <a href="#">By <?php echo htmlspecialchars($post['author_name']); ?></a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
<script src="js/knob.js"></script>
<script src="js/appear.js"></script>
<script src="js/wow.js"></script>
<script src="js/element-in-view.js"></script>
<script src="js/custom-script.js"></script>

</body>

</html>