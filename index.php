<?php
include 'includes/config.php';
requireLogin();

$section = isset($_GET['section']) ? sanitize($_GET['section']) : 'home';
$valid_sections = ['home', 'personal-ministries', 'amm', 'aym', 'woman-ministries'];

if (!in_array($section, $valid_sections)) {
    $section = 'home';
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE (p.ministry_section = ? OR ? = 'home')
                AND p.status = 'approved'";
$section_display = $section === 'home' ? 'home' : $section;
$stmt = $conn->prepare($count_query);
$stmt->bind_param("ss", $section_display, $section_display);
$stmt->execute();
$total_posts = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_posts / $per_page);

// Get posts for the section with pagination
$query = "SELECT p.*, u.username, u.profile_pic, 
          (SELECT COUNT(*) FROM reactions WHERE post_id = p.id AND reaction_type = 'like') as likes,
          (SELECT COUNT(*) FROM reactions WHERE post_id = p.id AND reaction_type = 'dislike') as dislikes,
          (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comments_count
          FROM posts p
          JOIN users u ON p.user_id = u.id
          WHERE (p.ministry_section = ? OR ? = 'home')
          AND p.status = 'approved'
          ORDER BY p.created_at DESC
          LIMIT ? OFFSET ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ssii", $section_display, $section_display, $per_page, $offset);
$stmt->execute();
$posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get active live streams with post info
$live_streams_query = "SELECT ls.*, p.title, p.content, p.ministry_section, p.user_id, u.username
                       FROM live_streams ls
                       JOIN posts p ON ls.post_id = p.id
                       JOIN users u ON p.user_id = u.id
                       WHERE ls.status = 'active'
                       ORDER BY ls.started_at DESC";
$live_streams_result = $conn->query($live_streams_query);
$live_streams = $live_streams_result ? $live_streams_result->fetch_all(MYSQLI_ASSOC) : [];

// Get carousel images from dedicated table
$carousel_query = "SELECT * FROM carousel_images WHERE is_active = TRUE ORDER BY sort_order ASC, id DESC LIMIT 10";
$carousel_result = $conn->query($carousel_query);
$carousel_posts = $carousel_result ? $carousel_result->fetch_all(MYSQLI_ASSOC) : [];

// Get current user's posts for admin quick access
$my_posts = [];
$my_active_streams = [];
if (isLoggedIn()) {
    $stmt = $conn->prepare("SELECT id, title, is_live_stream, status FROM posts WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 5");
    $stmt->bind_param("i", $_SESSION['user']['id']);
    $stmt->execute();
    $my_posts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Check which of my posts have active streams
    foreach ($my_posts as $mp) {
        $check = $conn->prepare("SELECT id FROM live_streams WHERE post_id = ? AND status = 'active' LIMIT 1");
        $check->bind_param("i", $mp['id']);
        $check->execute();
        $hasActive = $check->get_result()->num_rows > 0;
        if ($hasActive) $my_active_streams[] = $mp['id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDA CHURCH,Kwamo Hub - <?php echo ucfirst(str_replace('-', ' ', $section)); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
        }
        .page-container { min-height: 100vh; }

        /* ═══════════════ FULL-WIDTH CAROUSEL ═══════════════ */
        .carousel-full-wrap {
            width: 100vw;
            margin-left: calc(-50vw + 50%);
            overflow: hidden;
            position: relative;
        }
        .carousel-container {
            position: relative; width: 100%; height: 300px; overflow: hidden;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            box-shadow: 0 8px 40px rgba(0,0,0,0.4), inset 0 -2px 0 rgba(255,255,255,0.05);
        }
        .carousel-track {
            display: flex; transition: transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            height: 100%;
        }
        .carousel-slide {
            min-width: 100%; height: 100%; position: relative;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden;
        }
        .carousel-slide img {
            width: 100%; height: 100%; object-fit: cover;
            transition: transform 8s ease-out;
        }
        .carousel-slide .carousel-overlay {
            position: absolute; bottom: 0; left: 0; right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.85));
            padding: 40px; color: white;
        }
        .carousel-overlay h3 { font-size: 26px; margin-bottom: 6px; color: #fff; }
        .carousel-overlay p { color: rgba(255,255,255,0.5); font-size: 14px; }
        .carousel-overlay a {
            display: inline-block; margin-top: 10px; padding: 10px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2); color: white;
            border-radius: 10px; text-decoration: none; font-weight: 600;
            transition: all 0.3s ease;
        }
        .carousel-overlay a:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102,126,234,0.4); }
        .carousel-btn {
            position: absolute; top: 50%; transform: translateY(-50%);
            background: rgba(0,0,0,0.4); backdrop-filter: blur(8px);
            color: white; border: 1px solid rgba(255,255,255,0.15);
            padding: 16px 20px; cursor: pointer; border-radius: 50%;
            font-size: 22px; z-index: 10; transition: all 0.3s ease;
        }
        .carousel-btn:hover { background: rgba(102,126,234,0.6); transform: translateY(-50%) scale(1.1); }
        .carousel-btn.prev { left: 20px; }
        .carousel-btn.next { right: 20px; }
        .carousel-dots {
            position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%);
            display: flex; gap: 10px; z-index: 10;
        }
        .carousel-dot {
            width: 10px; height: 10px; border-radius: 50%;
            background: rgba(255,255,255,0.3); cursor: pointer;
            transition: all 0.3s ease; border: none;
        }
        .carousel-dot.active { background: #667eea; width: 32px; border-radius: 6px; }
        .carousel-empty {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            height: 100%; color: rgba(255,255,255,0.4);
        }
        .carousel-empty .icon { font-size: 64px; margin-bottom: 15px; }

        /* ═══════════════ CENTERED CONTENT LAYOUT ═══════════════ */
        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
            width: 100%;
        }

        /* ─── Section Header ─── */
        .section-header {
            text-align: center;
            margin-bottom: 32px;
            animation: slideIn 0.6s ease-out;
        }
        .section-header h1 {
            font-size: 36px;
            background: linear-gradient(135deg, #667eea, #f093fb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        .section-header p {
            color: rgba(255,255,255,0.4);
            font-size: 16px;
        }

        /* ─── Admin Quick Bar (only for admin) ─── */
        .admin-quick-bar {
            display: flex;
            gap: 16px;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 30px;
            padding: 16px 24px;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            animation: slideIn 0.5s ease-out;
        }
        .admin-quick-bar .aqb-label {
            color: rgba(255,255,255,0.4);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-right: 4px;
        }
        .admin-quick-bar .aqb-btn {
            padding: 8px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .admin-quick-bar .aqb-btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        .admin-quick-bar .aqb-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102,126,234,0.3);
        }
        .admin-quick-bar .aqb-btn-outline {
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.7);
        }
        .admin-quick-bar .aqb-btn-outline:hover {
            background: rgba(255,255,255,0.05);
            border-color: #667eea;
        }

        /* ─── Live Streams Section ─── */
        .live-section-title {
            text-align: center;
            margin-bottom: 24px;
            font-size: 22px;
            color: rgba(255,255,255,0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .live-section-title .live-dot {
            width: 10px; height: 10px;
            background: #ff6b6b;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }
        .live-streams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 48px;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }
        .live-card {
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            position: relative;
            animation: slideIn 0.6s ease-out;
        }
        .live-card:hover { transform: translateY(-6px); box-shadow: 0 16px 48px rgba(0,0,0,0.3); }
        .live-badge {
            position: absolute; top: 15px; left: 15px;
            background: #ff6b6b; color: white;
            padding: 6px 14px; border-radius: 20px;
            font-size: 12px; font-weight: bold; z-index: 10;
            animation: pulse 2s infinite;
        }
        .live-thumbnail {
            width: 100%; height: 180px; overflow: hidden;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }
        .live-thumbnail img { width: 100%; height: 100%; object-fit: cover; }
        .live-info { padding: 20px; }
        .live-info h3 { margin-bottom: 8px; color: rgba(255,255,255,0.9); font-size: 18px; }
        .live-info p { color: rgba(255,255,255,0.45); font-size: 14px; margin-bottom: 16px; }

        /* ─── Posts Grid (Advanced Magazine Layout) ─── */
        .posts-grid {
            max-width: 820px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 28px;
        }

        /* Featured post (first post - hero style) */
        .post-card.featured {
            background: rgba(255,255,255,0.07);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255,255,255,0.10);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            animation: slideIn 0.6s ease-out;
            position: relative;
            overflow: hidden;
        }
        .post-card.featured::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
        }
        .post-card.featured .post-content h3 { font-size: 24px; }
        .post-card.featured .post-content p { font-size: 16px; }

        /* Regular posts (50% width columns after the featured one) */
        .posts-grid-inner {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .post-card {
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.15);
            transition: all 0.35s ease;
            animation: slideIn 0.6s ease-out;
            position: relative;
        }
        .post-card:hover {
            box-shadow: 0 12px 40px rgba(0,0,0,0.25);
            transform: translateY(-4px);
            border-color: rgba(102,126,234,0.2);
        }
        .post-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }
        .user-info {
            display: flex;
            gap: 14px;
            align-items: flex-start;
        }
        .user-avatar {
            width: 44px; height: 44px; border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white; display: flex; align-items: center;
            justify-content: center; font-weight: bold; font-size: 18px;
            flex-shrink: 0;
        }
        .user-info strong { display: block; margin-bottom: 4px; color: rgba(255,255,255,0.9); font-size: 15px; }
        .post-time { color: rgba(255,255,255,0.35); font-size: 12px; }
        .post-actions {
            display: flex; gap: 8px;
        }
        .action-btn {
            background: none; border: none; cursor: pointer;
            font-size: 16px; transition: all 0.3s ease; padding: 4px 8px; text-decoration: none;
        }
        .action-btn:hover { transform: scale(1.2); }
        .action-btn.delete:hover { color: #ff6b6b; }

        .post-content h3 {
            margin-bottom: 10px;
            color: #667eea;
            font-size: 20px;
        }
        .post-content p {
            color: rgba(255,255,255,0.6);
            line-height: 1.7;
            margin-bottom: 14px;
            font-size: 15px;
        }
        .post-image {
            width: 100%;
            max-height: 360px;
            object-fit: cover;
            border-radius: 12px;
            margin-top: 12px;
            margin-bottom: 12px;
        }

        .post-actions-bar {
            display: flex;
            gap: 12px;
            padding-top: 14px;
            border-top: 1px solid rgba(255,255,255,0.06);
        }
        .action {
            flex: 1;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            padding: 10px 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            color: rgba(255,255,255,0.7);
        }
        .action:hover { border-color: #667eea; background: rgba(102,126,234,0.08); }
        .action .count {
            background: rgba(255,255,255,0.06);
            padding: 2px 8px; border-radius: 10px;
            font-size: 12px;
        }

        .empty-state {
            text-align: center; padding: 80px 20px;
            color: rgba(255,255,255,0.3); font-size: 18px;
        }
        .empty-state .icon { font-size: 56px; display: block; margin-bottom: 16px; }

        /* ─── Pagination ─── */
        .pagination-wrap {
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 24px 0;
            flex-wrap: wrap;
        }
        .page-link {
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.10);
            color: rgba(255,255,255,0.6);
        }
        .page-link:hover {
            border-color: #667eea;
            color: #667eea;
            background: rgba(102,126,234,0.06);
        }
        .page-link.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: transparent;
        }

        /* ─── Animations ─── */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* ─── Responsive ─── */
        @media (max-width: 1024px) {
            .posts-grid-inner { grid-template-columns: 1fr; }
            .carousel-container { height: 240px; }
        }
        @media (max-width: 768px) {
            .carousel-container { height: 200px; }
            .carousel-overlay h3 { font-size: 18px; }
            .carousel-overlay { padding: 24px; }
            .content-wrapper { padding: 20px; }
            .section-header h1 { font-size: 26px; }
            .posts-grid-inner { grid-template-columns: 1fr; gap: 18px; }
            .posts-grid { gap: 20px; }
            .post-card { padding: 18px; }
            .post-actions-bar { flex-wrap: wrap; }
            .action { flex: 1 1 calc(50% - 6px); min-width: 100px; }
            .admin-quick-bar { flex-direction: column; }
        }
        @media (max-width: 480px) {
            .carousel-container { height: 160px; }
            .carousel-overlay h3 { font-size: 16px; }
            .carousel-overlay a { padding: 8px 16px; font-size: 13px; }
            .content-wrapper { padding: 14px; }
        }
    </style>
