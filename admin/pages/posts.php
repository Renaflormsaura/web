<?php
switch($subpage) {
    case 'all':
    case '':
        // Get all posts with author information
        $stmt = $pdo->query("
            SELECT p.*, u.first_name, u.last_name, c.name as category_name 
            FROM posts p 
            LEFT JOIN users u ON p.author_id = u.id 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY p.created_at DESC
        ");
        $posts = $stmt->fetchAll();
        ?>
        <div class="posts-all">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Posts</h2>
                    <a href="?page=posts&subpage=add" class="btn btn-primary">Add New Post</a>
                </div>
                <div class="card-body">
                    <?php if (empty($posts)): ?>
                        <p>No posts found. <a href="?page=posts&subpage=add">Create your first post</a></p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table data-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($posts as $post): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($post['title']); ?></strong>
                                                <?php if ($post['excerpt']): ?>
                                                    <br><small class="text-muted"><?php echo substr(htmlspecialchars($post['excerpt']), 0, 100) . '...'; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($post['category_name'] ?? 'Uncategorized'); ?></td>
                                            <td><span class="status-badge status-<?php echo $post['status']; ?>"><?php echo ucfirst($post['status']); ?></span></td>
                                            <td><?php echo date('M j, Y', strtotime($post['created_at'])); ?></td>
                                            <td>
                                                <a href="?page=posts&subpage=edit&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                                <a href="ajax/delete-post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($post['title']); ?>">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'add':
        // Get categories for dropdown
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();
        ?>
        <div class="posts-add">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Add New Post</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form auto-save" action="ajax/save-post.php" method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group" style="flex: 2;">
                                <label class="form-label">Post Title *</label>
                                <input type="text" name="title" class="form-control" placeholder="Enter post title" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="private">Private</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Post Content *</label>
                            <textarea name="content" class="form-control rich-editor" rows="15" placeholder="Write your post content here..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Excerpt</label>
                            <textarea name="excerpt" class="form-control" rows="3" placeholder="Brief description of the post (optional)"></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Featured Image</label>
                                <input type="file" name="featured_image" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="action" value="publish" class="btn btn-primary">Publish Post</button>
                            <button type="submit" name="action" value="draft" class="btn btn-secondary">Save as Draft</button>
                            <a href="?page=posts&subpage=all" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'edit':
        $postId = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
        $stmt->execute([$postId]);
        $post = $stmt->fetch();

        if (!$post) {
            echo '<div class="alert alert-error">Post not found.</div>';
            break;
        }

        // Get categories for dropdown
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();
        ?>
        <div class="posts-edit">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Edit Post: <?php echo htmlspecialchars($post['title']); ?></h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form auto-save" action="ajax/save-post.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        
                        <div class="form-row">
                            <div class="form-group" style="flex: 2;">
                                <label class="form-label">Post Title *</label>
                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="draft" <?php echo $post['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo $post['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                                    <option value="private" <?php echo $post['status'] === 'private' ? 'selected' : ''; ?>>Private</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Post Content *</label>
                            <textarea name="content" class="form-control rich-editor" rows="15" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Excerpt</label>
                            <textarea name="excerpt" class="form-control" rows="3"><?php echo htmlspecialchars($post['excerpt']); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo $post['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Featured Image</label>
                                <input type="file" name="featured_image" class="form-control" accept="image/*">
                                <?php if ($post['featured_image']): ?>
                                    <small class="text-muted">Current: <?php echo htmlspecialchars($post['featured_image']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="action" value="update" class="btn btn-primary">Update Post</button>
                            <button type="submit" name="action" value="draft" class="btn btn-secondary">Save as Draft</button>
                            <a href="?page=posts&subpage=all" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'categories':
        // Handle category actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['add_category'])) {
                $name = sanitizeInput($_POST['name']);
                $slug = sanitizeInput($_POST['slug']) ?: strtolower(str_replace(' ', '-', $name));
                $description = sanitizeInput($_POST['description']);

                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                try {
                    $stmt->execute([$name, $slug, $description]);
                    $success = 'Category added successfully!';
                } catch (PDOException $e) {
                    $error = 'Error adding category: ' . $e->getMessage();
                }
            }
        }

        // Get all categories
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
        $categories = $stmt->fetchAll();
        ?>
        <div class="posts-categories">
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
                <!-- Add Category Form -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Add New Category</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-error"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Name *</label>
                                <input type="text" name="name" class="form-control" placeholder="Category name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Slug</label>
                                <input type="text" name="slug" class="form-control" placeholder="category-slug">
                                <small class="text-muted">Leave empty to auto-generate</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4" placeholder="Category description"></textarea>
                            </div>
                            <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                        </form>
                    </div>
                </div>

                <!-- Categories List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Categories</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <p>No categories found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Slug</th>
                                            <th>Description</th>
                                            <th>Posts</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): 
                                            // Get post count for this category
                                            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM posts WHERE category_id = ?");
                                            $stmt->execute([$category['id']]);
                                            $postCount = $stmt->fetch()['count'];
                                        ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                                                <td><code><?php echo htmlspecialchars($category['slug']); ?></code></td>
                                                <td><?php echo htmlspecialchars(substr($category['description'], 0, 50)) . (strlen($category['description']) > 50 ? '...' : ''); ?></td>
                                                <td><?php echo $postCount; ?></td>
                                                <td>
                                                    <a href="?page=posts&subpage=edit-category&id=<?php echo $category['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                                    <?php if ($postCount == 0): ?>
                                                        <a href="ajax/delete-category.php?id=<?php echo $category['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($category['name']); ?>">Delete</a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    default:
        echo '<div class="alert alert-error">Page not found.</div>';
}
?>

<style>
.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-draft { background: #fff3cd; color: #856404; }
.status-published { background: #d4edda; color: #155724; }
.status-private { background: #f8d7da; color: #721c24; }

.btn-outline {
    background: transparent;
    color: #6c757d;
    border: 1px solid #6c757d;
}

.btn-outline:hover {
    background: #6c757d;
    color: white;
}

.table-responsive {
    overflow-x: auto;
}

.text-muted {
    color: #6c757d;
    font-size: 0.875em;
}
</style>