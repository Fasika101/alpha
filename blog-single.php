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

// Get blog post ID from URL
$postId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch blog post from database
$post = null;
$relatedPosts = [];
$prevPost = null;
$nextPost = null;

try {
    $db = getDB();
    
    // Fetch the blog post
    $stmt = $db->prepare("
        SELECT * FROM blog_post 
        WHERE id = ? AND status = 'published'
    ");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if ($post) {
        // Increment view count
        $updateStmt = $db->prepare("UPDATE blog_post SET views = views + 1 WHERE id = ?");
        $updateStmt->execute([$postId]);
        
        // Update page title and description
        $page_title = htmlspecialchars($post['title']) . " | Alpha Planet Bridge";
        $page_description = !empty($post['excerpt']) ? htmlspecialchars($post['excerpt']) : "Read the full article from Alpha Planet Bridge.";
        
        // Get related posts (same category, excluding current post)
        $relatedStmt = $db->prepare("
            SELECT id, title, featured_image, excerpt, content, created_at, views
            FROM blog_post 
            WHERE category = ? AND id != ? AND status = 'published'
            ORDER BY created_at DESC 
            LIMIT 2
        ");
        $relatedStmt->execute([$post['category'], $postId]);
        $relatedPosts = $relatedStmt->fetchAll();
        
        // Get previous post
        $prevStmt = $db->prepare("
            SELECT id, title FROM blog_post 
            WHERE id < ? AND status = 'published'
            ORDER BY id DESC 
            LIMIT 1
        ");
        $prevStmt->execute([$postId]);
        $prevPost = $prevStmt->fetch();
        
        // Get next post
        $nextStmt = $db->prepare("
            SELECT id, title FROM blog_post 
            WHERE id > ? AND status = 'published'
            ORDER BY id ASC 
            LIMIT 1
        ");
        $nextStmt->execute([$postId]);
        $nextPost = $nextStmt->fetch();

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
    } else {
        $page_title = "Post Not Found | Alpha Planet Bridge";
        $page_description = "The blog post you are looking for could not be found.";
    }
} catch (PDOException $e) {
    error_log("Blog single page error: " . $e->getMessage());
    $post = null;
    $recentPosts = [];
}

include 'includes/header.php';
?>
<title><?php echo isset($page_title) ? $page_title : "Alpha Planet Bridge | News Details"; ?></title>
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
            <div class="faded-text light"><div class="f-text"><span>details</span></div></div>
            <div class="auto-container">
                <div class="inner-container clearfix">
                    <h1><?php echo $post ? htmlspecialchars($post['title']) : 'news details'; ?></h1>
                    <div class="page-nav">
                        <ul class="bread-crumb clearfix">
                            <li><a href="index.php">Home</a></li>
                            <li><a href="blog.php">News</a></li>
                            <?php if ($post): ?>
                            <li class="active"><?php echo htmlspecialchars($post['title']); ?></li>
                            <?php else: ?>
                            <li class="active">Post Not Found</li>
                            <?php endif; ?>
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
                            <?php if (!$post): ?>
                                <!--Post Not Found-->
                                <div class="news-post-detail">
                                    <div class="inner-box">
                                        <div class="content-box">
                                            <h2>Post Not Found</h2>
                                            <div class="text">
                                                <p>The blog post you are looking for could not be found. It may have been removed or the URL is incorrect.</p>
                                                <p><a href="blog.php" class="theme-btn btn-style-one">Back to Blog</a></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: 
                                $postDate = date('jS F Y', strtotime($post['created_at']));
                                $featuredImage = !empty($post['featured_image']) ? normalizeImagePath($post['featured_image']) : 'images/resource/news-image-16.jpg';
                                $authorImage = !empty($post['author_image']) ? normalizeImagePath($post['author_image']) : 'images/resource/author-image-10.jpg';
                            ?>
                            <!--News Block-->
                            <div class="news-post-detail">
                                <div class="inner-box">
                                    <div class="content-box">
                                        <div class="category"><a href="blog.php?category=<?php echo urlencode($post['category']); ?>"><?php echo htmlspecialchars($post['category']); ?></a></div>
                                        <h2><?php echo htmlspecialchars($post['title']); ?></h2>
                                        <div class="post-meta">
                                            <ul class="clearfix">
                                                <li class="date"><span class="icon flaticon-user-3"></span> <a href="#"><?php echo number_format($post['views']); ?> Views</a></li>
                                                <li class="author"><span class="icon flaticon-calendar-4"></span> <a href="#"><?php echo $postDate; ?></a></li>
                                            </ul>
                                        </div>
                                        
                                        <?php if (!empty($post['featured_image'])): ?>
                                        <div class="image-box">
                                            <figure class="image"><img src="<?php echo htmlspecialchars($featuredImage); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>"></figure>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="text">
                                            <?php 
                                            // Output HTML content directly (already formatted by Summernote editor)
                                            echo $post['content'];
                                            ?>
                                        </div>
                                    </div>
                                    <div class="lower-info clearfix">
                                        <div class="related-tags">
                                            <h5>Related Tags</h5>
                                            <ul>
                                                <li><a href="blog.php?category=<?php echo urlencode($post['category']); ?>"><?php echo htmlspecialchars($post['category']); ?></a></li>
                                                <li><a href="blog.php">All Posts</a></li>
                                            </ul>
                                        </div>
                                        <div class="share-post">
                                            <h5>Social Share</h5>
                                            <div class="social-links">
                                                <?php 
                                                $shareUrl = urlencode("http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
                                                $shareTitle = urlencode($post['title']);
                                                ?>
                                                <ul class="clearfix">
                                                    <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank"><span class="fab fa-facebook-f"></span></a></li>
                                                    <li><a href="https://twitter.com/intent/tweet?url=<?php echo $shareUrl; ?>&text=<?php echo $shareTitle; ?>" target="_blank"><span class="fab fa-twitter"></span></a></li>
                                                    <li><a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo $shareUrl; ?>&title=<?php echo $shareTitle; ?>" target="_blank"><span class="fab fa-linkedin-in"></span></a></li>
                                                    <li><a href="https://www.instagram.com/" target="_blank"><span class="fab fa-instagram"></span></a></li>
                                                    <li><a href="https://www.youtube.com/" target="_blank"><span class="fab fa-youtube"></span></a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="post-controls alternate">
                                        <div class="inner clearfix">
                                            <?php if ($prevPost): ?>
                                            <div class="control prev-post">
                                                <div class="subtitle">Prev Post</div>
                                                <h4><?php echo htmlspecialchars($prevPost['title']); ?></h4>
                                                <a href="blog-single.php?id=<?php echo $prevPost['id']; ?>" class="overlink"></a>
                                            </div>
                                            <?php else: ?>
                                            <div class="control prev-post">
                                                <div class="subtitle">Prev Post</div>
                                                <h4>No Previous Post</h4>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($nextPost): ?>
                                            <div class="control next-post">
                                                <div class="subtitle">Next Post</div>
                                                <h4><?php echo htmlspecialchars($nextPost['title']); ?></h4>
                                                <a href="blog-single.php?id=<?php echo $nextPost['id']; ?>" class="overlink"></a>
                                            </div>
                                            <?php else: ?>
                                            <div class="control next-post">
                                                <div class="subtitle">Next Post</div>
                                                <h4>No Next Post</h4>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="see-all"><a href="blog.php"><span class="flaticon-shape"></span></a></div>
                                        </div>
                                    </div>

                                    <?php if (!empty($relatedPosts)): ?>
                                    <div class="related-news">
                                        <div class="related-inner clearfix">
                                            <div class="group-title"><h4>Related Posts</h4></div>
                                            <div class="row clearfix">
                                                <?php foreach ($relatedPosts as $relatedPost): 
                                                    $relatedDate = date('jS F Y', strtotime($relatedPost['created_at']));
                                                    $relatedImage = !empty($relatedPost['featured_image']) ? normalizeImagePath($relatedPost['featured_image']) : 'images/resource/news-image-18.jpg';
                                                    $relatedContent = !empty($relatedPost['content']) ? $relatedPost['content'] : '';
                                                    // Get excerpt, or strip HTML from content if excerpt is empty
                                                    if (!empty($relatedPost['excerpt'])) {
                                                        $relatedExcerpt = $relatedPost['excerpt'];
                                                    } else {
                                                        $contentText = strip_tags($relatedContent);
                                                        $relatedExcerpt = strlen($contentText) > 50 ? substr($contentText, 0, 50) . '...' : $contentText;
                                                    }
                                                ?>
                                                <div class="related-post col-md-6 col-sm-12">
                                                    <div class="inner">
                                                        <figure class="image">
                                                            <a href="blog-single.php?id=<?php echo $relatedPost['id']; ?>">
                                                                <img src="<?php echo htmlspecialchars($relatedImage); ?>" alt="<?php echo htmlspecialchars($relatedPost['title']); ?>">
                                                            </a>
                                                        </figure>
                                                        <div class="lower">
                                                            <div class="related-meta">
                                                                <ul class="clearfix">
                                                                    <li class="author"><span class="icon flaticon-calendar-4"></span> <a href="#"><?php echo $relatedDate; ?></a></li>
                                                                </ul>
                                                            </div>
                                                            <h5><a href="blog-single.php?id=<?php echo $relatedPost['id']; ?>"><?php echo htmlspecialchars($relatedPost['title']); ?></a></h5>
                                                            <div class="text"><?php echo htmlspecialchars($relatedExcerpt); ?></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <div class="author-box">
                                        <div class="author-inner">
                                            <?php if (!empty($authorImage)): ?>
                                            <figure class="author-image">
                                                <a href="#"><img src="<?php echo htmlspecialchars($authorImage); ?>" alt="<?php echo htmlspecialchars($post['author_name']); ?>"></a>
                                            </figure>
                                            <?php endif; ?>
                                            <div class="author-content">
                                                <div class="subtitle">Written by</div>
                                                <h3><?php echo htmlspecialchars($post['author_name']); ?></h3>
                                                <div class="text"><?php echo htmlspecialchars($post['author_name']); ?> is a contributor to Alpha Planet Bridge, sharing insights about MLM networking, investment opportunities, and entrepreneurial success stories.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                  
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!--Sidebar Side-->
                <div class="sidebar-side col-lg-4 col-md-12 col-sm-12">
                    <aside class="sidebar">

                 
                      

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
                                            $recentImage = !empty($recentPost['featured_image']) ? $recentPost['featured_image'] : 'images/resource/post-thumb-6.png';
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
<script src="js/isotope.js"></script>
<script src="js/appear.js"></script>
<script src="js/wow.js"></script>
<script src="js/element-in-view.js"></script>
<script src="js/custom-script.js"></script>

</body>

</html>