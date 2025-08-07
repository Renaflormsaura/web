<?php
switch($subpage) {
    case 'all-pages':
    case '':
        // Get all pages
        $stmt = $pdo->query("
            SELECT p.*, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM page_comments pc WHERE pc.page_id = p.id AND pc.status = 'approved') as comment_count
            FROM pages p 
            LEFT JOIN users u ON p.author_id = u.id 
            ORDER BY p.created_at DESC
        ");
        $pages = $stmt->fetchAll();
        ?>
        <div class="pages-all">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Pages</h2>
                    <a href="?page=pages&subpage=add-new" class="btn btn-primary">Add New Page</a>
                </div>
                <div class="card-body">
                    <div class="pages-filters">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="published">Published</button>
                        <button class="filter-btn" data-filter="draft">Draft</button>
                        <button class="filter-btn" data-filter="private">Private</button>
                    </div>

                    <?php if (empty($pages)): ?>
                        <div class="no-pages">
                            <i class="fas fa-file-alt fa-4x"></i>
                            <h3>No pages found</h3>
                            <p>Create your first page to get started.</p>
                            <a href="?page=pages&subpage=add-new" class="btn btn-primary">Create Page</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table pages-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Status</th>
                                        <th>Comments</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pages as $page): ?>
                                        <tr data-status="<?php echo $page['status']; ?>">
                                            <td>
                                                <strong><?php echo htmlspecialchars($page['title']); ?></strong>
                                                <div class="page-meta">
                                                    <small>
                                                        <?php if ($page['slug']): ?>
                                                            <a href="../page/<?php echo htmlspecialchars($page['slug']); ?>" target="_blank">
                                                                View Page
                                                            </a>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($page['first_name'] . ' ' . $page['last_name']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $page['status']; ?>">
                                                    <?php echo ucfirst($page['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="comment-count">
                                                    <?php echo $page['comment_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div><?php echo date('M j, Y', strtotime($page['created_at'])); ?></div>
                                                <small><?php echo date('g:i a', strtotime($page['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="actions">
                                                    <a href="?page=pages&subpage=edit&id=<?php echo $page['id']; ?>" 
                                                       class="btn btn-sm btn-primary">Edit</a>
                                                    <?php if ($page['slug']): ?>
                                                        <a href="../page/<?php echo htmlspecialchars($page['slug']); ?>" 
                                                           target="_blank" class="btn btn-sm btn-secondary">View</a>
                                                    <?php endif; ?>
                                                    <a href="ajax/delete-page.php?id=<?php echo $page['id']; ?>" 
                                                       class="btn btn-sm btn-danger delete-btn" 
                                                       data-name="<?php echo htmlspecialchars($page['title']); ?>">Delete</a>
                                                </div>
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

    case 'add-new':
        ?>
        <div class="page-add-new">
            <div class="page-editor">
                <div class="editor-header">
                    <h2>Add New Page</h2>
                    <div class="editor-actions">
                        <button type="button" class="btn btn-secondary" onclick="savePage('draft')">Save Draft</button>
                        <button type="button" class="btn btn-primary" onclick="savePage('published')">Publish</button>
                    </div>
                </div>
                
                <form id="page-form" class="page-form">
                    <div class="editor-main">
                        <div class="form-group">
                            <input type="text" id="page-title" name="title" placeholder="Enter page title here" class="page-title-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="page-slug">Page URL Slug</label>
                            <div class="slug-input">
                                <span class="slug-prefix"><?php echo $_SERVER['HTTP_HOST']; ?>/page/</span>
                                <input type="text" id="page-slug" name="slug" placeholder="page-url">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="page-content">Content</label>
                            <div class="editor-toolbar">
                                <button type="button" class="editor-btn" data-command="bold"><i class="fas fa-bold"></i></button>
                                <button type="button" class="editor-btn" data-command="italic"><i class="fas fa-italic"></i></button>
                                <button type="button" class="editor-btn" data-command="underline"><i class="fas fa-underline"></i></button>
                                <button type="button" class="editor-btn" data-command="strikeThrough"><i class="fas fa-strikethrough"></i></button>
                                <div class="toolbar-separator"></div>
                                <button type="button" class="editor-btn" data-command="insertUnorderedList"><i class="fas fa-list-ul"></i></button>
                                <button type="button" class="editor-btn" data-command="insertOrderedList"><i class="fas fa-list-ol"></i></button>
                                <button type="button" class="editor-btn" data-command="createLink"><i class="fas fa-link"></i></button>
                                <button type="button" class="editor-btn" onclick="insertImage()"><i class="fas fa-image"></i></button>
                            </div>
                            <div id="page-content" class="content-editor" contenteditable="true"></div>
                            <textarea id="page-content-hidden" name="content" style="display: none;"></textarea>
                        </div>
                    </div>

                    <div class="editor-sidebar">
                        <div class="sidebar-panel">
                            <h4>Page Settings</h4>
                            
                            <div class="form-group">
                                <label for="page-status">Status</label>
                                <select id="page-status" name="status">
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="private">Private</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-template">Page Template</label>
                                <select id="page-template" name="template">
                                    <option value="default">Default</option>
                                    <option value="full-width">Full Width</option>
                                    <option value="landing">Landing Page</option>
                                    <option value="contact">Contact Page</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-parent">Parent Page</label>
                                <select id="page-parent" name="parent_id">
                                    <option value="">No Parent</option>
                                    <?php
                                    $parentStmt = $pdo->query("SELECT id, title FROM pages WHERE status = 'published' ORDER BY title");
                                    while ($parentPage = $parentStmt->fetch()):
                                    ?>
                                        <option value="<?php echo $parentPage['id']; ?>">
                                            <?php echo htmlspecialchars($parentPage['title']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-order">Page Order</label>
                                <input type="number" id="page-order" name="page_order" value="0" min="0">
                                <small>Lower numbers appear first</small>
                            </div>
                        </div>

                        <div class="sidebar-panel">
                            <h4>SEO Settings</h4>
                            
                            <div class="form-group">
                                <label for="meta-title">Meta Title</label>
                                <input type="text" id="meta-title" name="meta_title" maxlength="60">
                                <small class="char-count">0/60 characters</small>
                            </div>

                            <div class="form-group">
                                <label for="meta-description">Meta Description</label>
                                <textarea id="meta-description" name="meta_description" maxlength="160" rows="3"></textarea>
                                <small class="char-count">0/160 characters</small>
                            </div>

                            <div class="form-group">
                                <label for="meta-keywords">Meta Keywords</label>
                                <input type="text" id="meta-keywords" name="meta_keywords" placeholder="keyword1, keyword2, keyword3">
                            </div>
                        </div>

                        <div class="sidebar-panel">
                            <h4>Featured Image</h4>
                            <div class="featured-image-container">
                                <div id="featured-image-preview" class="image-preview">
                                    <i class="fas fa-image fa-2x"></i>
                                    <p>No image selected</p>
                                </div>
                                <input type="hidden" id="featured-image-id" name="featured_image_id">
                                <div class="image-actions">
                                    <button type="button" class="btn btn-sm btn-primary" onclick="selectFeaturedImage()">Select Image</button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeFeaturedImage()" style="display: none;">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php
        break;

    case 'edit':
        $pageId = $_GET['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = ?");
        $stmt->execute([$pageId]);
        $page = $stmt->fetch();
        
        if (!$page) {
            echo '<div class="alert alert-danger">Page not found.</div>';
            break;
        }
        ?>
        <div class="page-edit">
            <div class="page-editor">
                <div class="editor-header">
                    <h2>Edit Page: <?php echo htmlspecialchars($page['title']); ?></h2>
                    <div class="editor-actions">
                        <button type="button" class="btn btn-secondary" onclick="savePage('draft')">Save Draft</button>
                        <button type="button" class="btn btn-primary" onclick="savePage('published')">Update</button>
                        <?php if ($page['slug']): ?>
                            <a href="../page/<?php echo htmlspecialchars($page['slug']); ?>" target="_blank" class="btn btn-secondary">View Page</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <form id="page-form" class="page-form">
                    <input type="hidden" name="id" value="<?php echo $page['id']; ?>">
                    
                    <div class="editor-main">
                        <div class="form-group">
                            <input type="text" id="page-title" name="title" value="<?php echo htmlspecialchars($page['title']); ?>" 
                                   placeholder="Enter page title here" class="page-title-input" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="page-slug">Page URL Slug</label>
                            <div class="slug-input">
                                <span class="slug-prefix"><?php echo $_SERVER['HTTP_HOST']; ?>/page/</span>
                                <input type="text" id="page-slug" name="slug" value="<?php echo htmlspecialchars($page['slug']); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="page-content">Content</label>
                            <div class="editor-toolbar">
                                <button type="button" class="editor-btn" data-command="bold"><i class="fas fa-bold"></i></button>
                                <button type="button" class="editor-btn" data-command="italic"><i class="fas fa-italic"></i></button>
                                <button type="button" class="editor-btn" data-command="underline"><i class="fas fa-underline"></i></button>
                                <button type="button" class="editor-btn" data-command="strikeThrough"><i class="fas fa-strikethrough"></i></button>
                                <div class="toolbar-separator"></div>
                                <button type="button" class="editor-btn" data-command="insertUnorderedList"><i class="fas fa-list-ul"></i></button>
                                <button type="button" class="editor-btn" data-command="insertOrderedList"><i class="fas fa-list-ol"></i></button>
                                <button type="button" class="editor-btn" data-command="createLink"><i class="fas fa-link"></i></button>
                                <button type="button" class="editor-btn" onclick="insertImage()"><i class="fas fa-image"></i></button>
                            </div>
                            <div id="page-content" class="content-editor" contenteditable="true"><?php echo $page['content']; ?></div>
                            <textarea id="page-content-hidden" name="content" style="display: none;"><?php echo htmlspecialchars($page['content']); ?></textarea>
                        </div>
                    </div>

                    <div class="editor-sidebar">
                        <div class="sidebar-panel">
                            <h4>Page Settings</h4>
                            
                            <div class="form-group">
                                <label for="page-status">Status</label>
                                <select id="page-status" name="status">
                                    <option value="draft" <?php echo $page['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo $page['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                                    <option value="private" <?php echo $page['status'] === 'private' ? 'selected' : ''; ?>>Private</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-template">Page Template</label>
                                <select id="page-template" name="template">
                                    <option value="default" <?php echo $page['template'] === 'default' ? 'selected' : ''; ?>>Default</option>
                                    <option value="full-width" <?php echo $page['template'] === 'full-width' ? 'selected' : ''; ?>>Full Width</option>
                                    <option value="landing" <?php echo $page['template'] === 'landing' ? 'selected' : ''; ?>>Landing Page</option>
                                    <option value="contact" <?php echo $page['template'] === 'contact' ? 'selected' : ''; ?>>Contact Page</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-parent">Parent Page</label>
                                <select id="page-parent" name="parent_id">
                                    <option value="">No Parent</option>
                                    <?php
                                    $parentStmt = $pdo->query("SELECT id, title FROM pages WHERE status = 'published' AND id != {$page['id']} ORDER BY title");
                                    while ($parentPage = $parentStmt->fetch()):
                                    ?>
                                        <option value="<?php echo $parentPage['id']; ?>" 
                                                <?php echo $page['parent_id'] == $parentPage['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($parentPage['title']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="page-order">Page Order</label>
                                <input type="number" id="page-order" name="page_order" value="<?php echo $page['page_order']; ?>" min="0">
                                <small>Lower numbers appear first</small>
                            </div>
                        </div>

                        <div class="sidebar-panel">
                            <h4>SEO Settings</h4>
                            
                            <div class="form-group">
                                <label for="meta-title">Meta Title</label>
                                <input type="text" id="meta-title" name="meta_title" value="<?php echo htmlspecialchars($page['meta_title']); ?>" maxlength="60">
                                <small class="char-count">0/60 characters</small>
                            </div>

                            <div class="form-group">
                                <label for="meta-description">Meta Description</label>
                                <textarea id="meta-description" name="meta_description" maxlength="160" rows="3"><?php echo htmlspecialchars($page['meta_description']); ?></textarea>
                                <small class="char-count">0/160 characters</small>
                            </div>

                            <div class="form-group">
                                <label for="meta-keywords">Meta Keywords</label>
                                <input type="text" id="meta-keywords" name="meta_keywords" value="<?php echo htmlspecialchars($page['meta_keywords']); ?>" placeholder="keyword1, keyword2, keyword3">
                            </div>
                        </div>

                        <div class="sidebar-panel">
                            <h4>Featured Image</h4>
                            <div class="featured-image-container">
                                <div id="featured-image-preview" class="image-preview">
                                    <?php if ($page['featured_image_id']): 
                                        $imgStmt = $pdo->prepare("SELECT file_path, original_name FROM media WHERE id = ?");
                                        $imgStmt->execute([$page['featured_image_id']]);
                                        $image = $imgStmt->fetch();
                                        if ($image):
                                    ?>
                                        <img src="<?php echo htmlspecialchars($image['file_path']); ?>" alt="Featured Image">
                                    <?php else: ?>
                                        <i class="fas fa-image fa-2x"></i>
                                        <p>No image selected</p>
                                    <?php endif; else: ?>
                                        <i class="fas fa-image fa-2x"></i>
                                        <p>No image selected</p>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" id="featured-image-id" name="featured_image_id" value="<?php echo $page['featured_image_id']; ?>">
                                <div class="image-actions">
                                    <button type="button" class="btn btn-sm btn-primary" onclick="selectFeaturedImage()">Select Image</button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="removeFeaturedImage()" 
                                            style="display: <?php echo $page['featured_image_id'] ? 'inline-block' : 'none'; ?>;">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php
        break;

    case 'published':
        $stmt = $pdo->query("
            SELECT p.*, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM page_comments pc WHERE pc.page_id = p.id AND pc.status = 'approved') as comment_count
            FROM pages p 
            LEFT JOIN users u ON p.author_id = u.id 
            WHERE p.status = 'published'
            ORDER BY p.created_at DESC
        ");
        $pages = $stmt->fetchAll();
        ?>
        <div class="pages-published">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Published Pages</h2>
                    <a href="?page=pages&subpage=add-new" class="btn btn-primary">Add New Page</a>
                </div>
                <div class="card-body">
                    <?php if (empty($pages)): ?>
                        <p>No published pages found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Comments</th>
                                        <th>Date Published</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pages as $page): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($page['title']); ?></strong>
                                                <?php if ($page['slug']): ?>
                                                    <br><small><a href="../page/<?php echo htmlspecialchars($page['slug']); ?>" target="_blank">View Page</a></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($page['first_name'] . ' ' . $page['last_name']); ?></td>
                                            <td><?php echo $page['comment_count']; ?></td>
                                            <td><?php echo date('M j, Y g:i a', strtotime($page['created_at'])); ?></td>
                                            <td>
                                                <a href="?page=pages&subpage=edit&id=<?php echo $page['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <a href="../page/<?php echo htmlspecialchars($page['slug']); ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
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

    default:
        echo '<div class="alert alert-info">Select a page section from the menu.</div>';
}
?>

<style>
/* Pages Styles */
.pages-filters {
    margin-bottom: 30px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 8px 16px;
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-btn.active,
.filter-btn:hover {
    background: #0073aa;
    color: white;
    border-color: #0073aa;
}

.pages-table tr[data-status="draft"] {
    opacity: 0.7;
}

.status-badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.status-published {
    background: #d4edda;
    color: #155724;
}

.status-draft {
    background: #fff3cd;
    color: #856404;
}

.status-private {
    background: #f8d7da;
    color: #721c24;
}

.comment-count {
    display: inline-block;
    padding: 2px 6px;
    background: #0073aa;
    color: white;
    border-radius: 50%;
    font-size: 12px;
    min-width: 20px;
    text-align: center;
}

.page-meta {
    margin-top: 5px;
}

.page-meta small a {
    color: #0073aa;
    text-decoration: none;
}

.page-meta small a:hover {
    text-decoration: underline;
}

.no-pages {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.no-pages i {
    color: #ddd;
    margin-bottom: 20px;
}

.no-pages h3 {
    margin: 0 0 10px 0;
    color: #1d2327;
}

/* Page Editor Styles */
.page-editor {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 100px);
}

.editor-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: white;
    border-bottom: 1px solid #ddd;
}

.editor-header h2 {
    margin: 0;
    font-size: 20px;
    color: #1d2327;
}

.editor-actions {
    display: flex;
    gap: 10px;
}

.page-form {
    display: flex;
    flex: 1;
    overflow: hidden;
}

.editor-main {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
}

.editor-sidebar {
    width: 300px;
    background: #f8f9fa;
    border-left: 1px solid #ddd;
    overflow-y: auto;
}

.page-title-input {
    width: 100%;
    padding: 15px 20px;
    font-size: 24px;
    font-weight: 600;
    border: none;
    border-bottom: 1px solid #ddd;
    background: transparent;
    outline: none;
}

.page-title-input:focus {
    border-bottom-color: #0073aa;
}

.slug-input {
    display: flex;
    align-items: center;
    border: 1px solid #ddd;
    border-radius: 4px;
    overflow: hidden;
}

.slug-prefix {
    padding: 8px 12px;
    background: #f8f9fa;
    color: #666;
    font-size: 14px;
    border-right: 1px solid #ddd;
}

.slug-input input {
    flex: 1;
    padding: 8px 12px;
    border: none;
    outline: none;
}

.editor-toolbar {
    display: flex;
    gap: 5px;
    padding: 10px;
    background: #f8f9fa;
    border: 1px solid #ddd;
    border-bottom: none;
    border-radius: 4px 4px 0 0;
}

.editor-btn {
    padding: 8px 10px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 3px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.editor-btn:hover {
    background: #0073aa;
    color: white;
    border-color: #0073aa;
}

.toolbar-separator {
    width: 1px;
    background: #ddd;
    margin: 0 5px;
}

.content-editor {
    min-height: 400px;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 0 0 4px 4px;
    background: white;
    outline: none;
    line-height: 1.6;
}

.content-editor:focus {
    border-color: #0073aa;
    box-shadow: 0 0 0 1px #0073aa;
}

.sidebar-panel {
    padding: 20px;
    border-bottom: 1px solid #ddd;
}

.sidebar-panel h4 {
    margin: 0 0 15px 0;
    font-size: 16px;
    color: #1d2327;
}

.sidebar-panel .form-group {
    margin-bottom: 15px;
}

.sidebar-panel label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #1d2327;
}

.sidebar-panel input,
.sidebar-panel select,
.sidebar-panel textarea {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.sidebar-panel small {
    color: #666;
    font-size: 12px;
}

.char-count {
    text-align: right;
    display: block;
    margin-top: 5px;
}

.featured-image-container {
    text-align: center;
}

.image-preview {
    width: 100%;
    height: 150px;
    border: 2px dashed #ddd;
    border-radius: 4px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #fafafa;
    margin-bottom: 10px;
}

.image-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: cover;
}

.image-preview i {
    color: #999;
    margin-bottom: 10px;
}

.image-preview p {
    margin: 0;
    color: #666;
    font-size: 14px;
}

.image-actions {
    display: flex;
    gap: 8px;
    justify-content: center;
}

/* Responsive Design */
@media (max-width: 768px) {
    .page-form {
        flex-direction: column;
    }
    
    .editor-sidebar {
        width: 100%;
        border-left: none;
        border-top: 1px solid #ddd;
    }
    
    .editor-header {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .editor-actions {
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Page filtering functionality
    const filterBtns = document.querySelectorAll('.filter-btn');
    const pageRows = document.querySelectorAll('.pages-table tbody tr');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.dataset.filter;
            
            // Update active button
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Filter page rows
            pageRows.forEach(row => {
                if (filter === 'all' || row.dataset.status === filter) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
    
    // Page title to slug conversion
    const titleInput = document.getElementById('page-title');
    const slugInput = document.getElementById('page-slug');
    
    if (titleInput && slugInput) {
        titleInput.addEventListener('input', function() {
            if (!slugInput.dataset.manual) {
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-')
                    .trim('-');
                slugInput.value = slug;
            }
        });
        
        slugInput.addEventListener('input', function() {
            this.dataset.manual = 'true';
        });
    }
    
    // Content editor functionality
    const contentEditor = document.getElementById('page-content');
    const contentHidden = document.getElementById('page-content-hidden');
    
    if (contentEditor && contentHidden) {
        contentEditor.addEventListener('input', function() {
            contentHidden.value = this.innerHTML;
        });
        
        // Initialize hidden field
        contentHidden.value = contentEditor.innerHTML;
    }
    
    // Editor toolbar functionality
    const editorBtns = document.querySelectorAll('.editor-btn[data-command]');
    
    editorBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const command = this.dataset.command;
            
            if (command === 'createLink') {
                const url = prompt('Enter URL:');
                if (url) {
                    document.execCommand(command, false, url);
                }
            } else {
                document.execCommand(command, false, null);
            }
            
            contentEditor.focus();
            contentHidden.value = contentEditor.innerHTML;
        });
    });
    
    // Character count for meta fields
    const metaTitle = document.getElementById('meta-title');
    const metaDescription = document.getElementById('meta-description');
    
    if (metaTitle) {
        const titleCounter = metaTitle.parentNode.querySelector('.char-count');
        metaTitle.addEventListener('input', function() {
            titleCounter.textContent = `${this.value.length}/60 characters`;
        });
        titleCounter.textContent = `${metaTitle.value.length}/60 characters`;
    }
    
    if (metaDescription) {
        const descCounter = metaDescription.parentNode.querySelector('.char-count');
        metaDescription.addEventListener('input', function() {
            descCounter.textContent = `${this.value.length}/160 characters`;
        });
        descCounter.textContent = `${metaDescription.value.length}/160 characters`;
    }
    
    // Delete confirmation
    const deleteBtns = document.querySelectorAll('.delete-btn');
    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const pageName = this.dataset.name;
            if (confirm(`Are you sure you want to delete "${pageName}"?`)) {
                window.location.href = this.href;
            }
        });
    });
});

// Save page function
function savePage(status) {
    const form = document.getElementById('page-form');
    const contentEditor = document.getElementById('page-content');
    const contentHidden = document.getElementById('page-content-hidden');
    const statusField = document.getElementById('page-status');
    
    // Update hidden content field
    if (contentEditor && contentHidden) {
        contentHidden.value = contentEditor.innerHTML;
    }
    
    // Set status
    if (statusField) {
        statusField.value = status;
    }
    
    // Validate required fields
    const title = document.getElementById('page-title').value.trim();
    if (!title) {
        alert('Please enter a page title.');
        return;
    }
    
    const formData = new FormData(form);
    
    // Show loading state
    const saveButtons = document.querySelectorAll('.editor-actions .btn');
    saveButtons.forEach(btn => {
        btn.disabled = true;
        btn.textContent = 'Saving...';
    });
    
    fetch('ajax/save-page.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                alert('Page saved successfully!');
                window.location.reload();
            }
        } else {
            alert('Error saving page: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error saving page. Please try again.');
    })
    .finally(() => {
        // Restore button states
        saveButtons.forEach(btn => {
            btn.disabled = false;
        });
        saveButtons[0].textContent = 'Save Draft';
        saveButtons[1].textContent = status === 'published' ? 'Publish' : 'Update';
    });
}

// Insert image function
function insertImage() {
    // Open media library modal
    openMediaLibrary(function(imageUrl) {
        if (imageUrl) {
            document.execCommand('insertImage', false, imageUrl);
            const contentEditor = document.getElementById('page-content');
            const contentHidden = document.getElementById('page-content-hidden');
            if (contentEditor && contentHidden) {
                contentHidden.value = contentEditor.innerHTML;
            }
        }
    });
}

// Select featured image function
function selectFeaturedImage() {
    openMediaLibrary(function(imageUrl, imageId) {
        if (imageUrl && imageId) {
            const preview = document.getElementById('featured-image-preview');
            const hiddenField = document.getElementById('featured-image-id');
            const removeBtn = preview.parentNode.querySelector('.btn-danger');
            
            preview.innerHTML = `<img src="${imageUrl}" alt="Featured Image">`;
            hiddenField.value = imageId;
            removeBtn.style.display = 'inline-block';
        }
    });
}

// Remove featured image function
function removeFeaturedImage() {
    const preview = document.getElementById('featured-image-preview');
    const hiddenField = document.getElementById('featured-image-id');
    const removeBtn = preview.parentNode.querySelector('.btn-danger');
    
    preview.innerHTML = `
        <i class="fas fa-image fa-2x"></i>
        <p>No image selected</p>
    `;
    hiddenField.value = '';
    removeBtn.style.display = 'none';
}

// Media library modal function (placeholder)
function openMediaLibrary(callback) {
    // This would open a modal with media library
    // For now, we'll use a simple prompt
    const imageUrl = prompt('Enter image URL:');
    if (imageUrl) {
        callback(imageUrl, 1); // Mock image ID
    }
}
</script>