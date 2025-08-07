<?php
// Database connection configuration
$host = 'localhost';
$dbname = 'RAJL_Accreditation';
$username = 'root';
$password = '';

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'super_admin');
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit();
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function uploadFile($file, $uploadDir = 'uploads/') {
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowedTypes = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'document' => ['pdf', 'doc', 'docx', 'txt'],
        'spreadsheet' => ['xls', 'xlsx', 'csv'],
        'audio' => ['mp3', 'wav', 'ogg'],
        'video' => ['mp4', 'avi', 'mov', 'wmv'],
        'archive' => ['zip', 'rar', '7z', 'tar', 'gz']
    ];
    
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileType = 'other';
    
    foreach ($allowedTypes as $type => $extensions) {
        if (in_array($fileExtension, $extensions)) {
            $fileType = $type;
            break;
        }
    }
    
    $fileName = uniqid() . '_' . basename($file['name']);
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return [
            'success' => true,
            'filename' => $fileName,
            'filepath' => $filePath,
            'filetype' => $fileType,
            'original_name' => $file['name'],
            'mime_type' => $file['type'],
            'file_size' => $file['size']
        ];
    }
    
    return ['success' => false, 'error' => 'File upload failed'];
}

// Check if uploads directory exists, create if not
if (!file_exists('uploads/')) {
    mkdir('uploads/', 0755, true);
}
?>