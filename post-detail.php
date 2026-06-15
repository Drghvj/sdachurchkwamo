<?php
include 'includes/config.php';
requireLogin();

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get post details
$stmt = $conn->prepare("SELECT p.*, u.username, u.profile_pic,
                       (SELECT COUNT(*) FROM reactions WHERE post_id = p.id AND reaction_type = 'like') as likes,
                       (SELECT COUNT(*) FROM reactions WHERE post_id = p.id AND reaction_type = 'dislike') as dislikes
                       FROM posts p
                       JOIN users u ON p.user_id = u.id
                       WHERE p.id = ? AND p.status = 'approved'");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) {
    header('Location: index.php');
    exit;
}

// Get comments
$stmt = $conn->prepare("SELECT c.*, u.username FROM comments c
                       JOIN users u ON c.user_id = u.id
                       WHERE c.post_id = ?
                       ORDER BY c.created_at DESC");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$comments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle new comment with CSRF validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'])) {
    $comment_text = sanitize($_POST['comment_text']);
    $user_id = $_SESSION['user']['id'];
    
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        header('Location: post-detail.php?id=' . $post_id . '&error=' . urlencode('Invalid form submission'));
        exit;
    }

    if (!empty($comment_text)) {
        $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment_text) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("iis", $post_id, $user_id, $comment_text);
            $stmt->execute();
        }
        header('Location: post-detail.php?id=' . $post_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($post['title']); ?> - Ministry Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .post-detail-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }

        .post-detail {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            animation: slideIn 0.6s ease-out;
        }

        .post-detail-header {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .post-detail-header h1 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 28px;
        }

        .post-detail-meta {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-top: 15px;
        }

        .user-badge {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar-lg {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 20px;
        }

        .post-detail-image {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .post-detail-content {
            font-size: 16px;
            line-height: 1.8;
            color: #333;
            margin-bottom: 30px;
        }

        .reactions-stats {
            display: flex;
            gap: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }

        .stat-label {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
        }

        .comments-section {
            margin-top: 40px;
        }

        .comments-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 22px;
        }

        .comment-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .comment-textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
            transition: all 0.3s ease;
        }

        .comment-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .comment-submit {
            margin-top: 10px;
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .comment-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .comments-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .comment-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            animation: slideIn 0.4s ease-out;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .comment-author {
            font-weight: 600;
            color: #667eea;
        }

        .comment-time {
            font-size: 12px;
            color: #999;
        }

        .comment-text {
            color: #333;
            line-height: 1.6;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        @media (max-width: 768px) {
            .post-detail-container {
                padding: 15px;
            }

            .post-detail {
                padding: 20px;
            }

            .post-detail-header h1 {
                font-size: 22px;
            }

            .reactions-stats {
                gap: 15px;
            }
        }
    </style>
</head>
<body style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%); min-height: 100vh;">
    <!-- Navigation Header -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🙏 Ministry Hub</div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
            </ul>
            <div class="nav-right">
                <a href="profile.php" class="user-profile">👤 <?php echo e($_SESSION['user']['username']); ?></a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="post-detail-container">
        <!-- Post Detail -->
        <article class="post-detail">
            <div class="post-detail-header">
                <h1><?php echo e($post['title']); ?></h1>
                <div class="post-detail-meta">
                    <div class="user-badge">
                        <div class="user-avatar-lg"><?php echo e(strtoupper(substr($post['username'], 0, 1))); ?></div>
                        <div>
                            <strong><?php echo e($post['username']); ?></strong>
                            <div style="font-size: 12px; color: #999;">
                                <?php echo date('F j, Y \a\t g:i A', strtotime($post['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <div style="margin-left: auto;">
                        <span style="background: #667eea; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px;">
                            <?php echo ucfirst(str_replace('-', ' ', $post['ministry_section'])); ?>
                        </span>
                    </div>
                </div>
            </div>

            <?php if ($post['post_image']): ?>
                <img src="uploads/<?php echo e($post['post_image']); ?>" alt="Post image" class="post-detail-image">
            <?php endif; ?>

            <div class="post-detail-content">
                <?php echo nl2br(e($post['content'])); ?>
            </div>

            <div class="reactions-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $post['likes']; ?></div>
                    <div class="stat-label">👍 Likes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $post['dislikes']; ?></div>
                    <div class="stat-label">👎 Dislikes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($comments); ?></div>
                    <div class="stat-label">💬 Comments</div>
                </div>
            </div>

            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                <button class="comment-submit" onclick="likePost()">👍 Like</button>
                <button class="comment-submit" style="background: #ff6b6b;" onclick="dislikePost()">👎 Dislike</button>
                
                <?php if ($post['user_id'] == $_SESSION['user']['id'] && $post['status'] === 'approved'): ?>
                    <a href="stream.php?post_id=<?php echo $post_id; ?>" class="btn-go-live-post" style="display: inline-flex; align-items: center; gap: 6px;">🔴 GO LIVE</a>
                <?php endif; ?>
                
                <?php
                // Check if there's an active stream for this post
                $streamCheck = $conn->prepare("SELECT status, stream_key FROM live_streams WHERE post_id = ? ORDER BY id DESC LIMIT 1");
                $streamCheck->bind_param("i", $post_id);
                $streamCheck->execute();
                $streamInfo = $streamCheck->get_result()->fetch_assoc();
                if ($streamInfo && $streamInfo['status'] === 'active'):
                ?>
                    <a href="stream.php?post_id=<?php echo $post_id; ?>" class="btn-watch-live" style="display: inline-flex; align-items: center; gap: 6px;">🔴 Watch Live</a>
                <?php endif; ?>
            </div>
        </article>

        <!-- Comments Section -->
        <section class="comments-section">
            <h2>Comments (<?php echo count($comments); ?>)</h2>

            <!-- Comment Form -->
            <div class="comment-form">
                <form method="POST">
                    <?php echo csrfField(); ?>
                    <textarea name="comment_text" class="comment-textarea" placeholder="Share your thoughts..." required></textarea>
                    <button type="submit" class="comment-submit">Post Comment</button>
                </form>
            </div>

            <!-- Comments List -->
            <?php if (empty($comments)): ?>
                <p style="text-align: center; color: #999; padding: 40px 20px;">
                    📭 No comments yet. Be the first to comment!
                </p>
            <?php else: ?>
                <div class="comments-list">
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <span class="comment-author"><?php echo e($comment['username']); ?></span>
                                <span class="comment-time"><?php echo date('M d, Y \a\t H:i', strtotime($comment['created_at'])); ?></span>
                            </div>
                            <div class="comment-text">
                                <?php echo e($comment['comment_text']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        function likePost() {
            fetch('api/reaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    post_id: <?php echo $post_id; ?>,
                    reaction_type: 'like'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update counts without page reload
                    document.querySelectorAll('.stat-number')[0].textContent = data.likes;
                    document.querySelectorAll('.stat-number')[1].textContent = data.dislikes;
                }
            })
            .catch(err => console.error('Reaction error:', err));
        }

        function dislikePost() {
            fetch('api/reaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    post_id: <?php echo $post_id; ?>,
                    reaction_type: 'dislike'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update counts without page reload
                    document.querySelectorAll('.stat-number')[0].textContent = data.likes;
                    document.querySelectorAll('.stat-number')[1].textContent = data.dislikes;
                }
            })
            .catch(err => console.error('Reaction error:', err));
        }
    </script>
</body>
</html>