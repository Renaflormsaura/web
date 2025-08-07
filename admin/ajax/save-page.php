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
        $status = $_POST['status'] ?? 'draft';
        $template = $_POST['template'] ?? 'default';
        $parent_id = $_POST['parent_id'] ?: null;
        $page_order = (int)($_POST['page_order'] ?? 0);
        $featured_image_id = $_POST['featured_image_id'] ?: null;
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');
        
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
            $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $id]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM pages WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        
        if ($stmt->fetch()) {
            $slug = $slug . '-' . time();
        }
        
        // Validate parent page (prevent circular reference)
        if ($parent_id && $id) {
            if (!isValidParent($pdo, $id, $parent_id)) {
                throw new Exception('Invalid parent page selected (circular reference detected)');
            }
        }
        
        $pdo->beginTransaction();
        
        if ($id) {
            // Update existing page
            $stmt = $pdo->prepare("
                UPDATE pages SET 
                    title = ?, slug = ?, content = ?, status = ?, template = ?,
                    parent_id = ?, page_order = ?, featured_image_id = ?,
                    meta_title = ?, meta_description = ?, meta_keywords = ?,
                    updated_at = NOW()
                WHERE id = ? AND author_id = ?
            ");
            
            $stmt->execute([
                $title, $slug, $content, $status, $template,
                $parent_id, $page_order, $featured_image_id,
                $meta_title, $meta_description, $meta_keywords,
                $id, $_SESSION['user_id']
            ]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Page not found or access denied');
            }
            
            $pageId = $id;
        } else {
            // Create new page
            $stmt = $pdo->prepare("
                INSERT INTO pages (title, slug, content, status, template, parent_id, page_order,
                                 featured_image_id, meta_title, meta_description, meta_keywords, 
                                 author_id, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                $title, $slug, $content, $status, $template, $parent_id, $page_order,
                $featured_image_id, $meta_title, $meta_description, $meta_keywords,
                $_SESSION['user_id']
            ]);
            
            $pageId = $pdo->lastInsertId();
        }
        
        $pdo->commit();
        
        $response['success'] = true;
        $response['message'] = $id ? 'Page updated successfully' : 'Page created successfully';
        $response['page_id'] = $pageId;
        
        if (!$id) {
            $response['redirect'] = "?page=pages&subpage=edit&id={$pageId}";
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

// Helper function to check if parent is valid (prevents circular reference)
function isValidParent($pdo, $pageId, $parentId) {
    // Check if the parent is a descendant of the current page
    $currentParent = $parentId;
    $visited = [];
    
    while ($currentParent) {
        if ($currentParent == $pageId || in_array($currentParent, $visited)) {
            return false; // Circular reference detected
        }
        
        $visited[] = $currentParent;
        
        $stmt = $pdo->prepare("SELECT parent_id FROM pages WHERE id = ?");
        $stmt->execute([$currentParent]);
        $result = $stmt->fetch();
        
        $currentParent = $result ? $result['parent_id'] : null;
    }
    
    return true;
}

header('Content-Type: application/json');
echo json_encode($response);
?>