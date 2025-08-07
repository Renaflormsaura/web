<?php
session_start();
require_once '../connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $id = $_POST['id'] ?? null;
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $content = $_POST['content'] ?? '';
        $excerpt = trim($_POST['excerpt'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $featured_image_id = $_POST['featured_image_id'] ?: null;
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');
        $categories = $_POST['categories'] ?? [];
        $tags = $_POST['tags'] ?? '';
        
        // Validate required fields
        if (empty($title)) {
            throw new Exception('Title is required');
        }
        
        // Generate slug if empty
        if (empty($slug)) {
            $slug = generateSlug($title);
        } else {
            $slug = generateSlug($slug);
        }
        
        // Check if slug is unique
        if ($id) {
            $stmt = $pdo->prepare("SELECT id FROM posts WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $id]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM posts WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        
        if ($stmt->fetch()) {
            $slug = $slug . '-' . time();
        }
        
        // Auto-generate excerpt if empty
        if (empty($excerpt)) {
            $excerpt = generateExcerpt($content);
        }
        
        $pdo->beginTransaction();
        
        if ($id) {
            // Update existing post
            $stmt = $pdo->prepare("
                UPDATE posts SET 
                    title = ?, slug = ?, content = ?, excerpt = ?, status = ?, 
                    featured_image_id = ?, meta_title = ?, meta_description = ?, meta_keywords = ?,
                    updated_at = NOW()
                WHERE id = ? AND author_id = ?
            ");
            
            $stmt->execute([
                $title, $slug, $content, $excerpt, $status,
                $featured_image_id, $meta_title, $meta_description, $meta_keywords,
                $id, $_SESSION['user_id']
            ]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Post not found or access denied');
            }
            
            $postId = $id;
        } else {
            // Create new post
            $stmt = $pdo->prepare("
                INSERT INTO posts (title, slug, content, excerpt, status, featured_image_id, 
                                 meta_title, meta_description, meta_keywords, author_id, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                $title, $slug, $content, $excerpt, $status,
                $featured_image_id, $meta_title, $meta_description, $meta_keywords,
                $_SESSION['user_id']
            ]);
            
            $postId = $pdo->lastInsertId();
        }
        
        // Handle categories
        if (!empty($categories)) {
            // Remove existing categories
            $stmt = $pdo->prepare("DELETE FROM post_categories WHERE post_id = ?");
            $stmt->execute([$postId]);
            
            // Add new categories
            $stmt = $pdo->prepare("INSERT INTO post_categories (post_id, category_id) VALUES (?, ?)");
            foreach ($categories as $categoryId) {
                $stmt->execute([$postId, $categoryId]);
            }
        }
        
        // Handle tags
        if (!empty($tags)) {
            // Remove existing tags
            $stmt = $pdo->prepare("DELETE FROM post_tags WHERE post_id = ?");
            $stmt->execute([$postId]);
            
            // Process tags
            $tagNames = array_map('trim', explode(',', $tags));
            $tagNames = array_filter($tagNames); // Remove empty tags
            
            foreach ($tagNames as $tagName) {
                // Check if tag exists
                $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                $stmt->execute([$tagName]);
                $tag = $stmt->fetch();
                
                if ($tag) {
                    $tagId = $tag['id'];
                } else {
                    // Create new tag
                    $stmt = $pdo->prepare("INSERT INTO tags (name, slug, created_at) VALUES (?, ?, NOW())");
                    $tagSlug = generateSlug($tagName);
                    $stmt->execute([$tagName, $tagSlug]);
                    $tagId = $pdo->lastInsertId();
                }
                
                // Link tag to post
                $stmt = $pdo->prepare("INSERT INTO post_tags (post_id, tag_id) VALUES (?, ?)");
                $stmt->execute([$postId, $tagId]);
            }
        }
        
        $pdo->commit();
        
        $response['success'] = true;
        $response['message'] = $id ? 'Post updated successfully' : 'Post created successfully';
        $response['post_id'] = $postId;
        
        if (!$id) {
            $response['redirect'] = "?page=posts&subpage=edit&id={$postId}";
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $response['message'] = $e->getMessage();
    }
}

// Helper function to generate slug
function generateSlug($text) {
    $slug = strtolower($text);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

// Helper function to generate excerpt
function generateExcerpt($content, $length = 150) {
    $content = strip_tags($content);
    $content = preg_replace('/\s+/', ' ', $content);
    $content = trim($content);
    
    if (strlen($content) <= $length) {
        return $content;
    }
    
    $excerpt = substr($content, 0, $length);
    $lastSpace = strrpos($excerpt, ' ');
    
    if ($lastSpace !== false) {
        $excerpt = substr($excerpt, 0, $lastSpace);
    }
    
    return $excerpt . '...';
}

header('Content-Type: application/json');
echo json_encode($response);
?>