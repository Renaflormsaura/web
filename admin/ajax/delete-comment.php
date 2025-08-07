<?php
// ===============================
// ajax/delete-comment.php
// ===============================
?>
<?php
session_start();
require_once '../connection.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;
    
    if ($id) {
        try {
            // Delete child comments (replies) first
            $stmt = $pdo->prepare("DELETE FROM comments WHERE parent_id = ?");
            $stmt->execute([$id]);
            
            // Delete the main comment
            $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->execute([$id]);
            
            $response['success'] = true;
            $response['message'] = 'Comment deleted successfully';
        } catch (Exception $e) {
            $response['message'] = 'Error deleting comment';
        }
    } else {
        $response['message'] = 'Invalid comment ID';
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>