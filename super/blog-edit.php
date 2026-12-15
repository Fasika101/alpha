<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

// Get blog post ID
$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id == 0) {
    header('location:blog-index.php');
    exit;
}

// Fetch blog post data
$query = "SELECT * FROM blog_post WHERE id = ?";
$stmt = mysqli_prepare($connection, $query);
mysqli_stmt_bind_param($stmt, "i", $post_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$blog_post = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$blog_post) {
    header('location:blog-index.php');
    exit;
}

// Handle form submission
if ($_POST) {
    $title = mysqli_real_escape_string($connection, $_POST['title']);
    $excerpt = mysqli_real_escape_string($connection, $_POST['excerpt']);
    $content = mysqli_real_escape_string($connection, $_POST['content']);
    $featured_image = mysqli_real_escape_string($connection, $_POST['featured_image']);
    $author_name = mysqli_real_escape_string($connection, $_POST['author_name']);
    $categories = isset($_POST['categories']) ? mysqli_real_escape_string($connection, $_POST['categories']) : '';
    $published_date = $_POST['published_date'];
    $status = $_POST['status'];
    
    // Generate slug from title
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    
    $update_query = "UPDATE blog_post SET title = ?, slug = ?, excerpt = ?, content = ?, featured_image = ?, 
                     author_name = ?, category = ?, created_at = ?, status = ?, updated_at = NOW() 
                     WHERE id = ?";
    
    $stmt = mysqli_prepare($connection, $update_query);
    mysqli_stmt_bind_param($stmt, "sssssssssi", $title, $slug, $excerpt, $content, $featured_image, $author_name, $categories, $published_date, $status, $post_id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt); // Close UPDATE statement
        $success_message = "Blog post updated successfully!";
        // Refresh the blog post data
        $query = "SELECT * FROM blog_post WHERE id = ?";
        $stmt_select = mysqli_prepare($connection, $query);
        mysqli_stmt_bind_param($stmt_select, "i", $post_id);
        mysqli_stmt_execute($stmt_select);
        $result = mysqli_stmt_get_result($stmt_select);
        $blog_post = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt_select);
    } else {
        $error_message = "Error updating blog post: " . mysqli_error($connection);
        mysqli_stmt_close($stmt); // Close UPDATE statement on error
    }
}
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">

        <!-- sidebar --> 
        <?php
        include 'sidebar.php';
        ?>
        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->

        <div class="content-page">
            <div class="content">

                <!-- Start Content-->
                <div class="container-fluid">

                    <!-- start page title -->
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">Edit Blog Post</h4>
                                <div class="page-title-right">
                                    <a href="blog-index.php" class="btn btn-secondary">
                                        <i class="ri-arrow-left-line me-1"></i> Back to Blog Posts
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Edit Blog Post Form -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title">Edit Blog Post</h4>
                                    <p class="text-muted">Update the details for this blog post</p>
                                    
                                    <?php if (isset($success_message)): ?>
                                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($error_message)): ?>
                                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="mb-3">
                                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="title" name="title" 
                                                           value="<?php echo htmlspecialchars($blog_post['title']); ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="excerpt" class="form-label">Excerpt <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="excerpt" name="excerpt" rows="3" required><?php echo htmlspecialchars($blog_post['excerpt']); ?></textarea>
                                                    <small class="form-text text-muted">A brief description of the blog post</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="content" name="content" rows="10" required><?php echo htmlspecialchars($blog_post['content']); ?></textarea>
                                                    <small class="form-text text-muted">Use the toolbar above to format your content</small>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="featured_image" class="form-label">Featured Image URL</label>
                                                    <input type="text" class="form-control" id="featured_image" name="featured_image" 
                                                           value="<?php echo htmlspecialchars($blog_post['featured_image']); ?>"
                                                           placeholder="assets/images/blog/grid/1.png">
                                                    <small class="form-text text-muted">Path to the featured image</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="author_name" class="form-label">Author Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="author_name" name="author_name" 
                                                           value="<?php echo htmlspecialchars($blog_post['author_name']); ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="categories" class="form-label">Category</label>
                                                    <input type="text" class="form-control" id="categories" name="categories" 
                                                           value="<?php echo htmlspecialchars($blog_post['category'] ?? ''); ?>"
                                                           placeholder="Business, Corporate, etc.">
                                                    <small class="form-text text-muted">Enter category name</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="published_date" class="form-label">Published Date <span class="text-danger">*</span></label>
                                                    <input type="datetime-local" class="form-control" id="published_date" name="published_date" 
                                                           value="<?php echo date('Y-m-d\TH:i', strtotime($blog_post['published_date'])); ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="status" name="status" required>
                                                        <option value="draft" <?php echo ($blog_post['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                                        <option value="published" <?php echo ($blog_post['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Post Information</label>
                                                    <div class="text-muted">
                                                        <small>
                                                            <strong>Created:</strong> <?php echo date('M j, Y g:i A', strtotime($blog_post['created_at'])); ?><br>
                                                            <strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($blog_post['updated_at'])); ?><br>
                                                            <strong>Slug:</strong> <?php echo htmlspecialchars($blog_post['slug']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="ri-save-line me-1"></i> Update Blog Post
                                                </button>
                                                <a href="blog-index.php" class="btn btn-secondary">
                                                    <i class="ri-close-line me-1"></i> Cancel
                                                </a>
                                                <a href="?action=delete&id=<?php echo $post_id; ?>" class="btn btn-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this blog post? This action cannot be undone.')">
                                                    <i class="ri-delete-bin-line me-1"></i> Delete Post
                                                </a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end row -->

                </div>
                <!-- container -->

            </div>
            <!-- content -->

            <!-- Footer Start -->
            <?php
            include 'footer.php';
            ?>
            <!-- end Footer -->

        </div>

        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    
    <script src="assets/js/vendor.min.js"></script>
    <script src="assets/js/app.min.js"></script>
    
    <!-- Summernote JS -->
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>

    <script>
        // Initialize Summernote editor
        $(document).ready(function() {
            $('#content').summernote({
                height: 400,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'clear']],
                    ['fontname', ['fontname']],
                    ['fontsize', ['fontsize']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'video']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ],
                placeholder: 'Write your blog post content here...',
                callbacks: {
                    onImageUpload: function(files) {
                        // Handle image upload if needed
                        // You can add custom image upload logic here
                    }
                }
            });
        });
    </script>

</body>

</html>