</head>
<body>
    <div class="page-container">
        <!-- Navigation Header -->
        <?php include 'includes/navbar.php'; ?>

        <?php if ($section === 'home'): ?>
        <!-- ═══ FULL-WIDTH CAROUSEL ═══ -->
        <div class="carousel-full-wrap">
            <div class="carousel-container" id="mainCarousel">
                <?php if (empty($carousel_posts)): ?>
                    <div class="carousel-empty">
                        <span class="icon">📸</span>
                        <p>No images to display yet. Check back soon!</p>
                    </div>
                <?php else: ?>
                    <div class="carousel-track" id="carouselTrack">
                        <?php foreach ($carousel_posts as $cp): ?>
                            <div class="carousel-slide">
                                <img src="uploads/carousel/<?php echo e($cp['image_path']); ?>" alt="<?php echo e($cp['caption'] ?: 'Ministry Hub'); ?>">
                                <div class="carousel-overlay">
                                    <h3><?php echo e($cp['caption'] ?: 'Welcome To Seventh-Day Adventist Church Kwamo'); ?></h3>
                                    <p>Sharing faith, hope, and community</p>
                                    <a href="<?php echo e($cp['link_url'] ?: 'index.php'); ?>">Explore →</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-btn prev" onclick="moveCarousel(-1)">‹</button>
                    <button class="carousel-btn next" onclick="moveCarousel(1)">›</button>
                    <div class="carousel-dots" id="carouselDots"></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══ MAIN CONTENT WRAPPER ═══ -->
        <div class="content-wrapper">
            <!-- Section Header -->
            <div class="section-header">
                <h1><?php echo ucfirst(str_replace('-', ' ', $section)); ?></h1>
                <p>Join us in faith and community</p>
            </div>

            <!-- Admin Quick Bar -->
            <?php if (isAdmin()): ?>
            <div class="admin-quick-bar">
                <span class="aqb-label">⚡ Admin Tools</span>
                <a href="create-post.php" class="aqb-btn aqb-btn-primary">✨ New Post</a>
                <a href="admin/dashboard.php" class="aqb-btn aqb-btn-outline">🛡️ Dashboard</a>
                <a href="admin/add_carousel.php" class="aqb-btn aqb-btn-outline">📸 Manage Carousel</a>
                <?php if (!empty($my_posts)): ?>
                    <?php foreach ($my_posts as $mp): ?>
                        <?php if (in_array($mp['id'], $my_active_streams)): ?>
                            <a href="stream.php?post_id=<?php echo $mp['id']; ?>" class="aqb-btn aqb-btn-outline" style="border-color: #ff6b6b; color: #ff6b6b;">🔴 Live: <?php echo e(substr($mp['title'], 0, 18)); ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <span class="aqb-label" style="margin-left: 4px;">📊 Posts: <?php echo count($posts); ?> (p.<?php echo $page; ?>/<?php echo $total_pages; ?>) · Live: <?php echo count($live_streams); ?></span>
            </div>
            <?php endif; ?>

            <!-- Live Stream Section -->
            <?php if (!empty($live_streams)): ?>
            <div class="live-section-title">
                <span class="live-dot"></span> Live Now
            </div>
            <div class="live-streams-grid" id="live-section">
                <?php foreach ($live_streams as $stream): ?>
                    <div class="live-card">
                        <div class="live-badge">🔴 LIVE</div>
                        <div class="live-thumbnail">
                            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='225'%3E%3Crect fill='%23667eea' width='400' height='225'/%3E%3Ctext x='50%' y='50%' font-size='36' fill='white' text-anchor='middle' dy='.3em'%3E📺 Streaming%3C/text%3E%3C/svg%3E" alt="Live Stream">
                        </div>
                        <div class="live-info">
                            <h3><?php echo e($stream['title']); ?></h3>
                            <p>
                                👥 <span class="viewer-count-<?php echo $stream['id']; ?>"><?php echo $stream['viewers_count']; ?></span> watching 
                                • <?php echo ucfirst(str_replace('-', ' ', $stream['ministry_section'])); ?>
                                • by <?php echo e($stream['username']); ?>
                            </p>
                            <a href="stream.php?post_id=<?php echo $stream['post_id']; ?>" class="btn-primary" style="padding: 12px 24px; display: inline-block;">🔴 Join Stream</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Posts Feed - Vertical Layout (one after another) -->
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <span class="icon">📭</span>
                    <p>No posts yet. Check back soon!</p>
                </div>
            <?php else: ?>
                <div class="posts-grid posts-vertical">
                    <?php foreach ($posts as $index => $post): 
                        $hasActiveStream = false;
                        $liveCheck = $conn->prepare("SELECT id FROM live_streams WHERE post_id = ? AND status = 'active' LIMIT 1");
                        $liveCheck->bind_param("i", $post['id']);
                        $liveCheck->execute();
                        $hasActiveStream = $liveCheck->get_result()->num_rows > 0;
                    ?>
                        <article class="post-card" style="animation-delay: <?php echo $index * 0.08; ?>s;">
                            <div class="post-header">
                                <div class="user-info">
                                    <div class="user-avatar"><?php echo strtoupper(substr($post['username'], 0, 1)); ?></div>
                                    <div>
                                        <strong><?php echo e($post['username']); ?></strong>
                                        <span class="post-time"><?php echo date('M d, Y \a\t H:i', strtotime($post['created_at'])); ?></span>
                                    </div>
                                </div>
                                <?php if (isAdmin()): ?>
                                    <div class="post-actions">
                                        <a href="edit-post.php?id=<?php echo $post['id']; ?>" class="action-btn">✏️</a>
                                        <a href="delete-post.php?id=<?php echo $post['id']; ?>&csrf_token=<?php echo urlencode(generateCsrfToken()); ?>" class="action-btn delete" onclick="return confirm('Delete this post?')">🗑️</a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="post-content">
                                <h3><?php echo e($post['title']); ?></h3>
                                <p><?php echo e(substr($post['content'], 0, 300)); ?>...</p>
                                <?php if ($post['post_image']): ?>
                                    <img src="uploads/<?php echo e($post['post_image']); ?>" alt="Post image" class="post-image">
                                <?php endif; ?>
                                <?php if ($post['is_live_stream']): ?>
                                    <span style="display: inline-block; padding: 6px 14px; background: rgba(255,107,107,0.1); color: #ff6b6b; border: 1px solid rgba(255,107,107,0.2); border-radius: 20px; font-size: 13px; font-weight: 600;">📺 Live Stream</span>
                                <?php endif; ?>
                                <?php if ($hasActiveStream): ?>
                                    <span style="display: inline-block; padding: 6px 14px; background: rgba(255,107,107,0.1); color: #dc3545; border: 1px solid #ff6b6b; border-radius: 20px; font-size: 13px; font-weight: 600; margin-left: 8px; animation: pulse 1.5s infinite;">🔴 LIVE NOW</span>
                                <?php endif; ?>
                            </div>

                            <div class="post-actions-bar">
                                <button class="action like-btn" onclick="toggleReaction(<?php echo $post['id']; ?>, 'like')">
                                    👍 Like <span class="count" id="like-count-<?php echo $post['id']; ?>"><?php echo $post['likes']; ?></span>
                                </button>
                                <button class="action dislike-btn" onclick="toggleReaction(<?php echo $post['id']; ?>, 'dislike')">
                                    👎 Dislike <span class="count" id="dislike-count-<?php echo $post['id']; ?>"><?php echo $post['dislikes']; ?></span>
                                </button>
                                <a href="post-detail.php?id=<?php echo $post['id']; ?>" class="action comment-btn">
                                    💬 Comments <span class="count"><?php echo $post['comments_count']; ?></span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination-wrap">
                            <?php if ($page > 1): ?>
                                <a href="?section=<?php echo $section; ?>&page=<?php echo $page - 1; ?>" class="page-link">← Previous</a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?section=<?php echo $section; ?>&page=<?php echo $i; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            <?php if ($page < $total_pages): ?>
                                <a href="?section=<?php echo $section; ?>&page=<?php echo $page + 1; ?>" class="page-link">Next →</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="js/script.js"></script>
    <script>
        // ============ REACTIONS ============
        function toggleReaction(postId, type) {
            fetch('api/reaction.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: postId, reaction_type: type })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const likeCount = document.getElementById('like-count-' + postId);
                    const dislikeCount = document.getElementById('dislike-count-' + postId);
                    if (likeCount) likeCount.textContent = data.likes;
                    if (dislikeCount) dislikeCount.textContent = data.dislikes;
                }
            })
            .catch(err => console.error('Reaction error:', err));
        }

        // ============ CAROUSEL ============
        let carouselIndex = 0;
        let carouselInterval = null;
        const slides = document.querySelectorAll('.carousel-slide');
        const dotsContainer = document.getElementById('carouselDots');

        function initCarousel() {
            if (slides.length === 0) return;
            
            // Create dots
            if (dotsContainer) {
                slides.forEach((_, i) => {
                    const dot = document.createElement('button');
                    dot.className = 'carousel-dot' + (i === 0 ? ' active' : '');
                    dot.onclick = () => goToSlide(i);
                    dotsContainer.appendChild(dot);
                });
            }
            
            // Start auto-play
            startCarouselAutoPlay();
            
            // Pause on hover
            const container = document.getElementById('mainCarousel');
            if (container) {
                container.addEventListener('mouseenter', stopCarouselAutoPlay);
                container.addEventListener('mouseleave', startCarouselAutoPlay);
            }
        }

        function moveCarousel(direction) {
            stopCarouselAutoPlay();
            carouselIndex = (carouselIndex + direction + slides.length) % slides.length;
            updateCarousel();
            startCarouselAutoPlay();
        }

        function goToSlide(index) {
            stopCarouselAutoPlay();
            carouselIndex = index;
            updateCarousel();
            startCarouselAutoPlay();
        }

        function updateCarousel() {
            const track = document.getElementById('carouselTrack');
            if (track) {
                track.style.transform = `translateX(-${carouselIndex * 100}%)`;
            }
            document.querySelectorAll('.carousel-dot').forEach((dot, i) => {
                dot.classList.toggle('active', i === carouselIndex);
            });
        }

        function startCarouselAutoPlay() {
            if (slides.length <= 1) return;
            stopCarouselAutoPlay();
            carouselInterval = setInterval(() => {
                carouselIndex = (carouselIndex + 1) % slides.length;
                updateCarousel();
            }, 4000);
        }

        function stopCarouselAutoPlay() {
            if (carouselInterval) {
                clearInterval(carouselInterval);
                carouselInterval = null;
            }
        }

        // Initialize carousel on DOM ready
        document.addEventListener('DOMContentLoaded', initCarousel);
    </script>
</body>
</html>