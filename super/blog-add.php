<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

// Function to handle file uploads
function uploadImage($file, $upload_dir = 'uploads/blog/') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null; // No file uploaded or error occurred
    }
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return ['error' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.'];
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'File size exceeds 5MB limit.'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'blog_' . uniqid() . '_' . time() . '.' . $extension;
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return $upload_path; // Return relative path
    } else {
        return ['error' => 'Failed to upload file.'];
    }
}

// Handle form submission
if ($_POST && isset($_POST['title'])) {
    $title = mysqli_real_escape_string($connection, $_POST['title']);
    $excerpt = mysqli_real_escape_string($connection, $_POST['excerpt'] ?? '');
    $content = mysqli_real_escape_string($connection, $_POST['content']);
    $author_name = mysqli_real_escape_string($connection, $_POST['author_name'] ?? 'Admin');
    $category = mysqli_real_escape_string($connection, $_POST['category'] ?? 'Business');
    $status = mysqli_real_escape_string($connection, $_POST['status'] ?? 'published');
    
    // Handle featured image upload
    $featured_image = '';
    if (isset($_FILES['featured_image_file']) && $_FILES['featured_image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadImage($_FILES['featured_image_file']);
        if (is_array($upload_result) && isset($upload_result['error'])) {
            $error_message = $upload_result['error'];
        } else if ($upload_result) {
            $featured_image = $upload_result;
        }
    } elseif (!empty($_POST['featured_image'])) {
        // Use URL if provided
        $featured_image = mysqli_real_escape_string($connection, $_POST['featured_image']);
    }
    
    // Handle author image upload
    $author_image = '';
    if (isset($_FILES['author_image_file']) && $_FILES['author_image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadImage($_FILES['author_image_file']);
        if (is_array($upload_result) && isset($upload_result['error'])) {
            if (!isset($error_message)) {
                $error_message = $upload_result['error'];
            }
        } else if ($upload_result) {
            $author_image = $upload_result;
        }
    } elseif (!empty($_POST['author_image'])) {
        // Use URL if provided
        $author_image = mysqli_real_escape_string($connection, $_POST['author_image']);
    }
    
    // Only proceed if no upload errors
    if (!isset($error_message)) {
        // Generate slug from title
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Ensure slug is unique
        $slug_check = $slug;
        $counter = 1;
        while (true) {
            $check_query = "SELECT id FROM blog_post WHERE slug = ?";
            $check_stmt = mysqli_prepare($connection, $check_query);
            mysqli_stmt_bind_param($check_stmt, "s", $slug_check);
            mysqli_stmt_execute($check_stmt);
            $result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($result) == 0) {
                $slug = $slug_check;
                mysqli_stmt_close($check_stmt);
                break;
            }
            $slug_check = $slug . '-' . $counter;
            $counter++;
            mysqli_stmt_close($check_stmt);
        }
        
        // Insert into blog_post table (mlm_system database)
        $insert_query = "INSERT INTO blog_post (title, slug, content, excerpt, featured_image, category, author_name, author_image, status, created_at, updated_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = mysqli_prepare($connection, $insert_query);
        mysqli_stmt_bind_param($stmt, "sssssssss", $title, $slug, $content, $excerpt, $featured_image, $category, $author_name, $author_image, $status);
        
        if (mysqli_stmt_execute($stmt)) {
            $success_message = "Blog post added successfully!";
            // Clear form data
            $_POST = array();
            // Redirect after 2 seconds
            echo '<script>setTimeout(function(){ window.location.href = "blog-index.php"; }, 2000);</script>';
        } else {
            $error_message = "Error adding blog post: " . mysqli_error($connection);
        }
        mysqli_stmt_close($stmt);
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
                                <h4 class="page-title">Add New Blog Post</h4>
                                <div class="page-title-right">
                                    <a href="blog-index.php" class="btn btn-secondary">
                                        <i class="ri-arrow-left-line me-1"></i> Back to Blog Posts
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Add Blog Post Form -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title">Add New Blog Post</h4>
                                    <p class="text-muted">Fill in the details for your new blog post. Posts will be saved to the mlm_system database.</p>
                                    
                                    <?php if (isset($success_message)): ?>
                                        <div class="alert alert-success"><?php echo $success_message; ?></div>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($error_message)): ?>
                                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="mb-3">
                                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="title" name="title" 
                                                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="excerpt" class="form-label">Excerpt <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="excerpt" name="excerpt" rows="3" required><?php echo isset($_POST['excerpt']) ? htmlspecialchars($_POST['excerpt']) : ''; ?></textarea>
                                                    <small class="form-text text-muted">A brief description of the blog post</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                                                    <textarea class="form-control" id="content" name="content" rows="10" required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                                                    <small class="form-text text-muted">Use the toolbar above to format your content</small>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="featured_image_file" class="form-label">Featured Image</label>
                                                    <input type="file" class="form-control" id="featured_image_file" name="featured_image_file" 
                                                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                                           onchange="previewImage(this, 'featured_preview')">
                                                    <small class="form-text text-muted">Upload image (JPG, PNG, GIF, WEBP - Max 5MB)</small>
                                                    <div id="featured_preview" class="mt-2" style="display:none;">
                                                        <img id="featured_preview_img" src="" alt="Preview" style="max-width: 100%; max-height: 200px; border-radius: 5px; border: 1px solid #ddd;">
                                                    </div>
                                                    <div class="mt-2">
                                                        <small class="text-muted">OR enter image URL:</small>
                                                        <input type="text" class="form-control mt-1" id="featured_image" name="featured_image" 
                                                               value="<?php echo isset($_POST['featured_image']) ? htmlspecialchars($_POST['featured_image']) : ''; ?>"
                                                               placeholder="images/resource/news-image-11.jpg">
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="author_name" class="form-label">Author Name</label>
                                                    <input type="text" class="form-control" id="author_name" name="author_name" 
                                                           value="<?php echo isset($_POST['author_name']) ? htmlspecialchars($_POST['author_name']) : 'Admin'; ?>" 
                                                           placeholder="Admin">
                                                    <small class="form-text text-muted">Default: Admin</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="author_image_file" class="form-label">Author Image</label>
                                                    <input type="file" class="form-control" id="author_image_file" name="author_image_file" 
                                                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                                                           onchange="previewImage(this, 'author_preview')">
                                                    <small class="form-text text-muted">Upload author profile image (Max 5MB)</small>
                                                    <div id="author_preview" class="mt-2" style="display:none;">
                                                        <img id="author_preview_img" src="" alt="Preview" style="max-width: 100%; max-height: 150px; border-radius: 50%; border: 2px solid #ddd; object-fit: cover;">
                                                    </div>
                                                    <div class="mt-2">
                                                        <small class="text-muted">OR enter image URL:</small>
                                                        <input type="text" class="form-control mt-1" id="author_image" name="author_image" 
                                                               value="<?php echo isset($_POST['author_image']) ? htmlspecialchars($_POST['author_image']) : ''; ?>"
                                                               placeholder="images/resource/author-image-8.png">
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="category" class="form-label">Category</label>
                                                    <select class="form-select" id="category" name="category">
                                                        <option value="Business" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Business') ? 'selected' : 'selected'; ?>>Business</option>
                                                        <option value="corporate" <?php echo (isset($_POST['category']) && $_POST['category'] == 'corporate') ? 'selected' : ''; ?>>Corporate</option>
                                                        <option value="Consultant" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Consultant') ? 'selected' : ''; ?>>Consultant</option>
                                                        <option value="Creative" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Creative') ? 'selected' : ''; ?>>Creative</option>
                                                        <option value="Technology" <?php echo (isset($_POST['category']) && $_POST['category'] == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                                                    </select>
                                                    <small class="form-text text-muted">Select or enter custom category</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                    <select class="form-select" id="status" name="status" required>
                                                        <option value="published" <?php echo (isset($_POST['status']) && $_POST['status'] == 'published') ? 'selected' : 'selected'; ?>>Published</option>
                                                        <option value="draft" <?php echo (isset($_POST['status']) && $_POST['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                                        <option value="archived" <?php echo (isset($_POST['status']) && $_POST['status'] == 'archived') ? 'selected' : ''; ?>>Archived</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="ri-save-line me-1"></i> Save Blog Post
                                                </button>
                                                <a href="blog-index.php" class="btn btn-secondary">
                                                    <i class="ri-close-line me-1"></i> Cancel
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
        // Preview image before upload
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    var preview = document.getElementById(previewId);
                    var previewImg = document.getElementById(previewId + '_img');
                    
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                    
                    // Clear the URL input if image is uploaded
                    if (previewId === 'featured_preview') {
                        document.getElementById('featured_image').value = '';
                    } else if (previewId === 'author_preview') {
                        document.getElementById('author_image').value = '';
                    }
                };
                
                reader.readAsDataURL(input.files[0]);
            } else {
                document.getElementById(previewId).style.display = 'none';
            }
        }
        
        // Clear preview when URL is entered
        document.addEventListener('DOMContentLoaded', function() {
            var featuredUrlInput = document.getElementById('featured_image');
            var authorUrlInput = document.getElementById('author_image');
            
            if (featuredUrlInput) {
                featuredUrlInput.addEventListener('input', function() {
                    if (this.value.trim() !== '') {
                        document.getElementById('featured_image_file').value = '';
                        document.getElementById('featured_preview').style.display = 'none';
                    }
                });
            }
            
            if (authorUrlInput) {
                authorUrlInput.addEventListener('input', function() {
                    if (this.value.trim() !== '') {
                        document.getElementById('author_image_file').value = '';
                        document.getElementById('author_preview').style.display = 'none';
                    }
                });
            }
        });
    </script>

</body>

</html>
