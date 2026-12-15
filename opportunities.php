<!DOCTYPE html>
<html lang="en">

<head>
<?php
// Include database configuration
require_once 'users/config/config.php';

$page_title = "Investment Opportunities | Alpha Planet Bridge";
$page_description = "Discover Alpha Planet Bridge's investment opportunities in Real Estate, Car Sales, Agriculture, and Business Consultancy Training. Earn returns 4 times a year.";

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
            <div class="faded-text light"><div class="f-text"><span>Alpha Share Opportunities</span></div></div>
            <div class="auto-container">
                <div class="inner-container clearfix">
                    <h1>Buy Alpha Share</h1>
                    <div class="page-nav">
                        <ul class="bread-crumb clearfix">
                            <li><a href="index.php">Home</a></li>
                            <li class="active">Buy Alpha Share Opportunities</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--End Banner Section -->

    <!--Investment Intro Section-->
    <section class="welcome-section" style="padding: 100px 0;">
        <div class="auto-container">
            <div class="content text-center">
                <div class="icon-box">
                    <img src="images/icons/about-icon.png" alt="">
                </div>
                <div class="sub-title">Grow Your Wealth with Alpha Planet Bridge</div>
                <h2>Buy Alpha Share Opportunities</h2>
                <div class="lower-text" style="font-size: 16px; max-width: 900px; margin: 0 auto;">
                    Alpha Planet Bridge is a successful investment platform that has been making significant strides in multiple sectors. We are now reinvesting widely in our core investment areas and inviting you to join us on this journey to financial success. Invest with us and earn returns <strong>4 times a year</strong> - every 3 months, you'll receive your interest payments.
                </div>
              
                <div class="links" style="margin-top: 40px;">
                    <a href="contact.php" class="theme-btn btn-style-one"><span class="btn-title">Contact Us to Invest</span></a>
                </div>
            </div>
        </div>
    </section>

    <!--Investment Categories Section-->
    <section class="services-section" style="padding: 80px 0; background: #f8f9fa;">
        <div class="auto-container">
            <div class="sec-title text-center">
                <div class="sub-title">Our Investment Areas</div>
                <h2>Where We Excel</h2>
                <div class="text">Alpha Planet Bridge has proven success in these key sectors and is actively expanding our investments.</div>
            </div>

            <div class="row clearfix">
                <!-- Investment Block 1 - Real Estate -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🏢</span>
                        </div>
                        <h3><a href="#">Real Estate</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge has established a strong presence in the real estate market, investing in prime properties and development projects. Our real estate portfolio includes residential, commercial, and mixed-use properties that generate consistent returns. We identify high-potential locations and strategic investments that deliver value to our investors.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 2 - Car Sales -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🚗</span>
                        </div>
                        <h3><a href="#">Car Sales</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Our automotive division specializes in vehicle sales and distribution, serving markets across multiple regions. We leverage our network to source quality vehicles and provide competitive pricing. The car sales sector has been a profitable venture for Alpha Planet Bridge, and we continue to expand our operations in this dynamic market.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 3 - Agriculture -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🌾</span>
                        </div>
                        <h3><a href="#">Agriculture</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Agriculture is a cornerstone of our investment strategy. We invest in sustainable farming practices, crop production, and agricultural technology. Our agricultural investments focus on high-yield crops and modern farming techniques that ensure consistent returns while supporting food security and rural development.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 4 - Business Consultancy Training -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">📚</span>
                        </div>
                        <h3><a href="#">Business Consultancy Training</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Our business consultancy and training programs empower entrepreneurs and businesses to achieve their goals. We provide expert guidance, strategic planning, and comprehensive training in various business disciplines. This sector generates revenue through consulting services and training programs, making it a valuable addition to our investment portfolio.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 5 - Herbal Care Products -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🌿</span>
                        </div>
                        <h3><a href="#">Herbal Care Products</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is expanding into the herbal care and natural wellness industry, one of the fastest-growing consumer markets globally. We invest in the production, distribution, and retail of high-quality herbal products that meet the rising demand for natural health solutions. This sector offers strong margins and consistent consumer loyalty.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 6 - Big Chain Super Market -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🛒</span>
                        </div>
                        <h3><a href="#">Big Chain Super Market</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            We are investing in large-scale supermarket chains to serve the growing retail needs of urban populations across our operating regions. Our supermarket investments focus on strategic locations with high foot traffic, offering a wide range of quality products. This sector provides stable, recurring revenue and strong community impact.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 7 - Fuel and Electric Car Charge Station -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">⛽</span>
                        </div>
                        <h3><a href="#">Fuel &amp; Electric Car Charge Stations</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is positioning itself at the forefront of the energy transition by investing in both traditional fuel stations and modern electric vehicle charging infrastructure. As the adoption of electric vehicles accelerates across Africa, our early-mover investment in charging networks ensures long-term profitability and a sustainable future.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 8 - Cafe and Restaurant Chains -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">☕</span>
                        </div>
                        <h3><a href="#">Cafe &amp; Restaurant Chains</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Our hospitality investments include cafe and restaurant chain development, targeting the booming food and beverage industry. We invest in scalable, branded dining concepts that cater to both local tastes and international standards. With a focus on prime locations and quality service, this sector delivers strong returns and brand recognition.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 9 - Ride Hailing Company -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🚕</span>
                        </div>
                        <h3><a href="#">Ride Hailing Company</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            We are investing in ride-hailing services to meet the growing urban mobility demand across our operating markets. By building a reliable, tech-driven transportation network, Alpha Planet Bridge aims to capture significant market share in the mobility sector. This investment combines technology, logistics, and community service for long-term value creation.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 10 - Travel Agency -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">✈️</span>
                        </div>
                        <h3><a href="#">Travel Agency <small style="font-size: 13px; color: #f0b21f; font-weight: 600;">(Kenya)</small></a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is establishing a dedicated travel agency operation in Kenya, one of East Africa's premier tourism and business travel hubs. Our agency will serve both leisure and corporate clients, offering tailored travel packages, ticketing, and visa services. Kenya's booming tourism industry makes this a high-return investment opportunity.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 11 - General Electronics Sales -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">📱</span>
                        </div>
                        <h3><a href="#">General Electronics Sales</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            We are investing in the electronics retail sector, capitalizing on the surging demand for consumer electronics, appliances, and technology products across our markets. Our electronics sales operations will source quality products at competitive prices and distribute them through retail and wholesale channels, generating strong and consistent revenue streams.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 12 - Textile Garment -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">👗</span>
                        </div>
                        <h3><a href="#">Textile &amp; Garment</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is entering the textile and garment industry, a sector with deep roots and growing demand across Africa. Our investment covers fabric sourcing, garment manufacturing, and retail distribution — targeting both local markets and export opportunities. This sector benefits from a large consumer base and strong employment generation potential.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 13 - International School -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                    <div style="position: absolute; top: 18px; right: 18px; background: linear-gradient(135deg, #f0b21f, #B8860B); color: #fff; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; letter-spacing: 1px; text-transform: uppercase;">Coming Soon</div>
                        
                    <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🎓</span>
                        </div>
                        <h3><a href="#">International University</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is investing in the establishment of international standard university to meet the growing demand for quality education across our operating regions. Our schools will offer globally recognized curricula, modern facilities, and experienced educators — providing families with access to world-class education while delivering a strong and sustainable return on investment.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 14 - General Hospital (Coming Soon) -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%; position: relative; overflow: hidden;">
                        <div style="position: absolute; top: 18px; right: 18px; background: linear-gradient(135deg, #f0b21f, #B8860B); color: #fff; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; letter-spacing: 1px; text-transform: uppercase;">Coming Soon</div>
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">🏥</span>
                        </div>
                        <h3><a href="#">General Hospital</a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is planning to invest in a full-service general hospital, addressing the critical need for quality healthcare infrastructure in our operating regions. This upcoming venture will provide accessible, modern medical services to communities while generating sustainable long-term returns. Stay tuned for further announcements on this major development.
                        </div>
                    </div>
                </div>

                <!-- Investment Block 15 - Gold & Minerals Extraction -->
                <div class="service-block-three col-lg-6 col-md-6 col-sm-12">
                    <div class="inner-box" style="background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); height: 100%;">
                        <div class="icon-box" style="margin-bottom: 25px;">
                            <span class="icon" style="font-size: 60px; color: #f0b21f;">⛏️</span>
                        </div>
                        <h3><a href="#">Gold &amp; Minerals Extraction <small style="font-size: 13px; color: #f0b21f; font-weight: 600;">(Horn of Africa)</small></a></h3>
                        <div class="text" style="font-size: 15px; line-height: 1.8; color: #666;">
                            Alpha Planet Bridge is expanding into gold and minerals extraction across the Horn of Africa — a region rich in untapped natural resources and strategic mining potential. Our investment focuses on responsible exploration, extraction, and processing of gold and other valuable minerals, combining modern technology with sustainable practices to deliver strong returns while supporting regional economic development.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--Investment Benefits Section-->
    <section class="counter-section-two" style="padding: 100px 0; background: linear-gradient(135deg, #f0b21f 0%, #f5b914 100%);">
        <div class="auto-container">
            <div class="row clearfix">
                <div class="col-lg-12 col-md-12 col-sm-12 text-center" style="margin-bottom: 50px;">
                    <h2 style="color: #fff; font-size: 42px; font-weight: 700; margin-bottom: 20px;">Why Invest with Alpha Planet Bridge?</h2>
                    <p style="color: #fff; font-size: 18px; max-width: 800px; margin: 0 auto; opacity: 0.95;">
                        We have a proven track record of success across all our investment sectors. Our strategic approach, combined with extensive market knowledge, ensures consistent returns for our investors.
                    </p>
                </div>
            </div>
            <div class="row clearfix" style="margin-top: 60px;">
                <!-- Benefit 1 -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: rgba(255,255,255,0.15); padding: 40px 20px; border-radius: 12px; backdrop-filter: blur(10px);">
                        <div class="graph-outer" style="margin-bottom: 20px;">
                            <span style="font-size: 60px; color: #fff;">💰</span>
                        </div>
                        <h3 style="color: #fff; font-size: 28px; font-weight: 700; margin-bottom: 10px;">4x Returns</h3>
                        <div class="text" style="color: #fff; font-size: 16px; opacity: 0.95;">Quarterly Profit-Sharing Bonus</div>
                    </div>
                </div>

                <!-- Benefit 2 -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: rgba(255,255,255,0.15); padding: 40px 20px; border-radius: 12px; backdrop-filter: blur(10px);">
                        <div class="graph-outer" style="margin-bottom: 20px;">
                            <span style="font-size: 60px; color: #fff;">📈</span>
                        </div>
                        <h3 style="color: #fff; font-size: 28px; font-weight: 700; margin-bottom: 10px;">Proven Success</h3>
                        <div class="text" style="color: #fff; font-size: 16px; opacity: 0.95;">Track record in multiple sectors</div>
                    </div>
                </div>

                <!-- Benefit 3 -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: rgba(255,255,255,0.15); padding: 40px 20px; border-radius: 12px; backdrop-filter: blur(10px);">
                        <div class="graph-outer" style="margin-bottom: 20px;">
                            <span style="font-size: 60px; color: #fff;">🌍</span>
                        </div>
                        <h3 style="color: #fff; font-size: 28px; font-weight: 700; margin-bottom: 10px;">Diversified</h3>
                        <div class="text" style="color: #fff; font-size: 16px; opacity: 0.95;">Multiple investment sectors</div>
                    </div>
                </div>

                <!-- Benefit 4 -->
                <div class="counter-block-three col-lg-3 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: rgba(255,255,255,0.15); padding: 40px 20px; border-radius: 12px; backdrop-filter: blur(10px);">
                        <div class="graph-outer" style="margin-bottom: 20px;">
                            <span style="font-size: 60px; color: #fff;">🚀</span>
                        </div>
                        <h3 style="color: #fff; font-size: 28px; font-weight: 700; margin-bottom: 10px;">Growing</h3>
                        <div class="text" style="color: #fff; font-size: 16px; opacity: 0.95;">Expanding investments widely</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--Operating Regions Section-->
    <section class="services-section" style="padding: 90px 0;">
        <div class="auto-container">
            <div class="sec-title text-center">
                <div class="sub-title">Regional Presence</div>
                <h2 style="color: #f0b21f;">Where Alpha Planet Bridge Operates</h2>
                <div class="text" style="color: #ffffff;">Our investment network is expanding across Africa, the Middle East, and Asia, creating new pathways for wealth and opportunity.</div>
            </div>
            <div class="row clearfix">

                <!-- Somalia -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/so.png" alt="Somalia Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Somalia</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Our home base and primary market — enabling investors to tap into real estate, agriculture, and commerce growth corridors.
                        </div>
                    </div>
                </div>

                <!-- Djibouti -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/dj.png" alt="Djibouti Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Djibouti</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Active in Djibouti, supporting investments in mobility, advisory, and strategic development across this key port nation.
                        </div>
                    </div>
                </div>

                <!-- Kenya -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/ke.png" alt="Kenya Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Kenya</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Expanding into Kenya's vibrant economy through travel, ride-hailing, retail, and hospitality ventures across East Africa's business hub.
                        </div>
                    </div>
                </div>

                <!-- Ethiopia -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/et.png" alt="Ethiopia Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Ethiopia</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Investing in Ethiopia's fast-growing economy — one of Africa's largest markets — with a focus on agriculture, real estate, and commerce.
                        </div>
                    </div>
                </div>

                <!-- Somaliland -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="flag/somliland.jpeg" alt="Somaliland Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Somaliland</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Building strong local partnerships in Somaliland across trade, infrastructure, and community-driven investment initiatives.
                        </div>
                    </div>
                </div>

                <!-- Israel -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/il.png" alt="Israel Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Israel</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Leveraging Israel's world-class innovation ecosystem and strategic location to connect our network with cutting-edge technology and trade.
                        </div>
                    </div>
                </div>

                <!-- UAE -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/ae.png" alt="UAE Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>UAE</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Operating in the UAE — the Middle East's financial capital — to access global investment flows, trade networks, and diaspora communities.
                        </div>
                    </div>
                </div>

                <!-- Uganda -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/ug.png" alt="Uganda Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Uganda</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Expanding across Uganda with investments in agriculture, retail, education, and real estate in one of East Africa's fastest-growing economies.
                        </div>
                    </div>
                </div>

                <!-- Tanzania -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/tz.png" alt="Tanzania Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Tanzania</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Active in Tanzania, supporting tourism, hospitality, agriculture, and trade opportunities across this major East African market.
                        </div>
                    </div>
                </div>

                <!-- South Sudan -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/ss.png" alt="South Sudan Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>South Sudan</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Building partnerships in South Sudan across commerce, infrastructure, and community investment to unlock new regional growth opportunities.
                        </div>
                    </div>
                </div>

                <!-- Malaysia -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/my.png" alt="Malaysia Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Malaysia</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Connecting with Malaysia's dynamic economy through e-commerce, education, health, beauty, and cross-border trade ventures.
                        </div>
                    </div>
                </div>

                <!-- Indonesia -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/id.png" alt="Indonesia Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Indonesia</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Expanding into Indonesia — Southeast Asia's largest economy — with opportunities in retail, tourism, real estate, and digital commerce.
                        </div>
                    </div>
                </div>

                <!-- Vietnam -->
                <div class="service-block-three col-lg-4 col-md-6 col-sm-12">
                    <div class="inner-box text-center" style="background: #fff; padding: 35px 25px; border-radius: 14px; box-shadow: 0 12px 35px rgba(0,0,0,0.08);">
                        <div class="icon-box" style="margin-bottom: 20px;">
                            <img src="https://flagcdn.com/w320/vn.png" alt="Vietnam Flag" style="width: 100px; height: 70px; border-radius: 12px; object-fit: cover; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                        </div>
                        <h3>Vietnam</h3>
                        <div class="text" style="font-size: 15px; color: #666;">
                            Investing in Vietnam's rapidly growing market through manufacturing partnerships, tourism, education, and consumer product distribution.
                        </div>
                    </div>
                </div>

            </div>
            <p style="text-align: center; max-width: 960px; margin: 50px auto 0; font-size: 16px; color: #ffffff;">
                Alpha Planet Bridge is proud to operate across <strong style="color: #f0b21f;">Somalia, Djibouti, Kenya, Ethiopia, Somaliland, Israel, the UAE, Uganda, Tanzania, South Sudan, Malaysia, Indonesia, and Vietnam</strong> — creating new pathways for wealth creation across Africa, the Middle East, and Asia. Partner with us to access opportunities that deliver reliable returns.
            </p>
        </div>
    </section>

    <!--CTA Section-->
    <section class="welcome-section" style="padding: 100px 0;">
        <div class="auto-container">
            <div class="content text-center">
                <div class="sub-title">Ready to Grow Your Wealth?</div>
                <h2>Join Alpha Planet Bridge Today</h2>
                <div class="lower-text" style="font-size: 16px; max-width: 700px; margin: 20px auto;">
                    Alpha Planet Bridge is successfully reinvesting in Real Estate, Car Sales, Agriculture, and Business Consultancy Training. If you want to invest with us and become successful, contact us today to learn more about our investment opportunities and how you can start earning returns 4 times a year.
                </div>
              
                <div class="links" style="margin-top: 40px;">
                    <a href="contact.php" class="theme-btn btn-style-one"><span class="btn-title">Contact Us Now</span></a>
                    <a href="register.php" class="theme-btn btn-style-two"><span class="btn-title">Join Our Platform</span></a>
                </div>
            </div>
        </div>
    </section>

    <!--Main Footer-->
    <?php include 'includes/footer.php'; ?>

</div>
<!--End pagewrapper-->

<!--Scroll to top-->
<div class="scroll-to-top scroll-to-target" data-target="html"><span class="fa fa-arrow-up"></span></div>

<!-- jequery plugins -->
<script src="js/jquery.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/owl.js"></script>
<script src="js/wow.js"></script>
<script src="js/validate.js"></script>
<script src="js/appear.js"></script>
<script src="js/scrollbar.js"></script>
<script src="js/isotope.js"></script>
<script src="js/jquery.fancybox.js"></script>
<script src="js/jquery-ui.js"></script>
<script src="js/paroller.js"></script>
<script src="js/tilt.js"></script>
<script src="js/knob.js"></script>
<script src="js/custom-script.js"></script>

</body>
</html>

