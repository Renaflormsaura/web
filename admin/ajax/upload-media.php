<?php
session_start();
require_once '../connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$response = ['success' => false, 'files' => []];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    $uploadDir = '../../uploads/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowedTypes = [
        // Images
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
        // Documents
        'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
        // Spreadsheets
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        // Audio
        'audio/mpeg', 'audio/wav', 'audio/ogg',
        // Video
        'video/mp4', 'video/avi', 'video/mov', 'video/wmv',
        // Archives
        'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed'
    ];
    
    $maxFileSize = 50 * 1024 * 1024; // 50MB
    $uploadedFiles = [];
    $hasErrors = false;
    
    foreach ($_FILES['files']['tmp_name'] as $key => $tmpName) {
        $fileName = $_FILES['files']['name'][$key];
        $fileSize = $_FILES['files']['size'][$key];
        $fileError = $_FILES['files']['error'][$key];
        $fileTmpName = $_FILES['files']['tmp_name'][$key];
        $fileType = $_FILES['files']['type'][$key];
        
        $fileResult = [
            'name' => $fileName,
            'success' => false,
            'error' => ''
        ];
        
        // Check for upload errors
        if ($fileError !== UPLOAD_ERR_OK) {
            $fileResult['error'] = 'Upload error occurred';
            $hasErrors = true;
            $uploadedFiles[] = $fileResult;
            continue;
        }
        
        // Check file size
        if ($fileSize > $maxFileSize) {
            $fileResult['error'] = 'File size exceeds 50MB limit';
            $hasErrors = true;
            $uploadedFiles[] = $fileResult;
            continue;
        }
        
        // Check file type
        if (!in_array($fileType, $allowedTypes)) {
            $fileResult['error'] = 'File type not allowed';
            $hasErrors = true;
            $uploadedFiles[] = $fileResult;
            continue;
        }
        
        // Generate unique filename
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
        $uniqueFileName = $baseName . '_' . time() . '_' . uniqid() . '.' . $fileExtension;
        $filePath = $uploadDir . $uniqueFileName;
        
        // Move uploaded file
        if (move_uploaded_file($fileTmpName, $filePath)) {
            // Determine file type category
            $fileTypeCategory = getFileTypeCategory($fileType);
            
            // Insert into database
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO media (original_name, file_name, file_path, file_size, mime_type, file_type, uploaded_by, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $relativePath = 'uploads/' . $uniqueFileName;
                
                $stmt->execute([
                    $fileName,
                    $uniqueFileName,
                    $relativePath,
                    $fileSize,
                    $fileType,
                    $fileTypeCategory,
                    $_SESSION['user_id']
                ]);
                
                $fileResult['success'] = true;
                $fileResult['id'] = $pdo->lastInsertId();
                $fileResult['size'] = formatFileSize($fileSize);
                $fileResult['url'] = $relativePath;
                
            } catch (PDOException $e) {
                $fileResult['error'] = 'Database error occurred';
                $hasErrors = true;
                // Remove uploaded file since database insert failed
                unlink($filePath);
            }
        } else {
            $fileResult['error'] = 'Failed to move uploaded file';
            $hasErrors = true;
        }
        
        $uploadedFiles[] = $fileResult;
    }
    
    $response['files'] = $uploadedFiles;
    $response['success'] = !$hasErrors;
    
    if ($hasErrors) {
        $response['message'] = 'Some files failed to upload';
    } else {
        $response['message'] = 'All files uploaded successfully';
    }
}

// Helper function to determine file type category
function getFileTypeCategory($mimeType) {
    $categories = [
        'image' => ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
        'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'],
        'spreadsheet' => ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv'],
        'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg'],
        'video' => ['video/mp4', 'video/avi', 'video/mov', 'video/wmv'],
        'archive' => ['application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed']
    ];
    
    foreach ($categories as $category => $types) {
        if (in_array($mimeType, $types)) {
            return $category;
        }
    }
    
    return 'other';
}

// Helper function to format file size
function formatFileSize($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

header('Content-Type: application/json');
echo json_encode($response);
?>