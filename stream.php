<?php
include 'includes/config.php';

$post_id = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
$invite_token = isset($_GET['join']) ? trim($_GET['join']) : '';

// If joining via invite token, find the active stream
if ($invite_token && !$post_id) {
    $stmt = $conn->prepare("SELECT post_id FROM live_streams WHERE stream_key = ? AND (status = 'active' OR status = 'approved') LIMIT 1");
    $stmt->bind_param("s", $invite_token);
    $stmt->execute();
    $stream = $stmt->get_result()->fetch_assoc();
    if ($stream) {
        $post_id = (int)$stream['post_id'];
    }
}

// Handle guest access: if not logged in but have invite token, create guest session
if (!isLoggedIn() && !isGuest() && $invite_token) {
    createGuestSession();
}

// Now require login (guest sessions pass this check)
requireLogin();

// No valid post found from either method
if (!$post_id) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Invalid Stream - Ministry Hub</title>
        <link rel="stylesheet" href="css/style.css">
        <style>
            .error-page { text-align: center; padding: 100px 20px; }
            .error-page .icon { font-size: 64px; display: block; margin-bottom: 20px; }
            .error-page h2 { color: #333; margin-bottom: 15px; }
            .error-page p { color: #999; margin-bottom: 25px; }
        </style>
    </head>
    <body>
        <nav class="navbar">
            <div class="nav-container">
                <div class="logo">🙏 Ministry Hub</div>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                </ul>
            </div>
        </nav>
        <div class="error-page">
            <span class="icon">📺</span>
            <h2>Stream Not Found</h2>
            <p>The stream you're looking for doesn't exist or has ended.</p>
            <a href="index.php" class="btn-primary" style="text-decoration: none;">← Back to Home</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Get post details
$stmt = $conn->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) {
    header('Location: index.php');
    exit;
}

// Check user role
$is_broadcaster = isLoggedIn() && $post['user_id'] == $_SESSION['user']['id'];
$is_admin = isAdmin();
$is_guest = isGuest();
$current_user_id = getCurrentUserId();
$current_username = getCurrentUsername();

// Get stream status
$stmt = $conn->prepare("SELECT * FROM live_streams WHERE post_id = ? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$stream = $stmt->get_result()->fetch_assoc();
$stream_active = $stream && $stream['status'] === 'active';
$invite_link = $stream ? BASE_URL . 'stream.php?join=' . $stream['stream_key'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_broadcaster ? 'Go Live' : 'Join Stream'; ?> - <?php echo e($post['title']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* ============ Glass Morphism / Transparent Conference UI ============ */
        * {
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
        }

        .stream-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 10px;
            height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
        }

        .stream-main {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 10px;
            min-height: 0;
        }

        .video-section {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .video-grid {
            flex: 1;
            display: grid;
            gap: 8px;
            background: rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 16px;
            padding: 12px;
            min-height: 400px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .video-grid.grid-1 { grid-template-columns: 1fr; grid-template-rows: 1fr; }
        .video-grid.grid-2 { grid-template-columns: 1fr 1fr; grid-template-rows: 1fr; }
        .video-grid.grid-4 { grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; }
        .video-grid.grid-6 { grid-template-columns: 1fr 1fr 1fr; grid-template-rows: 1fr 1fr; }
        .video-grid.grid-many { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); grid-template-rows: repeat(auto-fit, minmax(150px, 1fr)); }

        .video-tile {
            background: rgba(255, 255, 255, 0.07);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
            transition: all 0.3s ease;
        }
        .video-tile:hover { border-color: rgba(255, 255, 255, 0.25); box-shadow: 0 4px 20px rgba(102, 126, 234, 0.15); }
        .tile-video { width: 100%; height: 100%; object-fit: cover; }
        .tile-label {
            position: absolute; bottom: 8px; left: 8px; display: flex; align-items: center; gap: 6px;
            background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px); padding: 4px 12px; border-radius: 20px;
            color: white; font-size: 12px; border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .tile-name { font-weight: 500; }
        .tile-mic-icon { font-size: 12px; }

        .video-placeholder {
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: rgba(255, 255, 255, 0.5); background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(4px); border-radius: 14px; z-index: 5;
        }
        .video-placeholder .icon { font-size: 64px; margin-bottom: 15px; opacity: 0.7; }

        .permission-overlay {
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.6); backdrop-filter: blur(8px);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: white; z-index: 10; border-radius: 14px;
        }
        .permission-overlay .icon { font-size: 48px; margin-bottom: 15px; opacity: 0.8; }
        .permission-overlay p { opacity: 0.8; font-size: 15px; }
        .permission-overlay button {
            padding: 12px 32px; background: linear-gradient(135deg, #667eea, #764ba2); color: white;
            border: none; border-radius: 10px; font-weight: 600; cursor: pointer; margin-top: 12px;
            font-size: 15px; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .permission-overlay button:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4); }

        .controls-bar { display: flex; gap: 10px; padding: 12px 0; justify-content: center; flex-wrap: wrap; align-items: center; }

        .control-btn {
            padding: 10px 22px; border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 25px;
            font-weight: 600; cursor: pointer; transition: all 0.3s ease; font-size: 14px;
            display: flex; align-items: center; gap: 6px; backdrop-filter: blur(10px);
        }
        .control-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3); }
        .btn-start-stream { background: linear-gradient(135deg, rgba(255, 107, 107, 0.85), rgba(238, 90, 36, 0.85)); color: white; }
        .btn-stop-stream { background: rgba(220, 53, 69, 0.8); color: white; }
        .btn-primary { background: linear-gradient(135deg, rgba(102, 126, 234, 0.85), rgba(118, 75, 162, 0.85)); color: white; }
        .btn-danger { background: rgba(220, 53, 69, 0.8); color: white; }
        .btn-secondary { background: rgba(108, 117, 125, 0.6); color: white; border-color: rgba(255, 255, 255, 0.1); }
        .control-btn.active { background: rgba(255, 193, 7, 0.8); color: #333; border-color: rgba(255, 193, 7, 0.3); }
        .control-btn:disabled { opacity: 0.4; cursor: not-allowed; transform: none !important; }

        .participant-sidebar {
            background: rgba(255, 255, 255, 0.06); backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.10); border-radius: 16px; padding: 16px;
            display: flex; flex-direction: column; max-height: 100%; overflow: hidden;
        }
        .sidebar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid rgba(255, 255, 255, 0.10); }
        .sidebar-header h3 { margin: 0; color: rgba(255, 255, 255, 0.9); font-size: 16px; }
        .sidebar-header .count { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 2px 10px; border-radius: 20px; font-size: 12px; }
        .participant-list { flex: 1; overflow-y: auto; margin-bottom: 10px; }
        .participant-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.06); border-radius: 10px; margin-bottom: 6px; transition: all 0.2s; }
        .participant-item:hover { background: rgba(255, 255, 255, 0.10); }
        .participant-avatar { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 14px; flex-shrink: 0; }
        .participant-info { flex: 1; min-width: 0; }
        .participant-name { font-weight: 600; font-size: 13px; color: rgba(255, 255, 255, 0.9); }
        .participant-status { font-size: 11px; color: rgba(255, 255, 255, 0.5); margin-top: 2px; }
        .participant-actions { display: flex; gap: 4px; flex-shrink: 0; }
        .admin-ctrl-btn {
            width: 28px; height: 28px; border-radius: 50%; border: 1px solid rgba(255, 255, 255, 0.15);
            background: rgba(255, 255, 255, 0.08); color: rgba(255, 255, 255, 0.7); cursor: pointer;
            font-size: 12px; display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
        }
        .admin-ctrl-btn:hover { background: rgba(255, 255, 255, 0.2); transform: scale(1.1); }
        .admin-ctrl-btn.mute:hover { background: rgba(255, 107, 107, 0.3); border-color: #ff6b6b; }
        .admin-ctrl-btn.cam:hover { background: rgba(102, 126, 234, 0.3); border-color: #667eea; }

        .invite-section { padding: 12px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 10px; margin-top: auto; }
        .invite-section label { font-size: 12px; font-weight: 600; color: rgba(255, 255, 255, 0.6); display: block; margin-bottom: 6px; }
        .invite-input-group { display: flex; gap: 6px; }
        .invite-input-group input { flex: 1; padding: 8px 12px; border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 8px; font-size: 12px; background: rgba(255, 255, 255, 0.06); color: rgba(255, 255, 255, 0.8); }
        .invite-input-group input:focus { outline: none; border-color: #667eea; }
        .invite-input-group button { padding: 8px 14px; background: linear-gradient(135deg, rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8)); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; white-space: nowrap; transition: all 0.3s ease; }
        .invite-input-group button:hover { background: linear-gradient(135deg, #667eea, #764ba2); }

        .stream-header-bar { display: flex; justify-content: space-between; align-items: center; padding: 8px 4px; margin-bottom: 8px; }
        .stream-header-bar .stream-title { font-size: 16px; font-weight: 600; color: rgba(255, 255, 255, 0.9); }
        .stream-header-bar .stream-meta { display: flex; align-items: center; gap: 15px; font-size: 13px; color: rgba(255, 255, 255, 0.6); }
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 4px; }
        .status-dot.live { background: #ff6b6b; animation: pulse 1.5s infinite; }
        .status-dot.offline { background: rgba(255, 255, 255, 0.3); }

        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }

        .chat-section { background: rgba(255, 255, 255, 0.06); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 12px; padding: 12px; display: flex; flex-direction: column; margin-top: 8px; flex-shrink: 0; }
        .chat-section h4 { margin: 0 0 8px; color: rgba(255, 255, 255, 0.7); font-size: 14px; }
        .chat-messages { flex: 1; overflow-y: auto; margin-bottom: 8px; max-height: 120px; }
        .chat-message { padding: 6px 10px; margin-bottom: 4px; background: rgba(255, 255, 255, 0.06); border-radius: 8px; border-left: 3px solid rgba(102, 126, 234, 0.6); }
        .chat-message .chat-user { font-weight: 600; font-size: 11px; color: rgba(102, 126, 234, 0.8); }
        .chat-message .chat-text { font-size: 12px; margin-top: 2px; color: rgba(255, 255, 255, 0.8); }
        .chat-input-group { display: flex; gap: 6px; }
        .chat-input-group input { flex: 1; padding: 8px 12px; border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 8px; font-size: 12px; background: rgba(255, 255, 255, 0.06); color: rgba(255, 255, 255, 0.8); }
        .chat-input-group input:focus { outline: none; border-color: rgba(102, 126, 234, 0.6); }
        .chat-input-group input::placeholder { color: rgba(255, 255, 255, 0.3); }
        .chat-input-group button { padding: 8px 14px; background: linear-gradient(135deg, rgba(102, 126, 234, 0.8), rgba(118, 75, 162, 0.8)); color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; transition: all 0.3s ease; }
        .chat-input-group button:hover { background: linear-gradient(135deg, #667eea, #764ba2); }

        /* GO LIVE Section */
        .approval-section {
            text-align: center; padding: 60px 40px;
            background: rgba(255, 255, 255, 0.06); backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.10); border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3); max-width: 600px; margin: 60px auto;
        }
        .approval-section h2 { color: rgba(255, 255, 255, 0.9); font-size: 28px; }
        .approval-section .icon { font-size: 64px; display: block; margin-bottom: 15px; opacity: 0.9; }
        .approval-message { padding: 12px 18px; border-radius: 10px; margin: 10px 0; font-size: 14px; backdrop-filter: blur(4px); }
        .approval-message.info { background: rgba(232, 244, 253, 0.2); color: #bee5eb; border: 1px solid rgba(190, 229, 235, 0.2); }
        .approval-message.success { background: rgba(212, 237, 218, 0.15); color: #8fdfa8; border: 1px solid rgba(195, 230, 203, 0.15); }
        .approval-message.error { background: rgba(248, 215, 218, 0.15); color: #f5b7b7; border: 1px solid rgba(245, 198, 203, 0.15); }
        .approval-message.warning { background: rgba(255, 243, 205, 0.15); color: #ffd966; border: 1px solid rgba(255, 238, 186, 0.15); }

        /* BIG GO LIVE BUTTON */
        .btn-go-live-big {
            padding: 22px 60px; background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white; border: none; border-radius: 50px; font-weight: 800; font-size: 26px;
            cursor: pointer; transition: all 0.3s ease; margin: 25px 0; letter-spacing: 2px;
            box-shadow: 0 0 30px rgba(255, 107, 107, 0.4); position: relative;
            animation: goLivePulse 2s infinite;
        }
        .btn-go-live-big:hover {
            transform: scale(1.08); box-shadow: 0 0 50px rgba(255, 107, 107, 0.6);
        }
        .btn-go-live-big:disabled { opacity: 0.5; cursor: not-allowed; transform: none !important; animation: none !important; }
        @keyframes goLivePulse {
            0%, 100% { box-shadow: 0 0 20px rgba(255, 107, 107, 0.3); }
            50% { box-shadow: 0 0 40px rgba(255, 107, 107, 0.6); }
        }

        .stream-toast {
            position: fixed; bottom: 80px; left: 50%; transform: translateX(-50%);
            padding: 12px 24px; border-radius: 12px; font-weight: 600; font-size: 14px;
            z-index: 1000; backdrop-filter: blur(12px); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            transition: opacity 0.5s; border: 1px solid rgba(255, 255, 255, 0.10);
        }
        .stream-toast-error { background: rgba(220, 53, 69, 0.8); color: white; }
        .stream-toast-success { background: rgba(40, 167, 69, 0.8); color: white; }
        .stream-toast.fade-out { opacity: 0; }

        .stream-ended { text-align: center; padding: 60px; color: rgba(255, 255, 255, 0.6); }
        .stream-ended .icon { font-size: 64px; display: block; margin-bottom: 15px; opacity: 0.7; }
        .stream-ended h2 { color: rgba(255, 255, 255, 0.8); }

        /* Guest badge */
        .guest-badge {
            background: rgba(255, 193, 7, 0.2); color: #ffd43b; padding: 2px 10px;
            border-radius: 20px; font-size: 11px; border: 1px solid rgba(255, 193, 7, 0.3);
            margin-left: 8px;
        }

        /* Join options buttons */
        .join-options { display: flex; gap: 8px; }
        .join-option-btn {
            padding: 14px 20px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.12);
            background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.8); cursor: pointer;
            font-size: 13px; transition: all 0.3s; text-align: center; flex: 1;
        }
        .join-option-btn:hover { background: rgba(255,255,255,0.12); transform: translateY(-2px); }
        .join-option-btn .opt-icon { font-size: 28px; display: block; margin-bottom: 6px; }
        .join-option-btn .opt-label { font-weight: 600; font-size: 14px; }
        .join-option-btn .opt-desc { font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 4px; }

        @media (max-width: 768px) {
            .stream-main { grid-template-columns: 1fr; }
            .participant-sidebar { max-height: 200px; }
            .video-grid { min-height: 250px; }
            .video-tile { min-height: 120px; }
            .controls-bar { gap: 6px; }
            .control-btn { padding: 8px 14px; font-size: 12px; }
            .btn-go-live-big { padding: 18px 40px; font-size: 20px; }
            .approval-section { margin: 30px 15px; padding: 40px 20px; }
            .join-options { flex-direction: column; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🙏 Ministry Hub</div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
                <li><a href="post-detail.php?id=<?php echo $post_id; ?>">Post</a></li>
            </ul>
            <div class="nav-right">
                <?php if ($is_guest): ?>
                    <span class="guest-badge">👤 Guest</span>
                    <a href="login.php" class="btn-logout">Login</a>
                <?php else: ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="btn-admin">Admin Panel</a>
                    <?php endif; ?>
                    <a href="profile.php" class="user-profile">👤 <?php echo e($current_username); ?></a>
                    <a href="logout.php" class="btn-logout">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="stream-container">
        <?php if ($stream && $stream['status'] === 'completed'): ?>
            <!-- Stream Ended View -->
            <div class="stream-ended">
                <span class="icon">📺</span>
                <h2>Stream Ended</h2>
                <p>This live stream has ended. Thank you for watching!</p>
                <a href="post-detail.php?id=<?php echo $post_id; ?>" class="control-btn btn-primary" style="display: inline-flex; margin-top: 20px; text-decoration: none;">← Back to Post</a>
            </div>
        <?php elseif ($is_broadcaster && !$stream_active): ?>
            <!-- GO LIVE Button - No admin approval needed -->
            <div class="approval-section">
                <span class="icon">🎥</span>
                <h2>Ready to Go Live?</h2>
                <p style="color: #ddd; margin: 15px 0;">Click the button below to start streaming directly. No approval needed!</p>
                <button class="btn-go-live-big" id="goLiveBtn" onclick="handleGoLive()">🔴 GO LIVE</button>
                <div id="approvalMessage" class="approval-message" style="display: none;"></div>
            </div>
        <?php else: ?>
            <!-- Live Stream Conference UI -->
            <div class="stream-header-bar">
                <div>
                    <span class="stream-title"><?php echo e($post['title']); ?></span>
                    <span style="font-size: 12px; color: #999; margin-left: 10px;"><?php echo ucfirst(str_replace('-', ' ', $post['ministry_section'])); ?> • by <?php echo e($post['username']); ?></span>
                </div>
                <div class="stream-meta">
                    <span id="viewerCount">👥 <span id="viewerNum">0</span> watching</span>
                    <span id="statusBadge">
                        <span class="status-dot <?php echo $stream_active ? 'live' : 'offline'; ?>" id="statusDot"></span>
                        <span id="statusText"><?php echo $stream_active ? '🔴 LIVE' : 'Offline'; ?></span>
                    </span>
                </div>
            </div>

            <div class="stream-main">
                <div class="video-section">
                    <div class="video-grid" id="videoGrid">
                        <div class="video-placeholder" id="videoPlaceholder">
                            <span class="icon">📺</span>
                            <p id="waitingMsg"><?php echo $is_broadcaster ? 'Enable camera to start streaming' : ($is_guest ? 'Join as viewer to watch the stream' : 'Waiting for stream to start...'); ?></p>
                        </div>
                        <div class="permission-overlay" id="permissionOverlay" style="display: none;">
                            <span class="icon">🎥</span>
                            <p>Enable camera to join the conference</p>
                            <button id="requestCamBtn">Enable Camera</button>
                        </div>
                        <video id="localVideo" autoplay muted playsinline style="display: none; width: 1px; height: 1px; position: absolute;"></video>
                    </div>

                    <div class="controls-bar">
                        <div id="streamControls" style="display: <?php echo $is_broadcaster && $stream_active ? 'flex' : 'none'; ?>; gap: 10px;">
                            <button class="control-btn btn-stop-stream" id="stopStreamBtn" onclick="handleStopStream()">⏹ End Stream</button>
                        </div>
                        <div id="conferenceControls" style="display: none; gap: 10px;">
                            <button class="control-btn btn-secondary" id="micBtn" onclick="handleToggleMic()">🎤 Mic: ON</button>
                            <button class="control-btn btn-secondary" id="camBtn" onclick="handleToggleCam()">📷 Cam: ON</button>
                            <button class="control-btn btn-secondary" id="screenBtn" onclick="handleToggleScreen()">🖥️ Share Screen</button>
                        </div>
                        <div id="hostControls" style="display: <?php echo ($is_admin || $is_broadcaster) && $stream_active ? 'flex' : 'none'; ?>; gap: 10px;"></div>
                        <div id="joinControls" style="display: <?php echo !$is_broadcaster && $stream_active ? 'flex' : 'none'; ?>; gap: 10px;">
                            <div class="join-options" id="joinOptions">
                                <button class="join-option-btn" onclick="handleJoinStream(true, true)">
                                    <span class="opt-icon">📹</span>
                                    <span class="opt-label">Join with Video & Mic</span>
                                    <span class="opt-desc">Share your camera and microphone</span>
                                </button>
                                <button class="join-option-btn" onclick="handleJoinStream(false, true)">
                                    <span class="opt-icon">🎧</span>
                                    <span class="opt-label">Join Audio Only</span>
                                    <span class="opt-desc">Listen and speak without camera</span>
                                </button>
                                <button class="join-option-btn" onclick="handleJoinStream(false, false)">
                                    <span class="opt-icon">👁️</span>
                                    <span class="opt-label">Watch Only</span>
                                    <span class="opt-desc">Just watch, no audio/video sent</span>
                                </button>
                            </div>
                            <button class="control-btn btn-danger" id="leaveBtn" style="display: none;" onclick="handleLeaveStream()">🚪 Leave Stream</button>
                            <button class="control-btn btn-primary" id="rejoinBtn" style="display: none;" onclick="handleRejoinStream()">🔄 Rejoin</button>
                        </div>
                    </div>

                    <div class="chat-section">
                        <h4>💬 Live Chat</h4>
                        <div class="chat-messages" id="chatMessages">
                            <div class="chat-message"><div class="chat-user">System</div><div class="chat-text">Welcome to the stream!</div></div>
                        </div>
                        <div class="chat-input-group">
                            <input type="text" id="chatInput" placeholder="Type a message..." onkeypress="if(event.key==='Enter') sendChat()">
                            <button onclick="sendChat()">Send</button>
                        </div>
                    </div>
                </div>

                <div class="participant-sidebar">
                    <div class="sidebar-header">
                        <h3>👥 Participants</h3>
                        <span class="count" id="participantCount">0</span>
                    </div>
                    <div class="participant-list" id="participantList">
                        <div style="color: #999; font-size: 13px; text-align: center; padding: 20px;">No participants yet</div>
                    </div>
                    <div class="invite-section">
                        <label>📋 Invite Link (share for guest access)</label>
                        <div class="invite-input-group">
                            <input type="text" id="inviteLinkInput" readonly value="<?php echo e($invite_link); ?>">
                            <button id="copyInviteBtn">📋 Copy</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="js/stream-conference.js"></script>
    <script src="js/stream-ui.js"></script>
    <script>
        // ============ Configuration ============
        const postId = <?php echo $post_id; ?>;
        const isBroadcaster = <?php echo $is_broadcaster ? 'true' : 'false'; ?>;
        const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
        const isGuest = <?php echo $is_guest ? 'true' : 'false'; ?>;
        const userId = <?php echo $current_user_id; ?>;
        const username = '<?php echo e($current_username); ?>';
        let streamActive = <?php echo $stream_active ? 'true' : 'false'; ?>;
        let streamId = <?php echo $stream && $stream_active ? $stream['id'] : 'null'; ?>;
        let inviteToken = '<?php echo $stream ? e($stream['stream_key']) : ''; ?>';
        let isJoined = false;
        let chatPollInterval = null;
        let lastMessageId = 0;
        let statusPollInterval = null;
        let adminControlPollInterval = null;

        /**
         * GO LIVE - Directly starts the stream (no admin approval needed)
         */
        async function handleGoLive() {
            const btn = document.getElementById('goLiveBtn');
            if (btn) {
                btn.disabled = true;
                btn.textContent = '⏳ Going Live...';
            }
            try {
                const response = await fetch('api/stream.php?action=go_live', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ post_id: postId })
                });
                const data = await response.json();
                if (data.success) {
                    streamId = data.stream_id;
                    inviteToken = data.invite_token;
                    streamActive = true;
                    showApprovalStatus('✅ You are now LIVE!', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    if (btn) { btn.disabled = false; btn.textContent = '🔴 GO LIVE'; }
                    showApprovalStatus('⚠️ ' + data.error, 'error');
                }
            } catch (err) {
                if (btn) { btn.disabled = false; btn.textContent = '🔴 GO LIVE'; }
                showApprovalStatus('⚠️ Failed to go live', 'error');
            }
        }

        /**
         * Stop the live stream
         */
        async function handleStopStream() {
            if (!confirm('Are you sure you want to end this live stream?')) return;
            try {
                await fetch('api/stream.php?action=stop_stream', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ post_id: postId })
                });
                if (window.ConferenceEngine && ConferenceEngine.isJoined) {
                    await ConferenceEngine.leaveStream();
                }
                StreamUI.cleanup();
                showToast('Stream ended successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } catch (err) {
                showToast('Failed to end stream', 'error');
            }
        }

        /**
         * Join with flexible options
         * @param {boolean} withVideo - enable camera
         * @param {boolean} withAudio - enable microphone
         */
        async function handleJoinStream(withVideo, withAudio) {
            const joinOptions = document.getElementById('joinOptions');
            const leaveBtn = document.getElementById('leaveBtn');
            const rejoinBtn = document.getElementById('rejoinBtn');
            
            if (joinOptions) joinOptions.style.display = 'none';
            
            // For watch-only mode (no audio/video), just join signaling without media
            if (!withVideo && !withAudio) {
                showToast('Joining as viewer...', 'success');
                const joined = await ConferenceEngine.joinStream();
                if (joined) {
                    isJoined = true;
                    if (leaveBtn) leaveBtn.style.display = 'inline-flex';
                    showToast('Joined as viewer', 'success');
                } else {
                    showToast('Failed to join', 'error');
                    if (joinOptions) joinOptions.style.display = 'flex';
                }
                return;
            }
            
            // For audio-only or video+audio, request media
            const stream = await ConferenceEngine.requestMedia(withVideo, withAudio);
            if (!stream && (withVideo || withAudio)) {
                showToast('Could not access media devices. Joining without audio/video.', 'error');
                // Try joining without media as fallback
                const joined = await ConferenceEngine.joinStream();
                if (joined) {
                    isJoined = true;
                    if (leaveBtn) leaveBtn.style.display = 'inline-flex';
                    showToast('Joined without media', 'success');
                }
                return;
            }
            
            if (stream) {
                StreamUI.showLocalVideo(stream, username);
            }
            
            const joined = await ConferenceEngine.joinStream();
            if (!joined) {
                showToast('Failed to join conference', 'error');
                if (joinOptions) joinOptions.style.display = 'flex';
                return;
            }
            
            isJoined = true;
            if (leaveBtn) leaveBtn.style.display = 'inline-flex';
            document.getElementById('conferenceControls').style.display = 'flex';
            document.getElementById('permissionOverlay').style.display = 'none';
            document.getElementById('videoPlaceholder').style.display = 'none';
            
            // If audio-only, mute video track
            if (!withVideo && stream) {
                ConferenceEngine.isCamEnabled = false;
                stream.getVideoTracks().forEach(t => t.enabled = false);
                document.getElementById('camBtn').textContent = '🚫 Cam: OFF';
                document.getElementById('camBtn').classList.add('active');
            }
            
            showToast('Joined the conference!', 'success');
        }

        async function handleLeaveStream() {
            await ConferenceEngine.leaveStream();
            isJoined = false;
            document.getElementById('joinOptions').style.display = 'flex';
            document.getElementById('joinOptions').style.flexDirection = 'row';
            document.getElementById('leaveBtn').style.display = 'none';
            document.getElementById('rejoinBtn').style.display = 'none';
            document.getElementById('conferenceControls').style.display = 'none';
            StreamUI.cleanup();
            StreamUI.showWaitingMessage('You left the conference');
            showToast('Left the conference', 'success');
        }

        async function handleRejoinStream() {
            document.getElementById('rejoinBtn').style.display = 'none';
            await handleJoinStream(true, true);
        }

        function handleToggleMic() {
            const enabled = ConferenceEngine.toggleMic();
            const btn = document.getElementById('micBtn');
            btn.textContent = enabled ? '🎤 Mic: ON' : '🔇 Mic: OFF';
            btn.classList.toggle('active', !enabled);
        }

        function handleToggleCam() {
            const enabled = ConferenceEngine.toggleCam();
            const btn = document.getElementById('camBtn');
            btn.textContent = enabled ? '📷 Cam: ON' : '🚫 Cam: OFF';
            btn.classList.toggle('active', !enabled);
        }

        async function handleToggleScreen() {
            const enabled = await ConferenceEngine.toggleScreenShare();
            const btn = document.getElementById('screenBtn');
            btn.textContent = enabled ? '🖥️ Stop Share' : '🖥️ Share Screen';
            btn.classList.toggle('active', enabled);
            if (enabled) { showToast('Screen sharing started', 'success'); }
            else { showToast('Screen sharing stopped', 'success'); }
        }

        function sendChat() {
            const input = document.getElementById('chatInput');
            const msg = input.value.trim();
            if (!msg) return;
            fetch('api/stream_chat.php?action=send', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_id: postId, message: msg })
            })
            .then(res => res.json())
            .then(data => { if (data.success) input.value = ''; })
            .catch(err => console.error('Chat send error:', err));
        }

        function pollMessages() {
            fetch(`api/stream_chat.php?action=get_messages&post_id=${postId}&last_id=${lastMessageId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.messages.length > 0) {
                        const chatMessages = document.getElementById('chatMessages');
                        data.messages.forEach(msg => {
                            if (msg.id > lastMessageId) {
                                lastMessageId = msg.id;
                                const msgDiv = document.createElement('div');
                                msgDiv.className = 'chat-message';
                                msgDiv.innerHTML = `<div class="chat-user">👤 ${msg.username}</div><div class="chat-text">${msg.message}</div>`;
                                chatMessages.appendChild(msgDiv);
                                chatMessages.scrollTop = chatMessages.scrollHeight;
                            }
                        });
                    }
                })
                .catch(err => console.error('Chat poll error:', err));
        }

        function startChatPolling() { chatPollInterval = setInterval(pollMessages, 2000); pollMessages(); }

        function startStatusPolling() {
            statusPollInterval = setInterval(() => {
                fetch(`api/stream.php?action=get_status&post_id=${postId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.stream) {
                            const s = data.stream;
                            const active = s.status === 'active';
                            StreamUI.updateStatus(active, s.viewers_count);
                            if (!active && streamActive) {
                                streamActive = false;
                                showToast('Stream has ended', 'success');
                                if (isJoined) { ConferenceEngine.leaveStream(); isJoined = false; }
                                setTimeout(() => location.reload(), 2000);
                            }
                        }
                    })
                    .catch(() => {});
            }, 5000);
        }

        /**
         * Poll for admin control commands (mic mute/unmute, camera disable/enable)
         */
        function startAdminControlPolling() {
            if (isGuest || !streamId) return;
            adminControlPollInterval = setInterval(async () => {
                try {
                    const res = await fetch(`api/stream_signal.php?action=get_admin_controls&stream_id=${streamId}`);
                    const data = await res.json();
                    if (data.success && data.commands && data.commands.length > 0) {
                        for (const cmd of data.commands) {
                            handleAdminCommand(cmd.command_type);
                        }
                    }
                } catch (e) {
                    // Silently fail
                }
            }, 2000);
        }

        /**
         * Handle an admin control command
         */
        function handleAdminCommand(commandType) {
            switch (commandType) {
                case 'mute_mic':
                    if (ConferenceEngine.localStream) {
                        ConferenceEngine.isMicEnabled = false;
                        ConferenceEngine.localStream.getAudioTracks().forEach(t => t.enabled = false);
                        const btn = document.getElementById('micBtn');
                        if (btn) { btn.textContent = '🔇 Mic: OFF'; btn.classList.add('active'); }
                        showToast('🔇 Admin muted your microphone', 'success');
                    }
                    break;
                case 'unmute_mic':
                    if (ConferenceEngine.localStream) {
                        ConferenceEngine.isMicEnabled = true;
                        ConferenceEngine.localStream.getAudioTracks().forEach(t => t.enabled = true);
                        const btn = document.getElementById('micBtn');
                        if (btn) { btn.textContent = '🎤 Mic: ON'; btn.classList.remove('active'); }
                        showToast('🎤 Admin unmuted your microphone', 'success');
                    }
                    break;
                case 'disable_cam':
                    if (ConferenceEngine.localStream) {
                        ConferenceEngine.isCamEnabled = false;
                        ConferenceEngine.localStream.getVideoTracks().forEach(t => t.enabled = false);
                        const btn = document.getElementById('camBtn');
                        if (btn) { btn.textContent = '🚫 Cam: OFF'; btn.classList.add('active'); }
                        showToast('📷 Admin disabled your camera', 'success');
                    }
                    break;
                case 'enable_cam':
                    if (ConferenceEngine.localStream) {
                        ConferenceEngine.isCamEnabled = true;
                        ConferenceEngine.localStream.getVideoTracks().forEach(t => t.enabled = true);
                        const btn = document.getElementById('camBtn');
                        if (btn) { btn.textContent = '📷 Cam: ON'; btn.classList.remove('active'); }
                        showToast('📷 Admin enabled your camera', 'success');
                    }
                    break;
            }
        }

        /**
         * Admin: Send a control command to a participant
         */
        async function adminSendControl(targetUserId, command) {
            try {
                const res = await fetch('api/stream_signal.php?action=admin_control', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        stream_id: streamId,
                        target_user_id: targetUserId,
                        command: command
                    })
                });
                const data = await res.json();
                if (data.success) {
                    showToast('Command sent', 'success');
                } else {
                    showToast(data.error || 'Failed to send command', 'error');
                }
            } catch (err) {
                showToast('Failed to send admin command', 'error');
            }
        }

        function showApprovalStatus(message, type) {
            const el = document.getElementById('approvalMessage');
            if (!el) return;
            el.textContent = message;
            el.className = `approval-message ${type}`;
            el.style.display = 'block';
        }

        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = 'stream-toast stream-toast-' + type;
            toast.textContent = (type === 'error' ? '⚠️ ' : '✅ ') + message;
            document.body.appendChild(toast);
            setTimeout(() => { toast.classList.add('fade-out'); setTimeout(() => toast.remove(), 500); }, 3000);
        }

        document.addEventListener('DOMContentLoaded', () => {
            startChatPolling();
            StreamUI.onRequestCamera = async () => {
                const stream = await ConferenceEngine.requestMedia(true, true);
                if (stream) {
                    StreamUI.showLocalVideo(stream, username);
                    if (!ConferenceEngine.isJoined) {
                        await ConferenceEngine.joinStream();
                        isJoined = true;
                        document.getElementById('conferenceControls').style.display = 'flex';
                        document.getElementById('permissionOverlay').style.display = 'none';
                        document.getElementById('videoPlaceholder').style.display = 'none';
                        document.getElementById('joinOptions').style.display = 'none';
                        document.getElementById('leaveBtn').style.display = 'inline-flex';
                    }
                }
            };

            if (streamActive) {
                ConferenceEngine.initialize({
                    streamId: streamId, postId: postId, userId: userId, username: username, isBroadcaster: isBroadcaster,
                    onRemoteStreamAdded: (userId, stream, username) => { StreamUI.addVideoTile(userId, stream, username); },
                    onRemoteStreamRemoved: (userId) => { StreamUI.removeVideoTile(userId); },
                    onParticipantListChange: (participants) => { 
                        StreamUI.updateParticipantList(participants, isAdmin || isBroadcaster, adminSendControl); 
                    },
                    onParticipantJoined: (userId, username) => { console.log(`Participant joined: ${username} (${userId})`); },
                    onStreamError: (error) => { showToast(error, 'error'); },
                    onCameraRequestNeeded: () => { const overlay = document.getElementById('permissionOverlay'); if (overlay) overlay.style.display = 'flex'; }
                });
                StreamUI.initialize({ inviteLink: inviteToken ? `${window.location.origin}${window.location.pathname.replace(/stream\.php.*$/, '')}stream.php?join=${inviteToken}` : '' });
                const inviteInput = document.getElementById('inviteLinkInput');
                if (inviteInput && inviteToken) { inviteInput.value = `${window.location.origin}${window.location.pathname.replace(/stream\.php.*$/, '')}stream.php?join=${inviteToken}`; }
                startStatusPolling();
                startAdminControlPolling();
                if (isBroadcaster) {
                    setTimeout(async () => {
                        // Broadcaster auto-joins with media
                        const stream = await ConferenceEngine.requestMedia(true, true);
                        if (stream) {
                            StreamUI.showLocalVideo(stream, username);
                            await ConferenceEngine.joinStream();
                            isJoined = true;
                            document.getElementById('conferenceControls').style.display = 'flex';
                            document.getElementById('videoPlaceholder').style.display = 'none';
                            document.getElementById('joinOptions').style.display = 'none';
                            document.getElementById('leaveBtn').style.display = 'inline-flex';
                        }
                        document.getElementById('streamControls').style.display = 'flex';
                    }, 500);
                    fetch(`api/stream.php?action=increment_viewer&post_id=${postId}`).catch(() => {});
                } else {
                    StreamUI.updateStatus(true, 0);
                }
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'm' && !e.ctrlKey) handleToggleMic();
                if (e.key === 'v' && !e.ctrlKey) handleToggleCam();
            });
        });

        window.addEventListener('beforeunload', () => {
            if (isJoined && ConferenceEngine) ConferenceEngine.leaveStream();
            if (chatPollInterval) clearInterval(chatPollInterval);
            if (statusPollInterval) clearInterval(statusPollInterval);
            if (adminControlPollInterval) clearInterval(adminControlPollInterval);
        });
    </script>
</body>
</html>