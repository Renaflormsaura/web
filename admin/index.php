<?php
require_once '../connection.php';
requireAdmin();

// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$subpage = isset($_GET['subpage']) ? $_GET['subpage'] : '';

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$currentUser = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PUP Accreditation - Admin Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/admin-style.css" rel="stylesheet">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-graduation-cap"></i> PUP Admin</h3>
            </div>
            
            <ul class="sidebar-menu">
                <!-- Dashboard -->
                <li class="menu-item <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                    <a href="#" class="menu-link" data-toggle="dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>
                    <ul class="submenu" id="dashboard-menu">
                        <li><a href="?page=dashboard&subpage=home" class="<?php echo $subpage === 'home' ? 'active' : ''; ?>">Home</a></li>
                        <li><a href="?page=dashboard&subpage=updates" class="<?php echo $subpage === 'updates' ? 'active' : ''; ?>">Updates</a></li>
                    </ul>
                </li>

                <!-- Posts -->
                <li class="menu-item <?php echo $page === 'posts' ? 'active' : ''; ?>">
                    <a href="#" class="menu-link" data-toggle="posts">
                        <i class="fas fa-edit"></i> Posts
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>
                    <ul class="submenu" id="posts-menu">
                        <li><a href="?page=posts&subpage=all" class="<?php echo $subpage === 'all' ? 'active' : ''; ?>">All Posts</a></li>
                        <li><a href="?page=posts&subpage=add" class="<?php echo $subpage === 'add' ? 'active' : ''; ?>">Add Post</a></li>
                        <li><a href="?page=posts&subpage=categories" class="<?php echo $subpage === 'categories' ? 'active' : ''; ?>">Categories</a></li>
                    </ul>
                </li>

                <!-- Media -->
                <li class="menu-item <?php echo $page === 'media' ? 'active' : ''; ?>">
                    <a href="#" class="menu-link" data-toggle="media">
                        <i class="fas fa-photo-video"></i> Media
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>
                    <ul class="submenu" id="media-menu">
                        <li class="has-submenu">
                            <a href="#" data-toggle="library">Library <i class="fas fa-chevron-right"></i></a>
                            <ul class="submenu level-2" id="library-menu">
                                <li><a href="?page=media&subpage=all-media" class="<?php echo $subpage === 'all-media' ? 'active' : ''; ?>">All Media</a></li>
                                <li class="has-submenu">
                                    <a href="#" data-toggle="media-types">All Media <i class="fas fa-chevron-right"></i></a>
                                    <ul class="submenu level-3" id="media-types-menu">
                                        <li><a href="?page=media&subpage=images">Images</a></li>
                                        <li><a href="?page=media&subpage=audio">Audio</a></li>
                                        <li><a href="?page=media&subpage=video">Video</a></li>
                                        <li><a href="?page=media&subpage=documents">Documents</a></li>
                                        <li><a href="?page=media&subpage=spreadsheets">Spreadsheets</a></li>
                                        <li><a href="?page=media&subpage=archives">Archives</a></li>
                                        <li><a href="?page=media&subpage=unattached">Unattached</a></li>
                                    </ul>
                                </li>
                                <li><a href="?page=media&subpage=dates">Dates</a></li>
                            </ul>
                        </li>
                        <li><a href="?page=media&subpage=upload" class="<?php echo $subpage === 'upload' ? 'active' : ''; ?>">Add Media File</a></li>
                    </ul>
                </li>

                <!-- Pages -->
                <li class="menu-item <?php echo $page === 'pages' ? 'active' : ''; ?>">
                    <a href="#" class="menu-link" data-toggle="pages">
                        <i class="fas fa-file-alt"></i> Pages
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>
                    <ul class="submenu" id="pages-menu">
                        <li><a href="?page=pages&subpage=all" class="<?php echo $subpage === 'all' ? 'active' : ''; ?>">All Pages</a></li>
                        <li><a href="?page=pages&subpage=add" class="<?php echo $subpage === 'add' ? 'active' : ''; ?>">Add Page</a></li>
                    </ul>
                </li>

                <!-- Comments -->
                <li class="menu-item <?php echo $page === 'comments' ? 'active' : ''; ?>">
                    <a href="?page=comments" class="menu-link">
                        <i class="fas fa-comments"></i> Comments
                    </a>
                </li>

                <!-- Users -->
                <li class="menu-item <?php echo $page === 'users' ? 'active' : ''; ?>">
                    <a href="#" class="menu-link" data-toggle="users">
                        <i class="fas fa-users"></i> Users
                        <i class="fas fa-chevron-down arrow"></i>
                    </a>
                    <ul class="submenu" id="users-menu">
                        <li><a href="?page=users&subpage=all" class="<?php echo $subpage === 'all' ? 'active' : ''; ?>">All Users</a></li>
                        <li><a href="?page=users&subpage=add" class="<?php echo $subpage === 'add' ? 'active' : ''; ?>">Add User</a></li>
                        <li><a href="?page=users&subpage=profile" class="<?php echo $subpage === 'profile' ? 'active' : ''; ?>">Profile</a></li>
                    </ul>
                </li>
            </ul>

            <div class="sidebar-footer">
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="top-bar-left">
                    <button class="sidebar-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="page-title"><?php echo ucfirst(str_replace('-', ' ', $page)); ?></h1>
                </div>
                <div class="top-bar-right">
                    <span class="user-greeting">Welcome, <?php echo $currentUser['first_name']; ?>!</span>
                    <a href="../index.php" class="view-site-btn" target="_blank">
                        <i class="fas fa-external-link-alt"></i> View Site
                    </a>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <?php
                switch($page) {
                    case 'dashboard':
                        include 'pages/dashboard.php';
                        break;
                    case 'posts':
                        include 'pages/posts.php';
                        break;
                    case 'media':
                        include 'pages/media.php';
                        break;
                    case 'pages':
                        include 'pages/pages.php';
                        break;
                    case 'comments':
                        include 'pages/comments.php';
                        break;
                    case 'users':
                        include 'pages/users.php';
                        break;
                    default:
                        include 'pages/dashboard.php';
                }
                ?>
            </div>
        </div>
    </div>

    <script src="js/admin-script.js"></script>
</body>
</html>