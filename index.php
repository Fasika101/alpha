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
}?>

</head>

<body>

<div class="page-wrapper">
    <!-- Preloader -->
    <div class="preloader"><div class="spinner"><div class="inner"><div class="disc"></div><div class="disc"></div><div class="disc"></div></div></div></div>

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
                <a href="index.html"><img src="images/logo.png" alt="Alpha Planet Bridge" /></a>
            </div>
            <div class="content-box">
                <h3>Join Our Network</h3>
                <div class="text">Connect with Alpha Planet Bridge and start your journey to financial freedom. Real estate, e-commerce, education, tourism, health, beauty, and investment opportunities across Africa and beyond.</div>
                <a href="contact.php" class="theme-btn btn-style-two"><div class="btn-title">Join Today</div></a>
            </div>
            <div class="contact-info">
                <h2>Contact Info</h2>
                <ul class="list-style-two">
                    <li><span class="icon fa fa-map-marker-alt"></span>Somaliland (Headquarters)</li>
                    <li><span class="icon fa fa-phone-alt"></span><a href="tel:+251911234567">+251 911 234 567</a></li>
                    <li><span class="icon fa fa-envelope-open"></span> <a href="mailto:info@alphaplanetbridge.com">info@alphaplanetbridge.com</a></li>
                    <li><span class="icon fa fa-clock"></span>Week Days: 09.00 to 18.00 Sunday: Closed</li>
                </ul>
            </div>
        </div><!-- / Hidden Bar Wrapper -->
        
    </section>
    <!-- End / Hidden Bar -->


    <!-- Banner Section -->
    <style>
        .banner-section.banner-four .image-layer { background-size: cover; background-position: center; }
        .banner-section.banner-four .sub-title { font-size: 14px !important; }
        .banner-section.banner-four h1 { font-size: 42px !important; line-height: 1.2; }
        .banner-section.banner-four .text { font-size: 15px !important; line-height: 1.6; }

        /* Position text a bit lower */
        .banner-section.banner-four .slide-item { min-height: 80vh; }
        .banner-section.banner-four .slide-item > .auto-container { min-height: inherit; display: flex; align-items: flex-end; }
        .banner-section.banner-four .content-box { width: 100%; padding-bottom: 6vh; }
        .banner-section.banner-four .content .inner { margin-bottom: 0; }

        /* Mobile adjustments: push lower and remove bottom gaps */
        @media (max-width: 991px) {
            .banner-section.banner-four h1 { font-size: 32px !important; }
            .banner-section.banner-four .text { font-size: 14px !important; }
            .banner-section.banner-four .slide-item { min-height: 100vh; }
            .banner-section.banner-four .content-box { padding-bottom: 10vh; }
        }
    </style>
    <section class="banner-section banner-four">
        <div class="outer-container">
            <div class="banner-carousel owl-theme owl-carousel">
                <div class="slide-item">
                    <div class="image-layer" style="background-image: url(images/main-slider/4.webp);"></div>
                    <div class="auto-container">
                        <div class="content-box">
                            <div class="content clearfix">
                                 <div class="inner">
                                     <div class="sub-title">Building Wealth. Empowering People.</div>
                                     <h1>Welcome to Alpha Planet Bridge</h1>
                                     <div class="text">Connect with entrepreneurs across Africa, Middle East & Europe. Start your journey to financial freedom through our proven MLM network.</div>
                                     <div class="link-box clearfix">
                                         <a href="contact.php" class="theme-btn btn-style-ten"><span class="btn-title">Join Today</span></a>
                                         <a href="about.php" class="theme-btn btn-style-three"><span class="btn-title">Learn More</span></a>
                                     </div>
                                 </div>
                               
                            </div>
                        </div>
                    </div>
                </div>
                <div class="slide-item">
                    <div class="image-layer" style="background-image: url(images/main-slider/6.webp;"></div>
                    <div class="auto-container">
                        <div class="content-box">
                            <div class="content clearfix">
                                 <div class="inner">
                                     <div class="sub-title">Networking • Training • Investment</div>
                                     <h1>Global Opportunities Await</h1>
                                     <div class="text">Join thousands of successful entrepreneurs in our international network. Learn, grow, and invest with confidence.</div>
                                     <div class="link-box clearfix">
                                         <a href="contact.php" class="theme-btn btn-style-ten"><span class="btn-title">Start Now</span></a>
                                         <a href="about.php" class="theme-btn btn-style-three"><span class="btn-title">Our Story</span></a>
                                     </div>
                                 </div>
                                
                            </div>
                        </div>
                    </div>
                </div>
                <div class="slide-item">
                    <div class="image-layer" style="background-image: url(images/main-slider/5.webp);"></div>
                    <div class="auto-container">
                        <div class="content-box">
                            <div class="content clearfix">
                                 <div class="inner">
                                     <div class="sub-title">Founded 2025 • Somaliland HQ</div>
                                     <h1>Your Success Story Starts Here</h1>
                                     <div class="text">Founded by Abdurazak Adam Muxumed in Somalia, now headquartered in Somaliland — connecting ambitious individuals worldwide through real estate, e-commerce, education, and more.</div>
                                     <div class="link-box clearfix">
                                         <a href="contact.php" class="theme-btn btn-style-ten"><span class="btn-title">Join Us</span></a>
                                         <a href="about.php" class="theme-btn btn-style-three"><span class="btn-title">Success Stories</span></a>
                                     </div>
                                 </div>
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--End Banner Section -->

    <!--Services Section-->
    <section class="services-section" id="scroll-section">
        <div class="faded-text light"><div class="f-text"><span>Alpha Planet  </span></div></div>
        <div class="auto-container">
            <div class="sec-title light centered">
                <div class="sub-title">who we are</div>
                <h2>Our Vision, Mission &amp; Values</h2>
            </div>

            <div class="row clearfix">
                <!--Block 1 - Vision-->
                <div class="service-block col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box wow flipInY" data-wow-delay="0ms">
                        <div class="hover-curve"></div>
                        <div class="bg-icon-box"><span class="flaticon-data"></span></div>
                        <div class="count">01</div>
                        <h3>Our Vision</h3>
                        <div class="icon-box"><span class="flaticon-data"></span></div>
                        <div class="text">To become the leading MLM network across Africa and beyond, where individuals transform their lives through collaboration and innovation.</div>
                    </div>
                </div>
                <!--Block 2 - Goal-->
                <div class="service-block col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box wow flipInY" data-wow-delay="300ms">
                        <div class="hover-curve"></div>
                        <div class="bg-icon-box"><span class="flaticon-vector-1"></span></div>
                        <div class="count">02</div>
                        <h3>Our Goal</h3>
                        <div class="icon-box"><span class="flaticon-vector-1"></span></div>
                        <div class="text">To help communities grow stronger, support families, and inspire new generations of entrepreneurs.</div>
                    </div>
                </div>
                <!--Block 3 - Mission-->
                <div class="service-block col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box wow flipInY" data-wow-delay="600ms">
                        <div class="hover-curve"></div>
                        <div class="bg-icon-box"><span class="flaticon-bullhorn"></span></div>
                        <div class="count">03</div>
                        <h3>Our Mission</h3>
                        <div class="icon-box"><span class="flaticon-bullhorn"></span></div>
                        <div class="text">To become the leading MLM network across Africa and beyond, where individuals transform their lives through collaboration and innovation.</div>
                    </div>
                </div>
                <!--Block 4 - Values-->
                <div class="service-block col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box wow flipInY" data-wow-delay="900ms">
                        <div class="hover-curve"></div>
                        <div class="bg-icon-box"><span class="flaticon-star"></span></div>
                        <div class="count">04</div>
                        <h3>Our Values</h3>
                        <div class="icon-box"><span class="flaticon-star"></span></div>
                        <div class="text">Integrity, transparency, and trust are at the heart of everything we do. We believe in building honest partnerships, upholding ethical business practices, and treating every member with fairness and respect.</div>
                    </div>
                </div>
                <!--Block 5 - Need-->
                <div class="service-block col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box wow flipInY" data-wow-delay="1200ms">
                        <div class="hover-curve"></div>
                        <div class="bg-icon-box"><span class="flaticon-world"></span></div>
                        <div class="count">05</div>
                        <h3>Our Need</h3>
                        <div class="icon-box"><span class="flaticon-world"></span></div>
                        <div class="text">We believe financial freedom is a right, not a privilege. Our deepest need is to see all of mankind — regardless of background, nationality, or circumstance — break free from financial hardship and live a life of dignity, abundance, and opportunity.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--About Section-->
    <section class="about-section">
        <div class="auto-container">

            <div class="row clearfix">
                <!--Text Column-->
                <div class="text-column col-lg-5 col-md-12 col-sm-12">
                    <div class="inner wow fadeInLeft">
                        <div class="sec-title left-aligned">
                            <div class="sub-title">about us</div>
                            <h2 style="font-size: 50px;">Empowering Global Entrepreneurs</h2>
                            <div class="lower-text">
                                The founder of Alpha Planet Bridge is <strong>Abdurazak Adam Muxumed</strong>. He established the company in <strong>2025</strong> in Somalia.
                            </div>
                            <div class="lower-text" style="margin-top: 1rem;">
                                Alpha Planet Bridge is a privately owned company that sells real estate, e-commerce, education, tourism-based health, beauty, and personal care products and investment opportunities through a multi-level marketing (MLM) business model. The company's headquarters are now located in <strong>Somaliland</strong>.
                            </div>
                            
                            <div class="link-box">
                                <a href="about.php" class="theme-btn btn-style-one"><span class="btn-title">learn more</span></a>
                                <a href="contact.php" class="theme-btn btn-style-two" style="margin-left: 10px;"><span class="btn-title">join us today</span></a>
                            </div>
                        </div>
                    </div>
                </div>
                <!--Image Column-->
                <div class="image-column col-lg-7 col-md-12 col-sm-12">
                    <div class="inner">
                        <figure class="image wow fadeInRight">
                            <img src="images/resource/home_about.png" alt="">
                        </figure>
                    </div>
                </div>
            </div>
        </div>
    </section>

    


    <!--Why Us Section-->
    <section class="why-choose-section">
        <div class="auto-container">

            <div class="row clearfix">
                <!--Text Column-->
                <div class="text-column col-lg-6 col-md-12 col-sm-12">
                    <div class="inner">
                        <div class="sec-title left-aligned">
                            <div class="sub-title">why choose us</div>
                            <h2>Global Network. Local Impact.</h2>
                        </div>
                        <div class="text-content">
                            <div class="text-block">
                                <div class="title">
                                    <h4>Diverse Business Portfolio</h4>
                                </div>
                                <div class="icon"><span class="flaticon-display"></span></div>
                                <div class="text">Real estate, e-commerce, education, tourism, health, beauty, and personal care — all delivered through our proven MLM network across Africa and beyond.</div>
                            </div>
                            <div class="text-block">
                                <div class="title">
                                    <h4>Founded on Trust &amp; Innovation</h4>
                                </div>
                                <div class="icon"><span class="flaticon-art"></span></div>
                                <div class="text">Established in 2025 by Abdurazak Adam Muxumed, Alpha Planet Bridge is a privately owned company headquartered in Somaliland, empowering members with investment opportunities and lasting wealth.</div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--Image Column-->
                <div class="image-column col-lg-6 col-md-12 col-sm-12">
                    <div class="inner clearfix">
                        <figure class="image paroller"
                                data-paroller-factor="-0.05"
                                data-paroller-factor-lg="-0.05"
                                data-paroller-factor-md="-0.05"
                                data-paroller-factor-sm="-0.05"
                                data-paroller-type="foreground"
                                data-paroller-direction="horizontal"><img src="images/resource/featured-image-3.png" alt=""></figure>
                        <figure class="image paroller"
                                data-paroller-factor="0.05"
                                data-paroller-factor-lg="0.05"
                                data-paroller-factor-md="0.05"
                                data-paroller-factor-sm="0.05"
                                data-paroller-type="foreground"
                                data-paroller-direction="horizontal"><img src="images/resource/featured-image-4.png" alt=""></figure>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--Counter Section-->
    <section class="counter-section">
        <div class="auto-container">
            <div class="row clearfix">
                <!-- Counter Block -->
                <div class="counter-block col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="none" data-width="200" data-height="200" data-linecap="normal"  value="73" data-thickness="0.02">
                            <div class="inner-text count-box"><span class="count-text" data-stop="73" data-speed="2000"></span><span class="sign">%</span></div>
                        </div>
                        <h5>Member Satisfaction</h5>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="none" data-width="200" data-height="200" data-linecap="normal"  value="56" data-thickness="0.02">
                            <div class="inner-text count-box"><span class="count-text" data-stop="56" data-speed="2000"></span><span class="sign">%</span></div>
                        </div>
                        <h5>Countries Covered</h5>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="none" data-width="200" data-height="200" data-linecap="normal"  value="65" data-thickness="0.02">
                            <div class="inner-text count-box"><span class="count-text" data-stop="65" data-speed="2000"></span><span class="sign">%</span></div>
                        </div>
                        <h5>Network Growth</h5>
                    </div>
                </div>
                <!-- Counter Block -->
                <div class="counter-block col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box">
                        <div class="graph-outer">
                            <input type="text" class="dial" data-fgColor="#f0b21f" data-bgColor="none" data-width="200" data-height="200" data-linecap="normal"  value="39" data-thickness="0.02">
                            <div class="inner-text count-box"><span class="count-text" data-stop="39" data-speed="2000"></span><span class="sign">%</span></div>
                        </div>
                        <h5>Investment Success</h5>
                    </div>
                </div>
            </div>
        </div>
    </section>

      <!--Testimonial Section-->
      <style>
        .testimonial-section {
            position: relative;
            padding: 120px 0;
            overflow: hidden;
        }
        .testimonial-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(42, 34, 115, 0.95) 0%, rgba(240, 178, 31, 0.85) 100%);
            z-index: 1;
        }
        .testimonial-section .auto-container {
            position: relative;
            z-index: 2;
        }
        .testimonial-section .image-layer {
            opacity: 0.3;
            filter: blur(2px);
        }
        
        .testimonial-section .testimonial-block {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform: translateY(20px);
            opacity: 0.8;
        }
        .testimonial-section .testimonial-block.active,
        .testimonial-section .testimonial-block:hover {
            transform: translateY(0);
            opacity: 1;
        }
        
        .testimonial-section .testimonial-block .inner-box {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            padding: 40px;
            padding-top: 60px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            position: relative;
            transition: all 0.4s ease;
            border: 2px solid transparent;
            backdrop-filter: blur(10px);
        }
        .testimonial-section .testimonial-block:hover .inner-box {
            box-shadow: 0 25px 70px rgba(240, 178, 31, 0.3);
            border-color: rgba(240, 178, 31, 0.5);
            transform: scale(1.02);
        }
        
        .testimonial-section .testimonial-block .inner-box::before {
            content: '"';
            position: absolute;
            top: 30px;
            left: 40px;
            font-size: 120px;
            font-weight: bold;
            color: rgba(240, 178, 31, 0.15);
            font-family: Georgia, serif;
            line-height: 1;
        }
        
        .testimonial-section .testimonial-block .image {
            margin-bottom: 20px !important;
            position: relative;
            z-index: 2;
        }
        .testimonial-section .testimonial-block .image img {
            width: 100px !important;
            height: 100px !important;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #f0b21f;
            box-shadow: 0 8px 25px rgba(240, 178, 31, 0.4);
            transition: all 0.4s ease;
        }
        .testimonial-section .testimonial-block:hover .image img {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 12px 35px rgba(240, 178, 31, 0.6);
        }
        
        .testimonial-section .testimonial-block .content {
            text-align: center;
            position: relative;
            z-index: 2;
        }
        
        .testimonial-section .testimonial-block .content .text {
            font-size: 18px !important;
            line-height: 1.8 !important;
            color: #333;
            font-style: italic;
            margin: 25px 0 !important;
            position: relative;
            padding: 20px 0;
        }
        .testimonial-section .testimonial-block .content .text::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, transparent, #f0b21f, transparent);
        }
        
        .testimonial-section .testimonial-block .info {
            margin-top: 25px !important;
            margin-bottom: 10px !important;
        }
        .testimonial-section .testimonial-block .info h4 {
            font-size: 22px !important;
            margin-bottom: 8px;
            color: #2a2273;
            font-weight: 700;
            text-transform: capitalize;
        }
        .testimonial-section .testimonial-block .designation {
            font-size: 15px !important;
            color: #666;
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        /* Star Rating */
        .testimonial-rating {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin: 15px 0;
        }
        .testimonial-rating .star {
            color: #f0b21f;
            font-size: 18px;
            transition: transform 0.3s ease;
        }
        .testimonial-rating .star:hover {
            transform: scale(1.3) rotate(15deg);
        }
        
        /* Mobile Styles */
        @media (max-width: 991px) {
            .testimonial-section {
                padding: 80px 0;
            }
            .testimonial-section .testimonial-block .inner-box {
                padding: 30px 20px;
                padding-top: 50px;
            }
            .testimonial-section .testimonial-block .inner-box::before {
                font-size: 80px;
                top: 20px;
                left: 20px;
            }
            .testimonial-section .testimonial-block .image img {
                width: 80px !important;
                height: 80px !important;
            }
            .testimonial-section .testimonial-block .content .text {
                font-size: 16px !important;
            }
        }
        
        /* Animation for carousel items */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .testimonial-section .testimonial-block.active {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
    <section class="testimonial-section">
        <div class="image-layer" style="background-image: url(images/background/image-1.jpg);"></div>
        <div class="auto-container">
            <div class="sec-title light centered" style="position: relative; z-index: 2; margin-bottom: 60px;">
                <div class="sub-title" style="color: rgba(255, 255, 255, 0.9);">Testimonials</div>
                <h2 style="color: #fff; text-shadow: 2px 2px 10px rgba(0,0,0,0.3);">What Our Members Say</h2>
            </div>
            <div class="testimonial-carousel owl-theme owl-carousel">
                
                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="Sarah M. Johnson" title="Sarah M. Johnson"></div>
                                <div class="testimonial-rating">
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                </div>
                                <div class="text">Alpha Planet Bridge transformed my life completely. Through their training programs and networking opportunities, I've built a successful business and achieved financial freedom I never thought possible.</div>
                                <div class="info">
                                    <h4>Sarah M. Johnson</h4>
                                    <div class="designation">Entrepreneur, Nigeria</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="Ahmed Hassan" title="Ahmed Hassan"></div>
                                <div class="testimonial-rating">
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                </div>
                                <div class="text">The investment opportunities through Alpha Planet Bridge have been incredible. I started small and now I have multiple income streams that provide security for my family.</div>
                                <div class="info">
                                    <h4>Ahmed Hassan</h4>
                                    <div class="designation">Network Leader, Egypt</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="slide-item">
                    <div class="testimonial-block">
                        <div class="inner-box">
                            <div class="content">
                                <div class="image"><img src="images/resource/testimonial.jpg" alt="Maria Rodriguez" title="Maria Rodriguez"></div>
                                <div class="testimonial-rating">
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                    <span class="star">★</span>
                                </div>
                                <div class="text">The global network and support system at Alpha Planet Bridge is amazing. I've connected with entrepreneurs from three continents and grown my business exponentially.</div>
                                <div class="info">
                                    <h4>Maria Rodriguez</h4>
                                    <div class="designation">Product Distributor, Spain</div>
                                </div>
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
                <div class="sub-title">Start your journey today</div>
                <h2>Ready to join Alpha Planet Bridge?</h2>
                <div class="link-box">
                    <a href="about.html" class="theme-btn btn-style-two"><span class="btn-title wow fadeInLeft" data-wow-delay="0ms"><span class="icon flaticon-briefcase"></span> learn more</span></a>
                    <a href="contact.html" class="theme-btn btn-style-one"><span class="btn-title wow fadeInRight" data-wow-delay="0ms">join us today</span></a>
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
    <?php include 'includes/footer.php'; ?>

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
<script src="js/paroller.js"></script>
<script src="js/tilt.js"></script>
<script src="js/appear.js"></script>
<script src="js/wow.js"></script>
<script src="js/element-in-view.js"></script>
<script src="js/custom-script.js"></script>

</body>

</html>