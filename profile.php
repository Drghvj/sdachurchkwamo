<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user']['id'];
$user = getUserById($user_id);
$error = '';
$success = '';

if (!$user) {
    header('Location: logout.php');
    exit;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $bio = sanitize($_POST['bio']);
        
        // Handle profile picture upload
        $profile_pic = $user['profile_pic'];
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['size'] > 0) {
            $file = $_FILES['profile_pic'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            
            if (!in_array($file['type'], $allowed_types)) {
                $error = 'Invalid image type. Allowed: JPEG, PNG, GIF, WebP';
            } elseif ($file['size'] > 2097152) { // 2MB
                $error = 'Image size must be less than 2MB';
            } else {
                // Delete old profile picture
                if ($profile_pic && file_exists(UPLOAD_DIR . $profile_pic)) {
                    unlink(UPLOAD_DIR . $profile_pic);
                }
                
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $user_id . '_' . uniqid() . '.' . $ext;
                
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
                    $profile_pic = $filename;
                } else {
                    $error = 'Failed to upload image';
                }
            }
        }
        
        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE users SET bio = ?, profile_pic = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("ssi", $bio, $profile_pic, $user_id);
                if ($stmt->execute()) {
                    $success = 'Profile updated successfully!';
                    $user = getUserById($user_id); // Refresh user data
                } else {
                    $error = 'Error updating profile.';
                }
            } else {
                $error = 'A system error occurred.';
            }
        }
    }
}

// Get user statistics using prepared statements
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM posts WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_posts = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM comments WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_comments = $stmt->get_result()->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Ministry Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }

        .profile-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            animation: slideIn 0.6s ease-out;
        }

        .profile-header {
            text-align: center;
            padding-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 30px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            margin: 0 auto 20px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            overflow: hidden;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-header h1 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .profile-email {
            color: #999;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .profile-role {
            display: inline-block;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #667eea;
        }

        .stat-box .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-box .label {
            color: #999;
            font-size: 14px;
        }

        .info-section {
            margin-bottom: 30px;
        }

        .info-section h3 {
            color: #667eea;
            margin-bottom: 15px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #333;
        }

        .info-value {
            color: #999;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #f8f8ff;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideIn 0.4s ease-out;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
            transition: all 0.3s ease;
        }

        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
        }

        .file-input-label {
            display: block;
            padding: 15px;
            background: #f8f9fa;
            border: 2px dashed #667eea;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input-label:hover {
            background: #f0f0ff;
        }

        .file-input-wrapper input[type="file"] {
            display: none;
        }

        .file-name {
            margin-top: 10px;
            color: #667eea;
            font-size: 14px;
        }

        .current-pic {
            margin: 10px 0;
        }

        .current-pic img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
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

        @media (max-width: 768px) {
            .profile-container {
                padding: 15px;
            }

            .profile-card {
                padding: 20px;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Header -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🙏 Ministry Hub</div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
            </ul>
            <div class="nav-right">
                <?php if (isAdmin()): ?>
                    <a href="admin/dashboard.php" class="btn-admin">Admin Panel</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="profile-container">
        <div class="profile-card">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if ($user['profile_pic']): ?>
                        <img src="uploads/<?php echo e($user['profile_pic']); ?>" alt="Profile picture">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <h1><?php echo e($user['username']); ?></h1>
                <div class="profile-email"><?php echo e($user['email']); ?></div>
                <span class="profile-role"><?php echo ucfirst($user['role']); ?></span>
            </div>

            <!-- Profile Stats -->
            <div class="profile-stats">
                <div class="stat-box">
                    <div class="number"><?php echo $user_posts; ?></div>
                    <div class="label">📝 Posts</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $user_comments; ?></div>
                    <div class="label">💬 Comments</div>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo e($success); ?></div>
            <?php endif; ?>

            <!-- Edit Profile Form -->
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                
                <div class="info-section">
                    <h3>✏️ Edit Profile</h3>
                    
                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="bio" placeholder="Tell us about yourself..."><?php echo e($user['bio'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Profile Picture</label>
                        <?php if ($user['profile_pic']): ?>
                            <div class="current-pic">
                                <img src="uploads/<?php echo e($user['profile_pic']); ?>" alt="Current profile picture">
                                <p style="color: #999; font-size: 12px; margin-top: 5px;">Current picture. Upload a new one to replace it.</p>
                            </div>
                        <?php endif; ?>
                        <div class="file-input-wrapper">
                            <label class="file-input-label" for="profile_pic">
                                📷 Click to select profile picture
                            </label>
                            <input type="file" id="profile_pic" name="profile_pic" accept="image/*">
                            <div class="file-name" id="file-name"></div>
                        </div>
                    </div>
                </div>

                <!-- Profile Information -->
                <div class="info-section">
                    <h3>📋 Account Information</h3>
                    <div class="info-row">
                        <span class="info-label">Username:</span>
                        <span class="info-value"><?php echo e($user['username']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo e($user['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Role:</span>
                        <span class="info-value"><?php echo ucfirst($user['role']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Account Status:</span>
                        <span class="info-value" style="color: #51cf66;">✓ Active</span>
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="submit" name="update_profile" class="btn btn-primary">💾 Save Profile</button>
                    <a href="index.php" class="btn btn-secondary">← Back to Feed</a>
                    <?php if (isAdmin()): ?>
                        <a href="create-post.php" class="btn btn-secondary">📝 Create Post</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        const fileInput = document.getElementById('profile_pic');
        const fileName = document.getElementById('file-name');

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                fileName.textContent = `Selected: ${e.target.files[0].name}`;
            }
        });
    </script>
</body>
</html>