<!DOCTYPE html>
<html lang="en">

<head>

<?php
// Include database configuration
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

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$posts_per_page = 6;
$offset = ($page - 1) * $posts_per_page;
$categoryFilter = isset($_GET['category']) ? trim($_GET['category']) : '';

$page_title = !empty($categoryFilter) ? "Alpha Planet Bridge | News - " . htmlspecialchars($categoryFilter) : "Alpha Planet Bridge | News";
$page_description = "Stay updated with the latest news and updates from Alpha Planet Bridge.";

// Fetch blog posts from database
try {
    $db = getDB();
    
    // Build query with optional category filter
    $whereClause = "WHERE status = 'published'";
    $params = [];
    
    if (!empty($categoryFilter)) {
        $whereClause .= " AND category = :category";
        $params[':category'] = $categoryFilter;
    }
    
    // Get total count of published posts
    $countSql = "SELECT COUNT(*) as total FROM blog_post " . $whereClause;
    $countStmt = $db->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalPosts = $countStmt->fetch()['total'];
    $totalPages = ceil($totalPosts / $posts_per_page);
    
    // Fetch posts for current page
    $sql = "
        SELECT * FROM blog_post 
        $whereClause
        ORDER BY created_at DESC 
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $posts_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
    // Get categories for sidebar
    $catStmt = $db->prepare("
        SELECT category, COUNT(*) as count 
        FROM blog_post 
        WHERE status = 'published' 
        GROUP BY category 
        ORDER BY count DESC
    ");
    $catStmt->execute();
    $categories = $catStmt->fetchAll();
    
    // Get recent posts for sidebar
    $recentStmt = $db->prepare("
        SELECT id, title, featured_image, created_at 
        FROM blog_post 
        WHERE status = 'published' 
        ORDER BY created_at DESC 
        LIMIT 4
    ");
    $recentStmt->execute();
    $recentPosts = $recentStmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Blog page error: " . $e->getMessage());
    $posts = [];
    $categories = [];
    $recentPosts = [];
    $totalPages = 0;
}

include 'includes/header.php';
?>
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
            <div class="faded-text light"><div class="f-text"><span>news</span></div></div>
            <div class="auto-container">
                <div class="inner-container clearfix">
                    <h1>news feeds</h1>
                    <div class="page-nav">
                        <ul class="bread-crumb clearfix">
                            <li><a href="index.php">Home</a></li>
                            <li class="active">news</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!--End Banner Section -->

    <div class="sidebar-page-container">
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
            <div class="row clearfix">
                
                <!--Content Side-->
                <div class="content-side col-lg-8 col-md-12 col-sm-12">
                    <div class="content-inner">
                        <div class="blog-posts">
                            <?php if (empty($posts)): ?>
                                <div class="news-block-five wow fadeInUp" data-wow-delay="0ms">
                                    <div class="inner-box">
                                        <div class="lower-box">
                                            <h3>No blog posts found</h3>
                                            <div class="text">Please check back later for updates.</div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <?php 
                                $delay = 0;
                                foreach ($posts as $index => $post): 
                                    $delay += 100;
                                    $postDate = date('jS F Y', strtotime($post['created_at']));
                                    // Get excerpt, or strip HTML from content if excerpt is empty
                                    if (!empty($post['excerpt'])) {
                                        $postExcerpt = $post['excerpt'];
                                    } else {
                                        $contentText = strip_tags($post['content']);
                                        $postExcerpt = strlen($contentText) > 150 ? substr($contentText, 0, 150) . '...' : $contentText;
                                    }
                                    $featuredImage = !empty($post['featured_image']) ? normalizeImagePath($post['featured_image']) : 'images/resource/news-image-11.jpg';
                                    $authorImage = !empty($post['author_image']) ? normalizeImagePath($post['author_image']) : 'images/resource/author-image-8.png';
                                    $hasImage = !empty($post['featured_image']);
                                ?>
                                <!--News Block-->
                                <div class="news-block-five <?php echo !$hasImage ? 'with-border' : ''; ?> wow fadeInUp" data-wow-delay="<?php echo $delay; ?>ms">
                                    <div class="inner-box">
                                        <?php if ($hasImage): ?>
                                        <div class="image-box">
                                            <figure class="image">
                                                <a href="blog-single.php?id=<?php echo $post['id']; ?>">
                                                    <img src="<?php echo htmlspecialchars($featuredImage); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                                </a>
                                            </figure>
                                        </div>
                                        <?php endif; ?>
                                        <div class="lower-box">
                                            <div class="category"><a href="blog.php?category=<?php echo urlencode($post['category']); ?>"><?php echo htmlspecialchars($post['category']); ?></a></div>
                                            <h3><a href="blog-single.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h3>
                                            <div class="post-meta">
                                                <ul class="clearfix">
                                                    <li class="date"><span class="icon flaticon-user-3"></span> <a href="#"><?php echo number_format($post['views']); ?> Views</a></li>
                                                    <li class="author"><span class="icon flaticon-calendar-4"></span> <a href="#"><?php echo $postDate; ?></a></li>
                                                </ul>
                                            </div>
                                            <div class="text"><?php echo htmlspecialchars($postExcerpt); ?></div>
                                            <div class="lower-link clearfix">
                                                <div class="posted-by">
                                                    <?php if (!empty($authorImage)): ?>
                                                    <div class="author-thumb"><img src="<?php echo htmlspecialchars($authorImage); ?>" alt="<?php echo htmlspecialchars($post['author_name']); ?>"></div>
                                                    <?php endif; ?>
                                                    <div class="author-name">by <strong><?php echo htmlspecialchars($post['author_name']); ?></strong></div>
                                                </div>
                                                <div class="more-link">
                                                    <a href="blog-single.php?id=<?php echo $post['id']; ?>"><span class="icon flaticon-right-arrow-1"></span> Read More</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <!--Pagination-->
                        <?php if ($totalPages > 1): 
                            $queryParams = [];
                            if (!empty($categoryFilter)) {
                                $queryParams[] = 'category=' . urlencode($categoryFilter);
                            }
                            $queryString = !empty($queryParams) ? '&' . implode('&', $queryParams) : '';
                        ?>
                        <div class="pagination-box text-center">
                            <!--Styled Pagination-->
                            <ul class="styled-pagination clearfix">
                                <?php if ($page > 1): ?>
                                <li><a href="blog.php?page=<?php echo $page - 1; echo $queryString; ?>"><span class="icon fa fa-angle-double-left"></span></a></li>
                                <?php endif; ?>
                                
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                
                                if ($startPage > 1): ?>
                                    <li><a href="blog.php?page=1<?php echo $queryString; ?>">1</a></li>
                                    <?php if ($startPage > 2): ?>
                                        <li><a href="#">...</a></li>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                    <li><a href="blog.php?page=<?php echo $i; echo $queryString; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a></li>
                                <?php endfor; ?>
                                
                                <?php if ($endPage < $totalPages): ?>
                                    <?php if ($endPage < $totalPages - 1): ?>
                                        <li><a href="#">...</a></li>
                                    <?php endif; ?>
                                    <li><a href="blog.php?page=<?php echo $totalPages; echo $queryString; ?>"><?php echo $totalPages; ?></a></li>
                                <?php endif; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <li><a href="blog.php?page=<?php echo $page + 1; echo $queryString; ?>"><span class="icon fa fa-angle-double-right"></span></a></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!--Sidebar Side-->
                <div class="sidebar-side col-lg-4 col-md-12 col-sm-12">
                    <aside class="sidebar">

                    
                    <div class="sidebar-widget cat-widget wow fadeInUp" data-wow-delay="0ms">
                            <div class="widget-inner">
                                <div class="sidebar-title">
                                    <h4>Categories</h4>
                                </div>
                                <?php if (!empty($categories)): ?>
                                <ul class="cat-links clearfix">
                                    <?php foreach ($categories as $cat): ?>
                                    <li><a href="blog.php?category=<?php echo urlencode($cat['category']); ?>"><span class="ttl"><?php echo htmlspecialchars($cat['category']); ?></span><span class="count"><?php echo $cat['count']; ?></span></a></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php else: ?>
                                <ul class="cat-links clearfix">
                                    <li><a href="#"><span class="ttl">Business</span><span class="count">0</span></a></li>
                                </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!--Posts-->
                        <div class="sidebar-widget recent-posts wow fadeInUp" data-wow-delay="0ms">
                            <div class="widget-inner">
                                <div class="sidebar-title">
                                    <h4>Popular Feeds</h4>
                                </div>

                                <div class="recent-posts-box">
                                    <?php if (!empty($recentPosts)): ?>
                                        <?php foreach ($recentPosts as $recentPost): 
                                            $recentPostDate = date('jS F Y', strtotime($recentPost['created_at']));
                                            $recentImage = !empty($recentPost['featured_image']) ? normalizeImagePath($recentPost['featured_image']) : 'images/resource/post-thumb-6.png';
                                        ?>
                                        <div class="post">
                                            <div class="inner">
                                                <figure class="post-thumb">
                                                    <img src="<?php echo htmlspecialchars($recentImage); ?>" alt="<?php echo htmlspecialchars($recentPost['title']); ?>">
                                                    <a href="blog-single.php?id=<?php echo $recentPost['id']; ?>" class="overlink"><span class="icon flaticon-zoom-in"></span></a>
                                                </figure>
                                                <h5 class="title"><a href="blog-single.php?id=<?php echo $recentPost['id']; ?>"><?php echo htmlspecialchars($recentPost['title']); ?></a></h5>
                                                <div class="post-date"><span class="icon flaticon-calendar-4"></span> <?php echo $recentPostDate; ?></div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="post">
                                            <div class="inner">
                                                <div class="text">No recent posts available.</div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                       

                        <div class="sidebar-widget social-widget wow fadeInUp" data-wow-delay="0ms">
                            <div class="widget-inner">
                                <div class="sidebar-title">
                                    <h4>Never Miss News</h4>
                                </div>
                                <div class="social-links">
                                    <ul class="clearfix">
                                        <li><a href="#"><span class="fab fa-facebook-f"></span></a></li>
                                        <li><a href="#"><span class="fab fa-twitter"></span></a></li>
                                        <li><a href="#"><span class="fab fa-linkedin-in"></span></a></li>
                                        <li><a href="#"><span class="fab fa-instagram"></span></a></li>
                                        <li><a href="#"><span class="fab fa-youtube"></span></a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        

                      

                        <div class="sidebar-widget advert-widget wow fadeInUp" data-wow-delay="0ms">
                            <figure class="advert-image"><a href="#"><img src="images/resource/ad-image.jpg" alt=""></a></figure>
                        </div>

                    </aside>
                </div>
                
            </div>
        </div>
    </div>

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
<script src="js/isotope.js"></script>
<script src="js/appear.js"></script>
<script src="js/wow.js"></script>
<script src="js/element-in-view.js"></script>
<script src="js/custom-script.js"></script>

</body>

</html>