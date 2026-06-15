<?php
include 'includes/config.php';
requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $ministry_section = trim($_POST['ministry_section']);
        
        // Check if "Go Live & Post" button was clicked
        $go_live = isset($_POST['go_live']) ? true : false;
        
        // If go_live is true, is_live_stream should also be true
        $is_live_stream = ($go_live || isset($_POST['is_live_stream'])) ? 1 : 0;
        
        // Validate ministry section server-side
        $allowed_sections = ['personal-ministries', 'amm', 'aym', 'woman-ministries'];
        
        if (empty($title) || empty($content)) {
            $error = 'Title and content are required!';
        } elseif (!in_array($ministry_section, $allowed_sections)) {
            $error = 'Invalid ministry section selected.';
        } else {
            $user_id = $_SESSION['user']['id'];
            $post_image = '';
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
                $file = $_FILES['image'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (!in_array($file['type'], $allowed_types)) {
                    $error = 'Invalid image type. Allowed: JPEG, PNG, GIF, WebP';
                } elseif ($file['size'] > 5242880) { // 5MB
                    $error = 'Image size must be less than 5MB';
                } else {
                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    
                    if (!file_exists(UPLOAD_DIR)) {
                        mkdir(UPLOAD_DIR, 0755, true);
                    }
                    
                    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
                        $post_image = $filename;
                    } else {
                        $error = 'Failed to upload image';
                        logError("Image upload failed for post by user $user_id");
                    }
                }
            }

            if (empty($error)) {
                // Posts by admin are auto-approved
                $status = 'approved';
                $approved_by = $user_id;

                $stmt = $conn->prepare("INSERT INTO posts (user_id, title, content, ministry_section, post_image, is_live_stream, status, approved_by) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("issssisi", $user_id, $title, $content, $ministry_section, $post_image, $is_live_stream, $status, $approved_by);

                    if ($stmt->execute()) {
                        $new_post_id = $stmt->insert_id;
                        
                        if ($go_live) {
                            // Create a live stream record and redirect to stream page
                            $stream_key = bin2hex(random_bytes(16));
                            $stmt2 = $conn->prepare("INSERT INTO live_streams (post_id, stream_key, status) VALUES (?, ?, 'pending')");
                            if ($stmt2) {
                                $stmt2->bind_param("is", $new_post_id, $stream_key);
                                $stmt2->execute();
                            }
                            
                            // Redirect immediately to the stream page with camera access
                            header('Location: stream.php?post_id=' . $new_post_id);
                            exit;
                        }
                        
                        $success = 'Post created successfully!';
                        $_POST = []; // Clear form
                    } else {
                        $error = 'Error creating post!';
                        logError("Post creation failed: " . $stmt->error);
                    }
                } else {
                    $error = 'A system error occurred.';
                    logError("Post insert prepare failed: " . $conn->error);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Post - Ministry Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .create-post-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }

        .create-post-form {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            animation: slideIn 0.6s ease-out;
        }

        .create-post-form h1 {
            color: #667eea;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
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

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
        }

        .file-input-label {
            display: block;
            padding: 20px;
            background: #f8f9fa;
            border: 2px dashed #667eea;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input-label:hover {
            background: #f0f0ff;
            border-color: #764ba2;
        }

        .file-input-wrapper input[type="file"] {
            display: none;
        }

        .file-name {
            margin-top: 10px;
            color: #667eea;
            font-size: 14px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            font-weight: 500;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-submit {
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-go-live {
            padding: 12px 30px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-go-live:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 107, 107, 0.3);
        }

        .btn-go-live:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .btn-cancel {
            padding: 12px 30px;
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #f8f8ff;
        }

        .go-live-hint {
            display: none;
            margin-top: 10px;
            padding: 12px 15px;
            background: rgba(255, 107, 107, 0.1);
            border: 1px solid #ff6b6b;
            border-radius: 8px;
            color: #c0392b;
            font-size: 13px;
            animation: slideIn 0.3s ease-out;
        }

        .go-live-hint.visible {
            display: block;
        }

        .button-subtitle {
            font-size: 11px;
            opacity: 0.7;
            display: block;
            font-weight: 400;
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
            .create-post-container {
                padding: 15px;
            }

            .create-post-form {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn-submit,
            .btn-go-live,
            .btn-cancel {
                width: 100%;
                justify-content: center;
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
                <li><a href="admin/dashboard.php">Admin Panel</a></li>
            </ul>
            <div class="nav-right">
                <a href="admin/dashboard.php" class="btn-admin">Admin Panel</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="create-post-container">
        <form method="POST" enctype="multipart/form-data" class="create-post-form" id="createPostForm">
            <h1>✨ Create New Post</h1>
            <?php echo csrfField(); ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo e($success); ?></div>
            <?php endif; ?>

            <div class="form-row full">
                <div class="form-group">
                    <label>Post Title *</label>
                    <input type="text" name="title" id="postTitle" required value="<?php echo isset($_POST['title']) ? e($_POST['title']) : ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Ministry Section *</label>
                    <select name="ministry_section" id="ministrySection" required>
                        <option value="">Select a section</option>
                        <option value="personal-ministries" <?php echo (isset($_POST['ministry_section']) && $_POST['ministry_section'] === 'personal-ministries') ? 'selected' : ''; ?>>Personal Ministries</option>
                        <option value="amm" <?php echo (isset($_POST['ministry_section']) && $_POST['ministry_section'] === 'amm') ? 'selected' : ''; ?>>AMM</option>
                        <option value="aym" <?php echo (isset($_POST['ministry_section']) && $_POST['ministry_section'] === 'aym') ? 'selected' : ''; ?>>AYM</option>
                        <option value="woman-ministries" <?php echo (isset($_POST['ministry_section']) && $_POST['ministry_section'] === 'woman-ministries') ? 'selected' : ''; ?>>Woman Ministries</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Live Stream</label>
                    <div class="checkbox-group">
                        <input type="checkbox" id="is_live_stream" name="is_live_stream" <?php echo (isset($_POST['is_live_stream'])) ? 'checked' : ''; ?>>
                        <label for="is_live_stream">This is a live stream post</label>
                    </div>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Post Content *</label>
                    <textarea name="content" id="postContent" required><?php echo isset($_POST['content']) ? e($_POST['content']) : ''; ?></textarea>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Upload Image</label>
                    <div class="file-input-wrapper">
                        <label class="file-input-label" for="image">
                            📷 Click to select image or drag & drop
                        </label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="file-name" id="file-name"></div>
                    </div>
                </div>
            </div>

            <!-- Go Live Hint -->
            <div class="go-live-hint" id="goLiveHint">
                🎥 <strong>Ready to stream!</strong> After clicking "Go Live & Post", your browser will ask for camera/microphone access. 
                The post will be created and you'll be taken directly to the live streaming page.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit" name="submit_post" value="1">📝 Create Post</button>
                <button type="submit" class="btn-go-live" name="go_live" value="1" id="goLiveBtn">
                    🔴 Go Live & Post
                    <small class="button-subtitle">Post + Start Streaming</small>
                </button>
                <a href="index.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        const fileInput = document.getElementById('image');
        const fileName = document.getElementById('file-name');
        const isLiveCheckbox = document.getElementById('is_live_stream');
        const goLiveBtn = document.getElementById('goLiveBtn');
        const goLiveHint = document.getElementById('goLiveHint');

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                fileName.textContent = `Selected: ${e.target.files[0].name}`;
            }
        });

        // Show hint when checkbox is checked
        isLiveCheckbox.addEventListener('change', () => {
            if (isLiveCheckbox.checked) {
                goLiveHint.classList.add('visible');
                goLiveBtn.disabled = false;
            } else {
                goLiveHint.classList.remove('visible');
                goLiveBtn.disabled = true;
            }
        });

        // Auto-check live stream when Go Live button is clicked
        goLiveBtn.addEventListener('click', (e) => {
            // Validate form first
            const title = document.getElementById('postTitle').value.trim();
            const content = document.getElementById('postContent').value.trim();
            const section = document.getElementById('ministrySection').value;
            
            if (!title || !content || !section) {
                e.preventDefault();
                alert('Please fill in the title, content, and ministry section before going live.');
                return;
            }
            
            // Auto-check the live stream checkbox (server handles go_live separately)
            isLiveCheckbox.checked = true;
        });

        // Initialize button state based on checkbox
        if (isLiveCheckbox.checked) {
            goLiveHint.classList.add('visible');
            goLiveBtn.disabled = false;
        } else {
            goLiveBtn.disabled = true;
        }

        // Drag & drop for image
        document.querySelector('.file-input-label').addEventListener('dragover', (e) => {
            e.preventDefault();
            e.target.style.background = '#f0f0ff';
        });

        document.querySelector('.file-input-label').addEventListener('dragleave', (e) => {
            e.target.style.background = '#f8f9fa';
        });

        document.querySelector('.file-input-label').addEventListener('drop', (e) => {
            e.preventDefault();
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                fileName.textContent = `Selected: ${e.dataTransfer.files[0].name}`;
            }
        });
    </script>
</body>
</html>