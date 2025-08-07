<?php
switch($subpage) {
    case 'all-media':
    case '':
        // Get all media files
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            ORDER BY m.created_at DESC
        ");
        $mediaFiles = $stmt->fetchAll();
        ?>
        <div class="media-all">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Media Library</h2>
                    <a href="?page=media&subpage=upload" class="btn btn-primary">Upload New Media</a>
                </div>
                <div class="card-body">
                    <div class="media-filters">
                        <button class="filter-btn active" data-filter="all">All</button>
                        <button class="filter-btn" data-filter="image">Images</button>
                        <button class="filter-btn" data-filter="document">Documents</button>
                        <button class="filter-btn" data-filter="video">Videos</button>
                        <button class="filter-btn" data-filter="audio">Audio</button>
                        <button class="filter-btn" data-filter="other">Other</button>
                    </div>

                    <?php if (empty($mediaFiles)): ?>
                        <div class="no-media">
                            <i class="fas fa-folder-open fa-4x"></i>
                            <h3>No media files found</h3>
                            <p>Upload your first media file to get started.</p>
                            <a href="?page=media&subpage=upload" class="btn btn-primary">Upload Media</a>
                        </div>
                    <?php else: ?>
                        <div class="media-grid">
                            <?php foreach ($mediaFiles as $file): ?>
                                <div class="media-item" data-type="<?php echo $file['file_type']; ?>">
                                    <div class="media-thumbnail">
                                        <?php if ($file['file_type'] === 'image'): ?>
                                            <img src="<?php echo htmlspecialchars($file['file_path']); ?>" alt="<?php echo htmlspecialchars($file['alt_text'] ?: $file['original_name']); ?>">
                                        <?php else: ?>
                                            <div class="file-icon">
                                                <?php
                                                $icons = [
                                                    'document' => 'fa-file-text',
                                                    'video' => 'fa-file-video',
                                                    'audio' => 'fa-file-audio',
                                                    'spreadsheet' => 'fa-file-excel',
                                                    'archive' => 'fa-file-archive',
                                                    'other' => 'fa-file'
                                                ];
                                                $icon = $icons[$file['file_type']] ?? 'fa-file';
                                                ?>
                                                <i class="fas <?php echo $icon; ?> fa-3x"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="media-info">
                                        <h4><?php echo htmlspecialchars($file['original_name']); ?></h4>
                                        <p class="media-meta">
                                            <?php echo strtoupper($file['file_type']); ?> • 
                                            <?php echo formatFileSize($file['file_size']); ?> •
                                            <?php echo date('M j, Y', strtotime($file['created_at'])); ?>
                                        </p>
                                        <div class="media-actions">
                                            <a href="<?php echo htmlspecialchars($file['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                                            <button class="btn btn-sm btn-primary edit-media-btn" data-id="<?php echo $file['id']; ?>">Edit</button>
                                            <a href="ajax/delete-media.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($file['original_name']); ?>">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'images':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'image'
            ORDER BY m.created_at DESC
        ");
        $images = $stmt->fetchAll();
        ?>
        <div class="media-images">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Images</h2>
                    <a href="?page=media&subpage=upload" class="btn btn-primary">Upload Images</a>
                </div>
                <div class="card-body">
                    <?php if (empty($images)): ?>
                        <p>No images found. <a href="?page=media&subpage=upload">Upload some images</a></p>
                    <?php else: ?>
                        <div class="image-grid">
                            <?php foreach ($images as $image): ?>
                                <div class="image-item">
                                    <img src="<?php echo htmlspecialchars($image['file_path']); ?>" alt="<?php echo htmlspecialchars($image['alt_text'] ?: $image['original_name']); ?>">
                                    <div class="image-overlay">
                                        <h4><?php echo htmlspecialchars($image['original_name']); ?></h4>
                                        <div class="image-actions">
                                            <a href="<?php echo htmlspecialchars($image['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                                            <button class="btn btn-sm btn-primary edit-media-btn" data-id="<?php echo $image['id']; ?>">Edit</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'upload':
        ?>
        <div class="media-upload">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Upload Media Files</h2>
                </div>
                <div class="card-body">
                    <div class="upload-area" id="upload-area">
                        <div class="upload-content">
                            <i class="fas fa-cloud-upload-alt fa-4x"></i>
                            <h3>Drop files to upload</h3>
                            <p>or</p>
                            <button type="button" class="btn btn-primary">Select Files</button>
                            <input type="file" id="media-upload" name="files[]" multiple accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar" style="display: none;">
                        </div>
                        <div class="upload-info">
                            <p><strong>Supported file types:</strong></p>
                            <ul>
                                <li><strong>Images:</strong> JPG, PNG, GIF, WebP</li>
                                <li><strong>Documents:</strong> PDF, DOC, DOCX, TXT</li>
                                <li><strong>Spreadsheets:</strong> XLS, XLSX, CSV</li>
                                <li><strong>Audio:</strong> MP3, WAV, OGG</li>
                                <li><strong>Video:</strong> MP4, AVI, MOV, WMV</li>
                                <li><strong>Archives:</strong> ZIP, RAR, 7Z</li>
                            </ul>
                            <p><strong>Maximum file size:</strong> 50MB per file</p>
                        </div>
                    </div>

                    <div class="upload-progress" id="upload-progress" style="display: none;">
                        <div class="progress-bar">
                            <div class="progress-fill"></div>
                        </div>
                        <p class="progress-text">Uploading...</p>
                    </div>

                    <div class="uploaded-files" id="uploaded-files"></div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'documents':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'document'
            ORDER BY m.created_at DESC
        ");
        $documents = $stmt->fetchAll();
        ?>
        <div class="media-documents">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Documents</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($documents)): ?>
                        <p>No documents found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Uploaded By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documents as $doc): ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-file-text"></i>
                                                <?php echo htmlspecialchars($doc['original_name']); ?>
                                            </td>
                                            <td><?php echo strtoupper(pathinfo($doc['original_name'], PATHINFO_EXTENSION)); ?></td>
                                            <td><?php echo formatFileSize($doc['file_size']); ?></td>
                                            <td><?php echo htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($doc['created_at'])); ?></td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">Download</a>
                                                <a href="ajax/delete-media.php?id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($doc['original_name']); ?>">Delete</a>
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

    case 'audio':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'audio'
            ORDER BY m.created_at DESC
        ");
        $audioFiles = $stmt->fetchAll();
        ?>
        <div class="media-audio">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Audio Files</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($audioFiles)): ?>
                        <p>No audio files found.</p>
                    <?php else: ?>
                        <div class="audio-list">
                            <?php foreach ($audioFiles as $audio): ?>
                                <div class="audio-item">
                                    <div class="audio-info">
                                        <i class="fas fa-file-audio fa-2x"></i>
                                        <div class="audio-details">
                                            <h4><?php echo htmlspecialchars($audio['original_name']); ?></h4>
                                            <p><?php echo formatFileSize($audio['file_size']); ?> • <?php echo date('M j, Y', strtotime($audio['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <div class="audio-player">
                                        <audio controls>
                                            <source src="<?php echo htmlspecialchars($audio['file_path']); ?>" type="<?php echo htmlspecialchars($audio['mime_type']); ?>">
                                            Your browser does not support the audio element.
                                        </audio>
                                    </div>
                                    <div class="audio-actions">
                                        <a href="<?php echo htmlspecialchars($audio['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">Download</a>
                                        <a href="ajax/delete-media.php?id=<?php echo $audio['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($audio['original_name']); ?>">Delete</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'video':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'video'
            ORDER BY m.created_at DESC
        ");
        $videoFiles = $stmt->fetchAll();
        ?>
        <div class="media-video">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Video Files</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($videoFiles)): ?>
                        <p>No video files found.</p>
                    <?php else: ?>
                        <div class="video-grid">
                            <?php foreach ($videoFiles as $video): ?>
                                <div class="video-item">
                                    <div class="video-thumbnail">
                                        <video width="100%" height="200" controls>
                                            <source src="<?php echo htmlspecialchars($video['file_path']); ?>" type="<?php echo htmlspecialchars($video['mime_type']); ?>">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    <div class="video-info">
                                        <h4><?php echo htmlspecialchars($video['original_name']); ?></h4>
                                        <p><?php echo formatFileSize($video['file_size']); ?> • <?php echo date('M j, Y', strtotime($video['created_at'])); ?></p>
                                        <div class="video-actions">
                                            <a href="<?php echo htmlspecialchars($video['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">Download</a>
                                            <a href="ajax/delete-media.php?id=<?php echo $video['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($video['original_name']); ?>">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'spreadsheets':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'spreadsheet'
            ORDER BY m.created_at DESC
        ");
        $spreadsheets = $stmt->fetchAll();
        ?>
        <div class="media-spreadsheets">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Spreadsheets</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($spreadsheets)): ?>
                        <p>No spreadsheets found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Uploaded By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($spreadsheets as $sheet): ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-file-excel"></i>
                                                <?php echo htmlspecialchars($sheet['original_name']); ?>
                                            </td>
                                            <td><?php echo strtoupper(pathinfo($sheet['original_name'], PATHINFO_EXTENSION)); ?></td>
                                            <td><?php echo formatFileSize($sheet['file_size']); ?></td>
                                            <td><?php echo htmlspecialchars($sheet['first_name'] . ' ' . $sheet['last_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($sheet['created_at'])); ?></td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($sheet['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">Download</a>
                                                <a href="ajax/delete-media.php?id=<?php echo $sheet['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($sheet['original_name']); ?>">Delete</a>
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

    case 'archives':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.file_type = 'archive'
            ORDER BY m.created_at DESC
        ");
        $archives = $stmt->fetchAll();
        ?>
        <div class="media-archives">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Archive Files</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($archives)): ?>
                        <p>No archive files found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>File Name</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Uploaded By</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($archives as $archive): ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-file-archive"></i>
                                                <?php echo htmlspecialchars($archive['original_name']); ?>
                                            </td>
                                            <td><?php echo strtoupper(pathinfo($archive['original_name'], PATHINFO_EXTENSION)); ?></td>
                                            <td><?php echo formatFileSize($archive['file_size']); ?></td>
                                            <td><?php echo htmlspecialchars($archive['first_name'] . ' ' . $archive['last_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($archive['created_at'])); ?></td>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($archive['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">Download</a>
                                                <a href="ajax/delete-media.php?id=<?php echo $archive['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($archive['original_name']); ?>">Delete</a>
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

    case 'unattached':
        $stmt = $pdo->query("
            SELECT m.*, u.first_name, u.last_name 
            FROM media m 
            LEFT JOIN users u ON m.uploaded_by = u.id 
            WHERE m.id NOT IN (
                SELECT DISTINCT featured_image_id FROM posts WHERE featured_image_id IS NOT NULL
                UNION
                SELECT DISTINCT media_id FROM post_media WHERE media_id IS NOT NULL
            )
            ORDER BY m.created_at DESC
        ");
        $unattached = $stmt->fetchAll();
        ?>
        <div class="media-unattached">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Unattached Media</h2>
                    <p class="card-subtitle">Media files not currently used in posts or pages</p>
                </div>
                <div class="card-body">
                    <?php if (empty($unattached)): ?>
                        <p>All media files are currently attached to content.</p>
                    <?php else: ?>
                        <div class="media-grid">
                            <?php foreach ($unattached as $file): ?>
                                <div class="media-item" data-type="<?php echo $file['file_type']; ?>">
                                    <div class="media-thumbnail">
                                        <?php if ($file['file_type'] === 'image'): ?>
                                            <img src="<?php echo htmlspecialchars($file['file_path']); ?>" alt="<?php echo htmlspecialchars($file['alt_text'] ?: $file['original_name']); ?>">
                                        <?php else: ?>
                                            <div class="file-icon">
                                                <?php
                                                $icons = [
                                                    'document' => 'fa-file-text',
                                                    'video' => 'fa-file-video',
                                                    'audio' => 'fa-file-audio',
                                                    'spreadsheet' => 'fa-file-excel',
                                                    'archive' => 'fa-file-archive',
                                                    'other' => 'fa-file'
                                                ];
                                                $icon = $icons[$file['file_type']] ?? 'fa-file';
                                                ?>
                                                <i class="fas <?php echo $icon; ?> fa-3x"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="media-info">
                                        <h4><?php echo htmlspecialchars($file['original_name']); ?></h4>
                                        <p class="media-meta">
                                            <?php echo strtoupper($file['file_type']); ?> • 
                                            <?php echo formatFileSize($file['file_size']); ?> •
                                            <?php echo date('M j, Y', strtotime($file['created_at'])); ?>
                                        </p>
                                        <div class="media-actions">
                                            <a href="<?php echo htmlspecialchars($file['file_path']); ?>" target="_blank" class="btn btn-sm btn-secondary">View</a>
                                            <a href="ajax/delete-media.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-danger delete-btn" data-name="<?php echo htmlspecialchars($file['original_name']); ?>">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="bulk-actions" style="margin-top: 20px;">
                            <button class="btn btn-danger" onclick="deleteUnattachedMedia()">Delete All Unattached</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'dates':
        // Get media files grouped by date
        $stmt = $pdo->query("
            SELECT DATE(created_at) as date, COUNT(*) as count, file_type
            FROM media 
            GROUP BY DATE(created_at), file_type 
            ORDER BY date DESC
        ");
        $dateGroups = $stmt->fetchAll();
        
        // Group by date
        $groupedDates = [];
        foreach ($dateGroups as $group) {
            $groupedDates[$group['date']][] = $group;
        }
        ?>
        <div class="media-dates">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Media by Date</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($groupedDates)): ?>
                        <p>No media files found.</p>
                    <?php else: ?>
                        <div class="date-list">
                            <?php foreach ($groupedDates as $date => $types): ?>
                                <div class="date-group">
                                    <h4><?php echo date('F j, Y', strtotime($date)); ?></h4>
                                    <div class="type-counts">
                                        <?php foreach ($types as $type): ?>
                                            <span class="type-badge">
                                                <?php echo ucfirst($type['file_type']); ?>: <?php echo $type['count']; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <a href="?page=media&subpage=all-media&date=<?php echo $date; ?>" class="btn btn-sm btn-secondary">View Files</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        break;

    default:
        echo '<div class="alert alert-info">Select a media section from the menu.</div>';
}

// Helper function for file size formatting
function formatFileSize($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>

<style>
.media-filters {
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

.media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}

.media-item {
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
}

.media-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.media-thumbnail {
    height: 150px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.media-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.file-icon {
    color: #999;
}

.media-info {
    padding: 15px;
}

.media-info h4 {
    margin: 0 0 8px 0;
    font-size: 14px;
    font-weight: 600;
    color: #1d2327;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.media-meta {
    color: #666;
    font-size: 12px;
    margin-bottom: 10px;
    line-height: 1.4;
}

.media-actions {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.btn-sm {
    padding: 4px 8px;
    font-size: 12px;
}

.no-media {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.no-media i {
    color: #ddd;
    margin-bottom: 20px;
}

.no-media h3 {
    margin: 0 0 10px 0;
    color: #1d2327;
}

.no-media p {
    margin-bottom: 20px;
}

/* Image Grid Styles */
.image-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.image-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    background: #f8f9fa;
    transition: transform 0.3s ease;
}

.image-item:hover {
    transform: scale(1.02);
}

.image-item img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
}

.image-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
    color: white;
    padding: 20px 15px 15px;
    transform: translateY(100%);
    transition: transform 0.3s ease;
}

.image-item:hover .image-overlay {
    transform: translateY(0);
}

.image-overlay h4 {
    margin: 0 0 10px 0;
    font-size: 14px;
    color: white;
}

.image-actions {
    display: flex;
    gap: 8px;
}

/* Upload Area Styles */
.upload-area {
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 40px;
    text-align: center;
    background: #fafafa;
    transition: border-color 0.3s ease;
}

.upload-area.drag-over {
    border-color: #0073aa;
    background: #f0f8ff;
}

.upload-content i {
    color: #999;
    margin-bottom: 20px;
}

.upload-content h3 {
    margin: 0 0 10px 0;
    color: #1d2327;
}

.upload-content p {
    margin: 10px 0;
    color: #666;
}

.upload-info {
    margin-top: 30px;
    text-align: left;
    background: white;
    padding: 20px;
    border-radius: 6px;
    border: 1px solid #ddd;
}

.upload-info ul {
    margin: 10px 0;
    padding-left: 20px;
}

.upload-info li {
    margin-bottom: 5px;
}

.upload-progress {
    margin-top: 20px;
}

.progress-bar {
    width: 100%;
    height: 20px;
    background: #f1f1f1;
    border-radius: 10px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(45deg, #0073aa, #005a87);
    width: 0%;
    transition: width 0.3s ease;
}

.progress-text {
    text-align: center;
    margin-top: 10px;
    color: #666;
}

.uploaded-files {
    margin-top: 20px;
}

.uploaded-file {
    display: flex;
    align-items: center;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
    margin-bottom: 10px;
}

.uploaded-file i {
    margin-right: 10px;
    color: #0073aa;
}

.uploaded-file .file-info {
    flex: 1;
}

.uploaded-file .file-name {
    font-weight: 600;
    margin-bottom: 2px;
}

.uploaded-file .file-size {
    font-size: 12px;
    color: #666;
}

.uploaded-file .file-status {
    color: #28a745;
    font-size: 12px;
}

.uploaded-file.error .file-status {
    color: #dc3545;
}

/* Audio Styles */
.audio-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.audio-item {
    display: flex;
    align-items: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.audio-info {
    display: flex;
    align-items: center;
    margin-right: 20px;
    min-width: 200px;
}

.audio-info i {
    margin-right: 15px;
    color: #0073aa;
}

.audio-details h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
    color: #1d2327;
}

.audio-details p {
    margin: 0;
    font-size: 12px;
    color: #666;
}

.audio-player {
    flex: 1;
    margin-right: 20px;
}

.audio-player audio {
    width: 100%;
    height: 40px;
}

.audio-actions {
    display: flex;
    gap: 8px;
}

/* Video Styles */
.video-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.video-item {
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    background: #f8f9fa;
}

.video-thumbnail video {
    width: 100%;
    display: block;
}

.video-info {
    padding: 15px;
}

.video-info h4 {
    margin: 0 0 8px 0;
    font-size: 14px;
    color: #1d2327;
}

.video-info p {
    margin: 0 0 12px 0;
    font-size: 12px;
    color: #666;
}

.video-actions {
    display: flex;
    gap: 8px;
}

/* Date Styles */
.date-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.date-group {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.date-group h4 {
    margin: 0 0 10px 0;
    color: #1d2327;
}

.type-counts {
    margin-bottom: 15px;
}

.type-badge {
    display: inline-block;
    padding: 4px 8px;
    background: #0073aa;
    color: white;
    border-radius: 4px;
    font-size: 12px;
    margin-right: 8px;
    margin-bottom: 5px;
}

/* Table Styles */
.table-responsive {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 0;
}

.table th,
.table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
    vertical-align: middle;
}

.table th {
    font-weight: 600;
    background: #f8f9fa;
    color: #1d2327;
}

.table td i {
    margin-right: 8px;
    color: #0073aa;
}

/* Bulk Actions */
.bulk-actions {
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #ddd;
}

/* Button Styles */
.btn {
    display: inline-block;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 500;
    text-align: center;
    text-decoration: none;
    border: 1px solid transparent;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary {
    background: #0073aa;
    color: white;
    border-color: #0073aa;
}

.btn-primary:hover {
    background: #005a87;
    border-color: #005a87;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border-color: #6c757d;
}

.btn-secondary:hover {
    background: #5a6268;
    border-color: #5a6268;
}

.btn-danger {
    background: #dc3545;
    color: white;
    border-color: #dc3545;
}

.btn-danger:hover {
    background: #c82333;
    border-color: #c82333;
}

.btn-sm {
    padding: 4px 8px;
    font-size: 12px;
}

/* Card Styles */
.card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
}

.card-header {
    padding: 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-title {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #1d2327;
}

.card-subtitle {
    margin: 5px 0 0 0;
    font-size: 14px;
    color: #666;
}

.card-body {
    padding: 20px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .media-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
    }
    
    .image-grid {
        grid-template-columns: 1fr;
    }
    
    .video-grid {
        grid-template-columns: 1fr;
    }
    
    .audio-item {
        flex-direction: column;
        align-items: stretch;
    }
    
    .audio-info {
        margin-right: 0;
        margin-bottom: 15px;
        min-width: auto;
    }
    
    .audio-player {
        margin-right: 0;
        margin-bottom: 15px;
    }
    
    .card-header {
        flex-direction: column;
        align-items: stretch;
        gap: 15px;
    }
    
    .media-filters {
        gap: 5px;
    }
    
    .filter-btn {
        padding: 6px 12px;
        font-size: 12px;
    }
}

/* JavaScript Functionality Styles */
.media-item.hidden {
    display: none;
}

.edit-media-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
}

.edit-media-modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    max-height: 80%;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-title {
    margin: 0;
    font-size: 18px;
    color: #1d2327;
}

.close-btn {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.close-btn:hover {
    color: #000;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #1d2327;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-group textarea {
    height: 80px;
    resize: vertical;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

/* Alert Styles */
.alert {
    padding: 15px;
    border: 1px solid transparent;
    border-radius: 4px;
    margin-bottom: 20px;
}

.alert-info {
    color: #0c5460;
    background-color: #d1ecf1;
    border-color: #bee5eb;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Media filtering functionality
    const filterBtns = document.querySelectorAll('.filter-btn');
    const mediaItems = document.querySelectorAll('.media-item');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.dataset.filter;
            
            // Update active button
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Filter media items
            mediaItems.forEach(item => {
                if (filter === 'all' || item.dataset.type === filter) {
                    item.classList.remove('hidden');
                } else {
                    item.classList.add('hidden');
                }
            });
        });
    });
    
    // File upload functionality
    const uploadArea = document.getElementById('upload-area');
    const fileInput = document.getElementById('media-upload');
    const uploadBtn = uploadArea?.querySelector('.btn-primary');
    const uploadProgress = document.getElementById('upload-progress');
    const uploadedFiles = document.getElementById('uploaded-files');
    
    if (uploadArea && fileInput) {
        // Click to select files
        uploadBtn?.addEventListener('click', () => fileInput.click());
        
        // Drag and drop functionality
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('drag-over');
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            const files = e.dataTransfer.files;
            handleFileUpload(files);
        });
        
        // File input change
        fileInput.addEventListener('change', function() {
            handleFileUpload(this.files);
        });
    }
    
    // Handle file upload
    function handleFileUpload(files) {
        if (files.length === 0) return;
        
        const formData = new FormData();
        Array.from(files).forEach(file => {
            formData.append('files[]', file);
        });
        
        // Show progress
        uploadProgress.style.display = 'block';
        const progressFill = uploadProgress.querySelector('.progress-fill');
        const progressText = uploadProgress.querySelector('.progress-text');
        
        // Upload files
        fetch('ajax/upload-media.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            uploadProgress.style.display = 'none';
            
            if (data.success) {
                displayUploadResults(data.files);
                // Refresh page after successful upload
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                alert('Upload failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            uploadProgress.style.display = 'none';
            console.error('Upload error:', error);
            alert('Upload failed. Please try again.');
        });
    }
    
    // Display upload results
    function displayUploadResults(files) {
        uploadedFiles.innerHTML = '';
        
        files.forEach(file => {
            const fileDiv = document.createElement('div');
            fileDiv.className = `uploaded-file ${file.success ? '' : 'error'}`;
            fileDiv.innerHTML = `
                <i class="fas fa-file"></i>
                <div class="file-info">
                    <div class="file-name">${file.name}</div>
                    <div class="file-size">${file.size || ''}</div>
                    <div class="file-status">${file.success ? 'Uploaded successfully' : file.error}</div>
                </div>
            `;
            uploadedFiles.appendChild(fileDiv);
        });
    }
    
    // Delete confirmation
    const deleteBtns = document.querySelectorAll('.delete-btn');
    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const fileName = this.dataset.name;
            if (confirm(`Are you sure you want to delete "${fileName}"?`)) {
                window.location.href = this.href;
            }
        });
    });
    
    // Edit media functionality
    const editBtns = document.querySelectorAll('.edit-media-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const mediaId = this.dataset.id;
            openEditModal(mediaId);
        });
    });
});

