<?php require_once __DIR__ . '/include/require_auth.php'; ?>
<?php
// Blog Admin Interface
require_once '../config/database.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO blog_posts (title, slug, excerpt, content, featured_image, author_name, categories, published_date, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['title'],
                        generateBlogSlug($_POST['title']),
                        $_POST['excerpt'],
                        $_POST['content'],
                        $_POST['featured_image'],
                        $_POST['author_name'],
                        $_POST['categories'],
                        $_POST['published_date'],
                        $_POST['status']
                    ]);
                    $success_message = "Blog post added successfully!";
                } catch(PDOException $e) {
                    $error_message = "Error adding blog post: " . $e->getMessage();
                }
                break;
                
            case 'update':
                try {
                    $stmt = $pdo->prepare("
                        UPDATE blog_posts 
                        SET title = ?, slug = ?, excerpt = ?, content = ?, featured_image = ?, 
                            author_name = ?, categories = ?, published_date = ?, status = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $_POST['title'],
                        generateBlogSlug($_POST['title']),
                        $_POST['excerpt'],
                        $_POST['content'],
                        $_POST['featured_image'],
                        $_POST['author_name'],
                        $_POST['categories'],
                        $_POST['published_date'],
                        $_POST['status'],
                        $_POST['post_id']
                    ]);
                    $success_message = "Blog post updated successfully!";
                } catch(PDOException $e) {
                    $error_message = "Error updating blog post: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                try {
                    $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
                    $stmt->execute([$_POST['post_id']]);
                    $success_message = "Blog post deleted successfully!";
                } catch(PDOException $e) {
                    $error_message = "Error deleting blog post: " . $e->getMessage();
                }
                break;
        }
    }
}

// Fetch all blog posts
$stmt = $pdo->query("SELECT * FROM blog_posts ORDER BY published_date DESC");
$blogPosts = $stmt->fetchAll();

function generateBlogSlug($title) {
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/[\s-]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Admin - Cleaning Services</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { border-bottom: 2px solid #007bff; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { color: #007bff; margin: 0; }
        .form-section { margin-bottom: 40px; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .form-group textarea { height: 100px; resize: vertical; }
        .btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-right: 10px; }
        .btn:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .posts-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .posts-table th, .posts-table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .posts-table th { background-color: #f8f9fa; font-weight: bold; }
        .posts-table tr:hover { background-color: #f5f5f5; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .edit-form { display: none; margin-top: 20px; }
        .hidden { display: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Blog Admin Panel</h1>
            <p>Manage your blog posts for the cleaning services website</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Add New Post Form -->
        <div class="form-section">
            <h2>Add New Blog Post</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="title">Title:</label>
                    <input type="text" id="title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="excerpt">Excerpt:</label>
                    <textarea id="excerpt" name="excerpt" required></textarea>
                </div>
                <div class="form-group">
                    <label for="content">Content:</label>
                    <textarea id="content" name="content" required></textarea>
                </div>
                <div class="form-group">
                    <label for="featured_image">Featured Image URL:</label>
                    <input type="text" id="featured_image" name="featured_image" placeholder="assets/images/blog/grid/1.png">
                </div>
                <div class="form-group">
                    <label for="author_name">Author Name:</label>
                    <input type="text" id="author_name" name="author_name" required>
                </div>
                <div class="form-group">
                    <label for="categories">Categories (comma-separated):</label>
                    <input type="text" id="categories" name="categories" placeholder="Cleaning,tips,Commercial">
                </div>
                <div class="form-group">
                    <label for="published_date">Published Date:</label>
                    <input type="datetime-local" id="published_date" name="published_date" required>
                </div>
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success">Add Blog Post</button>
            </form>
        </div>

        <!-- Existing Posts -->
        <div class="form-section">
            <h2>Existing Blog Posts</h2>
            <table class="posts-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Published Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blogPosts as $post): ?>
                    <tr>
                        <td><?php echo $post['id']; ?></td>
                        <td><?php echo htmlspecialchars($post['title']); ?></td>
                        <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($post['published_date'])); ?></td>
                        <td><?php echo ucfirst($post['status']); ?></td>
                        <td>
                            <button class="btn" onclick="editPost(<?php echo $post['id']; ?>)">Edit</button>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this post?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <tr id="edit-form-<?php echo $post['id']; ?>" class="edit-form">
                        <td colspan="6">
                            <form method="POST">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                <div class="form-group">
                                    <label>Title:</label>
                                    <input type="text" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Excerpt:</label>
                                    <textarea name="excerpt" required><?php echo htmlspecialchars($post['excerpt']); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Content:</label>
                                    <textarea name="content" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Featured Image URL:</label>
                                    <input type="text" name="featured_image" value="<?php echo htmlspecialchars($post['featured_image']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Author Name:</label>
                                    <input type="text" name="author_name" value="<?php echo htmlspecialchars($post['author_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Categories:</label>
                                    <input type="text" name="categories" value="<?php echo htmlspecialchars($post['categories']); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Published Date:</label>
                                    <input type="datetime-local" name="published_date" value="<?php echo date('Y-m-d\TH:i', strtotime($post['published_date'])); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Status:</label>
                                    <select name="status">
                                        <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Published</option>
                                        <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-success">Update Post</button>
                                <button type="button" class="btn" onclick="cancelEdit(<?php echo $post['id']; ?>)">Cancel</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function editPost(postId) {
            // Hide all edit forms
            document.querySelectorAll('.edit-form').forEach(form => form.style.display = 'none');
            // Show the specific edit form
            document.getElementById('edit-form-' + postId).style.display = 'table-row';
        }

        function cancelEdit(postId) {
            document.getElementById('edit-form-' + postId).style.display = 'none';
        }
    </script>
</body>
</html>

