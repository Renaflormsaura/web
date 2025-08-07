<?php
require_once 'connection.php';

// Get published posts
$stmt = $pdo->query("
    SELECT p.*, u.first_name, u.last_name, c.name as category_name 
    FROM posts p 
    LEFT JOIN users u ON p.author_id = u.id 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'published'
    ORDER BY p.created_at DESC 
    LIMIT 10
");
$posts = $stmt->fetchAll();

// Get published pages
$stmt = $pdo->query("SELECT * FROM pages WHERE status = 'published' ORDER BY title");
$pages = $stmt->fetchAll();

// Get site settings
$stmt = $pdo->query("SELECT * FROM site_settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_name']] = $row['setting_value'];
}

$siteTitle = $settings['site_title'] ?? 'PUP Accreditation System';
$siteDescription = $settings['site_description'] ?? 'Polytechnic University of the Philippines Accreditation Management System';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($siteTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($siteDescription); ?>">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
            line-height: 1.6;
            color: #333;
        }

        header {
            background: #1a1a1a;
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo i {
            margin-right: 10px;
            color: #0073aa;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            transition: color 0.3s;
        }

        nav a:hover {
            color: #0073aa;
        }

        .admin-link {
            background: #0073aa;
            padding: 8px 16px;
            border-radius: 4px;
            transition: background 0.3s;
        }

        .admin-link:hover {
            background: #005a87;
            color: white !important;
        }

        .hero {
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 600"><rect fill="%23f0f0f0" width="1200" height="600"/><path fill="%230073aa" d="M0,300L50,280C100,260,200,220,300,200C400,180,500,180,600,200C700,220,800,260,900,280C1000,300,1100,300,1150,300L1200,300V600H1150C1100,600,1000,600,900,600C800,600,700,600,600,600C500,600,400,600,300,600C200,600,100,600,50,600H0V300Z"/></svg>');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 100px 0;
        }

        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .btn {
            display: inline-block;
            background: #0073aa;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }

        .btn:hover {
            background: #005a87;
        }

        .main-content {
            padding: 80px 0;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
            margin-top: 40px;
        }

        .posts-section h2,
        .sidebar h3 {
            margin-bottom: 30px;
            color: #1a1a1a;
        }

        .post-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .post-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
        }

        .post-image {
            height: 200px;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #999;
        }

        .post-content {
            padding: 20px;
        }

        .post-title {
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        .post-title a {
            color: #1a1a1a;
            text-decoration: none;
        }

        .post-title a:hover {
            color: #0073aa;
        }

        .post-meta {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .post-excerpt {
            color: #555;
            line-height: 1.6;
        }

        .sidebar {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            height: fit-content;
        }

        .widget {
            margin-bottom: 30px;
        }

        .widget h4 {
            margin-bottom: 15px;
            color: #1a1a1a;
        }

        .widget ul {
            list-style: none;
        }

        .widget ul li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .widget ul li:last-child {
            border-bottom: none;
        }

        .widget ul li a {
            color: #555;
            text-decoration: none;
        }

        .widget ul li a:hover {
            color: #0073aa;
        }

        footer {
            background: #1a1a1a;
            color: white;
            text-align: center;
            padding: 40px 0;
        }

        .no-posts {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .no-posts i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 20px;
            }

            nav ul {
                gap: 20px;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .content-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-graduation-cap"></i>
                    <?php echo htmlspecialchars($siteTitle); ?>
                </div>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <?php foreach ($pages as $page): ?>
                            <li><a href="page.php?slug=<?php echo urlencode($page['slug']); ?>"><?php echo htmlspecialchars($page['title']); ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="login.php" class="admin-link"><i class="fas fa-user-shield"></i> Admin</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h1><?php echo htmlspecialchars($siteTitle); ?></h1>
            <p><?php echo htmlspecialchars($siteDescription); ?></p>
            <a href="#content" class="btn">Learn More</a>
        </div>
    </section>

    <main class="main-content" id="content">
        <div class="container">
            <div class="content-grid">
                <div class="posts-section">
                    <h2>Latest News & Updates</h2>
                    
                    <?php if (empty($posts)): ?>
                        <div class="no-posts">
                            <i class="fas fa-newspaper"></i>
                            <h3>No Posts Yet</h3>
                            <p>Check back later for the latest news and updates.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <article class="post-card">
                                <?php if ($post['featured_image']): ?>
                                    <div class="post-image">
                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                <?php else: ?>
                                    <div class="post-image">
                                        <i class="fas fa-image fa-3x"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="post-content">
                                    <h3 class="post-title">
                                        <a href="post.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a>
                                    </h3>
                                    <div class="post-meta">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?>
                                        <i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?>
                                        <?php if ($post['category_name']): ?>
                                            <i class="fas fa-folder"></i> <?php echo htmlspecialchars($post['category_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($post['excerpt']): ?>
                                        <div class="post-excerpt">
                                            <?php echo htmlspecialchars($post['excerpt']); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="post-excerpt">
                                            <?php echo substr(strip_tags($post['content']), 0, 150) . '...'; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <aside class="sidebar">
                    <div class="widget">
                        <h4>Quick Links</h4>
                        <ul>
                            <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Admin Login</a></li>
                            <li><a href="#"><i class="fas fa-info-circle"></i> About PUP</a></li>
                            <li><a href="#"><i class="fas fa-certificate"></i> Accreditation Info</a></li>
                            <li><a href="#"><i class="fas fa-phone"></i> Contact Us</a></li>
                        </ul>
                    </div>

                    <?php if (!empty($pages)): ?>
                    <div class="widget">
                        <h4>Pages</h4>
                        <ul>
                            <?php foreach ($pages as $page): ?>
                                <li><a href="page.php?slug=<?php echo urlencode($page['slug']); ?>"><?php echo htmlspecialchars($page['title']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <div class="widget">
                        <h4>Contact Information</h4>
                        <p><strong>Polytechnic University of the Philippines</strong></p>
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($settings['admin_email'] ?? 'admin@pup.edu.ph'); ?></p>
                        <p><i class="fas fa-phone"></i> (02) 5335-1PUP</p>
                        <p><i class="fas fa-map-marker-alt"></i>Unisan PUP Campus</p>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Polytechnic University of the Philippines. All rights reserved.</p>
            <p>Accreditation Management System</p>
        </div>
    </footer>
</body>
</html>