// Edit media modal functions
function openEditModal(mediaId) {
    // Create modal if it doesn't exist
    let modal = document.getElementById('edit-media-modal');
    if (!modal) {
        modal = createEditModal();
        document.body.appendChild(modal);
    }
    
    // Load media data
    fetch(`ajax/get-media.php?id=${mediaId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateEditForm(data.media);
                modal.classList.add('show');
            } else {
                alert('Failed to load media data');
            }
        })
        .catch(error => {
            console.error('Error loading media:', error);
            alert('Failed to load media data');
        });
}

function createEditModal() {
    const modal = document.createElement('div');
    modal.id = 'edit-media-modal';
    modal.className = 'edit-media-modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Media</h3>
                <button type="button" class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="edit-media-form">
                <input type="hidden" id="media-id" name="id">
                <div class="form-group">
                    <label for="media-title">Title</label>
                    <input type="text" id="media-title" name="title">
                </div>
                <div class="form-group">
                    <label for="media-alt">Alt Text</label>
                    <input type="text" id="media-alt" name="alt_text">
                </div>
                <div class="form-group">
                    <label for="media-description">Description</label>
                    <textarea id="media-description" name="description"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    `;
    
    // Add form submit handler
    modal.querySelector('#edit-media-form').addEventListener('submit', function(e) {
        e.preventDefault();
        saveMediaChanges();
    });
    
    return modal;
}

function populateEditForm(media) {
    document.getElementById('media-id').value = media.id;
    document.getElementById('media-title').value = media.title || '';
    document.getElementById('media-alt').value = media.alt_text || '';
    document.getElementById('media-description').value = media.description || '';
}

function closeEditModal() {
    const modal = document.getElementById('edit-media-modal');
    if (modal) {
        modal.classList.remove('show');
    }
}

function saveMediaChanges() {
    const form = document.getElementById('edit-media-form');
    const formData = new FormData(form);
    
    fetch('ajax/update-media.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeEditModal();
            // Refresh page to show changes
            window.location.reload();
        } else {
            alert('Failed to save changes: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error saving changes:', error);
        alert('Failed to save changes');
    });
}

// Delete all unattached media
function deleteUnattachedMedia() {
    if (confirm('Are you sure you want to delete all unattached media files? This action cannot be undone.')) {
        fetch('ajax/delete-unattached-media.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Successfully deleted ${data.count} unattached media files.`);
                window.location.reload();
            } else {
                alert('Failed to delete unattached media: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error deleting unattached media:', error);
            alert('Failed to delete unattached media');
        });
    }
}
</script>