<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<header class="main-header header-style-one">

        <!-- Header Upper -->
        <div class="header-upper">
            <div class="auto-container clearfix">
                <div class="inner clearfix">
                    <!--Logo-->
                    <div class="logo-box">
                        <div class="logo"><a href="index.php" title="Alpha Planet Bridge - Empowering Global Entrepreneurs"><img src="images/logo.png" alt="Alpha Planet Bridge" title="Alpha Planet Bridge"></a></div>
                    </div>
                    <div class="nav-content clearfix">
                        <div class="nav-outer clearfix">
                            <!--Mobile Navigation Toggler-->
                            <div class="mobile-nav-toggler"><span class="icon flaticon-menu"></span></div>

                            <!-- Main Menu -->
                            <nav class="main-menu navbar-expand-md navbar-light">
                                <div class="collapse navbar-collapse show clearfix">
                                    <ul class="navigation clearfix">
                                        <li class=" <?php echo $currentPage === 'index.php' || $currentPage === 'index.php' ? 'current' : ''; ?>"><a href="index.php">Home</a>
                                           
                                        </li>
                                        <li class="<?php echo $currentPage === 'about.php' ? 'current' : ''; ?>"><a href="about.php">About</a>
                                           
                                        </li>
                                        <!-- <li class="dropdown <?php echo in_array($currentPage, ['services.html','services-2.html']) ? 'current' : ''; ?>"><a href="services.html">Services</a>
                                            <ul>
                                                <li><a href="services.html">Services Type 01</a></li>
												<li><a href="services-2.html">Services Type 02</a></li>
                                            </ul>
                                        </li> -->
                                        <!-- <li class="dropdown <?php echo in_array($currentPage, ['portfolio.html','portfolio-2.html','portfolio-single.html']) ? 'current' : ''; ?>"><a href="portfolio.html">Portfolio</a>
                                            <ul>
                                                <li><a href="portfolio.html">Portfolio Default</a></li>
                                                <li><a href="portfolio-2.html">Portfolio Masonry</a></li>
                                                <li><a href="portfolio-single.html">Portfolio Single</a></li>
                                            </ul>
                                        </li> -->
                                        <li class=" <?php echo in_array($currentPage, ['blog.php']) ? 'current' : ''; ?>"><a href="blog.php">News</a>
                                           
                                        </li>
                                        <li class="<?php echo $currentPage === 'opportunities.php' ? 'current' : ''; ?>"><a href="opportunities.php">Opportunities</a></li>
								            <li class="<?php echo $currentPage === 'contact.php' ? 'current' : ''; ?>"><a href="contact.php">Contact</a></li>
								            <li class="<?php echo $currentPage === 'users/login.php' ? 'current' : ''; ?>"><a href="users/login.php">Login</a></li>

                                    </ul>
                                </div>
                            </nav>
                        </div>
                    </div>

                    <!--Other Links-->
                    <div class="other-links clearfix">
                        <!--Nav Toggler-->
                        <div class="max-nav-toggler">
                            <button class="theme-btn toggle-btn"><span class="flaticon-menu-2"></span></button>
                        </div>

                        <!--Search Btn-->
                        <div class="search-btn">
                            <button type="button" class="theme-btn search-toggler"><span class="icon flaticon-loupe-2"></span></button>
                        </div>

                        

                    </div>

                </div>
            </div>
        </div>
        <!--End Header Upper-->

        <!-- Mobile Menu  -->
        <div class="mobile-menu">
            <div class="menu-backdrop"></div>
            <div class="close-btn"><span class="icon flaticon-targeting-cross"></span></div>
            
            <nav class="menu-box">
                <div class="nav-logo"><a href="index.html"><img src="images/logo.png" alt="Alpha Planet Bridge" title="Alpha Planet Bridge"></a></div>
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