<?php
// Get statistics
$stats = [];

// Total posts
$stmt = $pdo->query("SELECT COUNT(*) as count FROM posts");
$stats['posts'] = $stmt->fetch()['count'];

// Total pages
$stmt = $pdo->query("SELECT COUNT(*) as count FROM pages");
$stats['pages'] = $stmt->fetch()['count'];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['users'] = $stmt->fetch()['count'];

// Total media files
$stmt = $pdo->query("SELECT COUNT(*) as count FROM media");
$stats['media'] = $stmt->fetch()['count'];

// Recent posts
$stmt = $pdo->query("SELECT p.*, u.first_name, u.last_name FROM posts p LEFT JOIN users u ON p.author_id = u.id ORDER BY p.created_at DESC LIMIT 5");
$recentPosts = $stmt->fetchAll();

// Recent comments
$stmt = $pdo->query("SELECT * FROM comments ORDER BY created_at DESC LIMIT 5");
$recentComments = $stmt->fetchAll();

switch($subpage) {
    case 'home':
    case '':
        ?>
        <div class="dashboard-home">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Add a New Page</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/add-page.php" method="POST">
                        <div class="form-group">
                            <label class="form-label">Page Title</label>
                            <input type="text" name="title" class="form-control" placeholder="Enter page title" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Page Content</label>
                            <textarea name="content" class="form-control rich-editor" rows="10" placeholder="Enter page content"></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Page Slug</label>
                            <input type="text" name="slug" class="form-control" placeholder="page-url-slug">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="private">Private</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Create Page</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quick Actions</h2>
                </div>
                <div class="card-body">
                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <a href="../index.php" target="_blank" class="btn btn-secondary">
                            <i class="fas fa-external-link-alt"></i> Open Site
                        </a>
                        <a href="?page=dashboard&subpage=styles" class="btn btn-secondary">
                            <i class="fas fa-paint-brush"></i> Edit Styles
                        </a>
                        <a href="?page=posts&subpage=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Post
                        </a>
                        <a href="?page=media&subpage=upload" class="btn btn-success">
                            <i class="fas fa-upload"></i> Upload Media
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'updates':
        ?>
        <div class="dashboard-updates">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">System Updates</h2>
                </div>
                <div class="card-body">
                    <div class="update-item">
                        <h4>PUP Accreditation System v1.0</h4>
                        <p class="text-muted">Current Version</p>
                        <p>Your system is up to date with the latest features and security patches.</p>
                    </div>
                    
                    <div class="update-item">
                        <h4>Recent Updates</h4>
                        <ul>
                            <li>Enhanced media management system</li>
                            <li>Improved user role management</li>
                            <li>Better responsive design</li>
                            <li>Security improvements</li>
                        </ul>
                    </div>

                    <div class="update-item">
                        <h4>Upcoming Features</h4>
                        <ul>
                            <li>Advanced reporting system</li>
                            <li>Email notifications</li>
                            <li>Document templates</li>
                            <li>Calendar integration</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'styles':
        ?>
        <div class="dashboard-styles">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Edit Site Styles</h2>
                </div>
                <div class="card-body">
                    <form class="ajax-form" action="ajax/update-styles.php" method="POST">
                        <div class="form-group">
                            <label class="form-label">Primary Color</label>
                            <input type="color" name="primary_color" class="form-control" value="#0073aa">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Secondary Color</label>
                            <input type="color" name="secondary_color" class="form-control" value="#23282d">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Background Color</label>
                            <input type="color" name="bg_color" class="form-control" value="#f1f1f1">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Text Color</label>
                            <input type="color" name="text_color" class="form-control" value="#3c434a">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Font Family</label>
                            <select name="font_family" class="form-control">
                                <option value="system-ui">System UI</option>
                                <option value="Arial">Arial</option>
                                <option value="Helvetica">Helvetica</option>
                                <option value="Times New Roman">Times New Roman</option>
                                <option value="Georgia">Georgia</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Custom CSS</label>
                            <textarea name="custom_css" class="form-control" rows="10" placeholder="Add your custom CSS here..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Styles</button>
                        <button type="button" class="btn btn-secondary" onclick="previewStyles()">Preview Changes</button>
                    </form>
                </div>
            </div>
        </div>
        <?php
        break;

    default:
        ?>
        <!-- Default Dashboard Overview -->
        <div class="dashboard-overview">
            <!-- Statistics Cards -->
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['posts']; ?></div>
                    <div class="stat-label">Posts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pages']; ?></div>
                    <div class="stat-label">Pages</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['users']; ?></div>
                    <div class="stat-label">Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['media']; ?></div>
                    <div class="stat-label">Media Files</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
                <!-- Recent Posts -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Posts</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentPosts)): ?>
                            <p>No posts yet. <a href="?page=posts&subpage=add">Create your first post</a></p>
                        <?php else: ?>
                            <div class="recent-items">
                                <?php foreach ($recentPosts as $post): ?>
                                    <div class="recent-item">
                                        <h4><a href="?page=posts&subpage=edit&id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a></h4>
                                        <p class="text-muted">
                                            By <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?> • 
                                            <?php echo date('M j, Y', strtotime($post['created_at'])); ?> • 
                                            <span class="status-<?php echo $post['status']; ?>"><?php echo ucfirst($post['status']); ?></span>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a href="?page=posts&subpage=all" class="btn btn-sm btn-secondary">View All Posts</a>
                    </div>
                </div>

                <!-- Recent Comments -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Comments</h3>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentComments)): ?>
                            <p>No comments yet.</p>
                        <?php else: ?>
                            <div class="recent-items">
                                <?php foreach ($recentComments as $comment): ?>
                                    <div class="recent-item">
                                        <h4><?php echo htmlspecialchars($comment['author_name']); ?></h4>
                                        <p><?php echo substr(htmlspecialchars($comment['content']), 0, 100) . '...'; ?></p>
                                        <p class="text-muted">
                                            <?php echo date('M j, Y', strtotime($comment['created_at'])); ?> • 
                                            <span class="status-<?php echo $comment['status']; ?>"><?php echo ucfirst($comment['status']); ?></span>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a href="?page=comments" class="btn btn-sm btn-secondary">View All Comments</a>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <a href="?page=posts&subpage=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create New Post
                        </a>
                        <a href="?page=pages&subpage=add" class="btn btn-primary">
                            <i class="fas fa-file-plus"></i> Create New Page
                        </a>
                        <a href="?page=media&subpage=upload" class="btn btn-success">
                            <i class="fas fa-upload"></i> Upload Media
                        </a>
                        <a href="?page=users&subpage=add" class="btn btn-secondary">
                            <i class="fas fa-user-plus"></i> Add New User
                        </a>
                        <a href="../index.php" target="_blank" class="btn btn-secondary">
                            <i class="fas fa-external-link-alt"></i> View Site
                        </a>
                        <a href="?page=dashboard&subpage=styles" class="btn btn-secondary">
                            <i class="fas fa-paint-brush"></i> Customize Styles
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
}
?>

<style>
.recent-items {
    max-height: 300px;
    overflow-y: auto;
}

.recent-item {
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.recent-item:last-child {
    border-bottom: none;
}

.recent-item h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
}

.recent-item h4 a {
    color: #0073aa;
    text-decoration: none;
}

.recent-item h4 a:hover {
    text-decoration: underline;
}

.text-muted {
    color: #666;
    font-size: 12px;
}

.status-published { color: #46b450; }
.status-draft { color: #f56e28; }
.status-private { color: #d63638; }
.status-approved { color: #46b450; }
.status-pending { color: #f56e28; }
.status-spam { color: #d63638; }

.update-item {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.update-item:last-child {
    border-bottom: none;
}

.update-item h4 {
    color: #1d2327;
    margin-bottom: 10px;
}

.update-item ul {
    margin-left: 20px;
}

.update-item ul li {
    margin-bottom: 5px;
}
</style>