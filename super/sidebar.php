<?php
// Get current page filename
$current_page = basename($_SERVER['PHP_SELF']);

// Determine which menus should be expanded
$package_pages = ['package_purchases.php', 'approved_packages.php'];
$blog_pages = ['blog-index.php', 'blog-add.php'];
$contact_pages = ['contact.php', 'contact-replied.php'];
$settings_pages = ['country.php', 'bank_accounts.php', 'package_settings.php'];
$member_pages = ['members.php', 'members-new.php', 'user_passwords.php'];
$rank_pages = ['rank_overview.php', 'rank_processing.php', 'rank_diagnostic.php', 'fix_ranks.php', 'rank_levels.php'];
$show_ranks = in_array($current_page, $rank_pages);

$show_packages = in_array($current_page, $package_pages);
$show_blog = in_array($current_page, $blog_pages);
$show_contact = in_array($current_page, $contact_pages);
$show_settings = in_array($current_page, $settings_pages);
$show_members = in_array($current_page, $member_pages);
?>
                  <!-- ========== Topbar Start ========== -->

                  <div class="navbar-custom">
                      <div class="topbar container-fluid">
                          <div class="d-flex align-items-center gap-1">

                              <!-- Topbar Brand Logo -->
                          

                              <!-- Sidebar Menu Toggle Button -->
                              <button class="button-toggle-menu">
                                  <i class="ri-menu-line"></i>
                              </button>

                              <!-- Horizontal Menu Toggle Button -->
                              <button class="navbar-toggle" data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
                                  <div class="lines">
                                      <span></span>
                                      <span></span>
                                      <span></span>
                                  </div>
                              </button>

                              <!-- Topbar Search Form -->
                              <div class=   "app-search d-none d-lg-block">
                                  <form>
                                      <div class="input-group">
                                          <input type="search" class="form-control" placeholder="Search...">
                                          <span class="ri-search-line search-icon text-muted"></span>
                                      </div>
                                  </form>
                              </div>
                          </div>

                          <ul class="topbar-menu d-flex align-items-center gap-3">
                              <!-- menu and search -->
                              <li class="dropdown d-lg-none">
                                  <a class="nav-link dropdown-toggle arrow-none" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                                      <i class="ri-search-line fs-22"></i>
                                  </a>
                                  <div class="dropdown-menu dropdown-menu-animated dropdown-lg p-0">
                                      <form class="p-3">
                                          <input type="search" class="form-control" placeholder="Search ..." aria-label="Recipient's username">
                                      </form>
                                  </div>
                              </li>

                             

                              <!-- dark mode -->
                              <li class="d-none d-sm-inline-block">
                                  <div class="nav-link" id="light-dark-mode">
                                      <i class="ri-moon-line fs-22"></i>
                                  </div>
                              </li>

                              <!--  profile -->
                              <li class="dropdown">
                                  <a class="nav-link dropdown-toggle arrow-none nav-user" data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                                      <span class="account-user-avatar">
                                          <img src="assets/images/favicon.png" alt="user-image" width="32" class="rounded-circle">
                                      </span>
                                      <span class="d-lg-block d-none">
                                          <h5 class="my-0 fw-normal">Admin <i class="ri-arrow-down-s-line d-none d-sm-inline-block align-middle"></i></h5>
                                      </span>
                                  </a>
                                  <div class="dropdown-menu dropdown-menu-end dropdown-menu-animated profile-dropdown">
                                      <!-- item-->
                                      <div class=" dropdown-header noti-title">
                                          <h6 class="text-overflow m-0">Welcome !</h6>
                                      </div>

                                      <!-- item-->
                                      <a href="account.php" class="dropdown-item">
                                          <i class="ri-account-circle-line fs-18 align-middle me-1"></i>
                                          <span>My Account</span>
                                      </a>

                                   

                                      <!-- item-->
                                      <a href="auth-logout.php" class="dropdown-item">
                                          <i class="ri-logout-box-line fs-18 align-middle me-1"></i>
                                          <span>Logout</span>
                                      </a>
                                  </div>
                              </li>
                          </ul>
                      </div>
                  </div>



                  <!-- ========== Left Sidebar Start ========== -->

                  <div class="leftside-menu">

                      <!-- Brand Logo Light --> 

                      <a href="index.php" class="logo logo-light" >
                          <span class="logo-lg">
                              <img src="assets/images/footer_logo.png" alt="logo" style="height: 60px;">
                          </span>
                          <span class="logo-sm">
                              <img src="assets/images/footer_logo.png" alt="small logo" style="height: 60px;">
                          </span>
                      </a>

                      <!-- Brand Logo Dark -->
                      <a href="index.php" class="logo logo-dark">
                          <span class="logo-lg">
                              <img src="assets/images/footer_logo.png" alt="dark logo">
                          </span>
                          <span class="logo-sm">
                              <img src="assets/images/footer_logo.png" alt="small logo">
                          </span>
                      </a>

                      <!-- Sidebar -left -->
                      <div class="h-100" id="leftside-menu-container" data-simplebar>

                          <!--- Sidemenu -->
                        
                          <ul class="side-nav">
                          <li class="side-nav-item">
                                  <a href="index.php" aria-expanded="false" aria-controls="sidebarPagesAuth" class="side-nav-link">
                                      <i class="ri-group-2-line"></i>
                                      <span> Dashboard </span>
                                      <span class="menu-arrow"></span>
                                  </a>
                              </li>
                    
                            
                               <!-- MLM Members -->
                               <li class="side-nav-item">
                                  <a href="#sidebarMembers" data-bs-toggle="collapse" aria-expanded="<?php echo $show_members ? 'true' : 'false'; ?>" aria-controls="sidebarMembers" class="side-nav-link <?php echo $show_members ? '' : 'collapsed'; ?>">
                                      <i class="ri-group-2-line"></i>
                                      <span>MLM Members</span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_members ? 'show' : ''; ?>" id="sidebarMembers">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="members.php" class="side-nav-link <?php echo ($current_page == 'members.php') ? 'active' : ''; ?>">
                                                  <i class="ri-list-check-2"></i>
                                                  <span>All Members</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="members-new.php" class="side-nav-link <?php echo ($current_page == 'members-new.php') ? 'active' : ''; ?>">
                                                  <i class="ri-user-add-line"></i>
                                                  <span>New Members (Zero Points)</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="user_passwords.php" class="side-nav-link <?php echo ($current_page == 'user_passwords.php') ? 'active' : ''; ?>">
                                                  <i class="ri-lock-password-line"></i>
                                                  <span>User Passwords</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>
                              
                              <!-- Rank Management -->
                              <li class="side-nav-item">
                                  <a href="#sidebarRanks" data-bs-toggle="collapse" aria-expanded="<?php echo $show_ranks ? 'true' : 'false'; ?>" aria-controls="sidebarRanks" class="side-nav-link <?php echo $show_ranks ? '' : 'collapsed'; ?>">
                                      <i class="ri-award-line"></i>
                                      <span>Rank Management</span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_ranks ? 'show' : ''; ?>" id="sidebarRanks">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="rank_levels.php" class="side-nav-link <?php echo ($current_page == 'rank_levels.php') ? 'active' : ''; ?>">
                                                  <i class="ri-list-check"></i>
                                                  <span>Rank Levels & Users</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="rank_processing.php" class="side-nav-link <?php echo ($current_page == 'rank_processing.php') ? 'active' : ''; ?>">
                                                  <i class="ri-refresh-line"></i>
                                                  <span>Rank Processing</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="rank_diagnostic.php" class="side-nav-link <?php echo ($current_page == 'rank_diagnostic.php') ? 'active' : ''; ?>">
                                                  <i class="ri-search-line"></i>
                                                  <span>Rank Diagnostic</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="fix_ranks.php" class="side-nav-link <?php echo ($current_page == 'fix_ranks.php') ? 'active' : ''; ?>">
                                                  <i class="ri-tools-line"></i>
                                                  <span>Fix Rank Issues</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>
                              
                              <!-- Package Purchases -->
                              <li class="side-nav-item">
                                  <a href="#sidebarPackages" data-bs-toggle="collapse" aria-expanded="<?php echo $show_packages ? 'true' : 'false'; ?>" aria-controls="sidebarPackages" class="side-nav-link <?php echo $show_packages ? '' : 'collapsed'; ?>">
                                      <i class="ri-shopping-bag-line"></i>
                                      <span>Package Purchases</span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_packages ? 'show' : ''; ?>" id="sidebarPackages">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="package_purchases.php" class="side-nav-link <?php echo ($current_page == 'package_purchases.php') ? 'active' : ''; ?>">
                                                  <i class="ri-list-check-2"></i>
                                                  <span>All Purchases</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="approved_packages.php" class="side-nav-link <?php echo ($current_page == 'approved_packages.php') ? 'active' : ''; ?>">
                                                  <i class="ri-check-double-line"></i>
                                                  <span>Approved Packages</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>
                              
                              <!-- Wallets -->
                               <!-- <li class="side-nav-item">
                                  <a href="#" aria-expanded="false" aria-controls="sidebarPagesAuth" class="side-nav-link">
                                      <i class="ri-wallet-line"></i>
                                      <span>Wallets</span>
                                      <span class="menu-arrow"></span>
                                  </a>
                              </li> -->
                              
                              
                              <!-- Blog Management -->
                              <li class="side-nav-item">
                                  <a href="#sidebarBlog" data-bs-toggle="collapse" aria-expanded="<?php echo $show_blog ? 'true' : 'false'; ?>" aria-controls="sidebarBlog" class="side-nav-link <?php echo $show_blog ? '' : 'collapsed'; ?>">
                                      <i class="ri-article-line"></i>
                                      <span> Blog Management </span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_blog ? 'show' : ''; ?>" id="sidebarBlog">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="blog-index.php" class="side-nav-link <?php echo ($current_page == 'blog-index.php') ? 'active' : ''; ?>">
                                                  <i class="ri-list-check-2"></i>
                                                  <span>All Posts</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="blog-add.php" class="side-nav-link <?php echo ($current_page == 'blog-add.php') ? 'active' : ''; ?>">
                                                  <i class="ri-add-line"></i>
                                                  <span>Add New Post</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>

                              <!-- contact Us -->
                              <li class="side-nav-item">
                                  <a href="#sidebarContact" data-bs-toggle="collapse" aria-expanded="<?php echo $show_contact ? 'true' : 'false'; ?>" aria-controls="sidebarContact" class="side-nav-link <?php echo $show_contact ? '' : 'collapsed'; ?>">
                                      <i class="ri-article-line"></i>
                                      <span> Contact Us </span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_contact ? 'show' : ''; ?>" id="sidebarContact">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="contact.php" class="side-nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>">
                                                  <i class="ri-list-check-2"></i>
                                                  <span>New Messages</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="contact-replied.php" class="side-nav-link <?php echo ($current_page == 'contact-replied.php') ? 'active' : ''; ?>">
                                                  <i class="ri-add-line"></i>
                                                  <span>Replied Messages</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>
                              <!-- Settings -->
                              <li class="side-nav-item">
                                  <a href="#sidebarSettings" data-bs-toggle="collapse" aria-expanded="<?php echo $show_settings ? 'true' : 'false'; ?>" aria-controls="sidebarSettings" class="side-nav-link <?php echo $show_settings ? '' : 'collapsed'; ?>">
                                      <i class="ri-settings-3-line"></i>
                                      <span>Settings</span>
                                      <span class="menu-arrow"></span>
                                  </a>
                                  <div class="collapse <?php echo $show_settings ? 'show' : ''; ?>" id="sidebarSettings">
                                      <ul class="side-nav-second-level">
                                          <li class="side-nav-item">
                                              <a href="country.php" class="side-nav-link <?php echo ($current_page == 'country.php') ? 'active' : ''; ?>">
                                                  <i class="ri-global-line"></i>
                                                  <span>Country</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="bank_accounts.php" class="side-nav-link <?php echo ($current_page == 'bank_accounts.php') ? 'active' : ''; ?>">
                                                  <i class="ri-bank-line"></i>
                                                  <span>Bank Accounts</span>
                                              </a>
                                          </li>
                                          <li class="side-nav-item">
                                              <a href="package_settings.php" class="side-nav-link <?php echo ($current_page == 'package_settings.php') ? 'active' : ''; ?>">
                                                  <i class="ri-price-tag-3-line"></i>
                                                  <span>Package Settings</span>
                                              </a>
                                          </li>
                                      </ul>
                                  </div>
                              </li>
                              
                              <!-- Subscription Renewals -->
                              <li class="side-nav-item">
                                  <a href="subscription_renewals.php" class="side-nav-link <?php echo ($current_page == 'subscription_renewals.php') ? 'active' : ''; ?>">
                                      <i class="ri-refresh-line"></i>
                                      <span>Subscription Renewals</span>
                                  </a>
                              </li>

                              <!-- Commission Approval -->
                              <li class="side-nav-item">
                                  <a href="commission_approval.php" class="side-nav-link <?php echo ($current_page == 'commission_approval.php') ? 'active' : ''; ?>">
                                      <i class="ri-money-dollar-circle-line"></i>
                                      <span>Commission Approval</span>
                                  </a>
                              </li>
                              
                              <!-- Error Logs -->
                              <li class="side-nav-item">
                                  <a href="error_logs.php" class="side-nav-link <?php echo ($current_page == 'error_logs.php') ? 'active' : ''; ?>">
                                      <i class="ri-file-warning-line"></i>
                                      <span>Error Logs</span>
                                  </a>
                              </li>
                              
                              <!-- Support Tickets -->
                              <li class="side-nav-item">
                                  <a href="support_tickets.php" class="side-nav-link <?php echo ($current_page == 'support_tickets.php') ? 'active' : ''; ?>">
                                      <i class="ri-customer-service-line"></i>
                                      <span>Support Tickets</span>
                                  </a>
                              </li>

                          </ul>
                          <div class="clearfix"></div>
                      </div>
                  </div>