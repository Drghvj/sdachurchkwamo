<?php
include 'includes/config.php';
requireAdmin();

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get post details - admins can edit ANY post
$stmt = $conn->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if (!$post) {
    header('Location: index.php');
    exit;
}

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
        
        $allowed_sections = ['personal-ministries', 'amm', 'aym', 'woman-ministries'];
        
        if (empty($title) || empty($content)) {
            $error = 'Title and content are required!';
        } elseif (!in_array($ministry_section, $allowed_sections)) {
            $error = 'Invalid ministry section selected.';
        } else {
            $post_image = $post['post_image'];
            
            // Handle image upload if new image is provided
            if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
                $file = $_FILES['image'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (!in_array($file['type'], $allowed_types)) {
                    $error = 'Invalid image type. Allowed: JPEG, PNG, GIF, WebP';
                } elseif ($file['size'] > 5242880) { // 5MB
                    $error = 'Image size must be less than 5MB';
                } else {
                    // Delete old image
                    if ($post_image && file_exists(UPLOAD_DIR . $post_image)) {
                        unlink(UPLOAD_DIR . $post_image);
                    }

                    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    
                    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
                        $post_image = $filename;
                    } else {
                        $error = 'Failed to upload image';
                        logError("Image upload failed during edit for post $post_id");
                    }
                }
            }

            if (empty($error)) {
                $stmt = $conn->prepare("UPDATE posts SET title = ?, content = ?, ministry_section = ?, post_image = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("ssssi", $title, $content, $ministry_section, $post_image, $post_id);

                    if ($stmt->execute()) {
                        $success = 'Post updated successfully!';
                        // Refresh post data
                        $stmt = $conn->prepare("SELECT * FROM posts WHERE id = ?");
                        $stmt->bind_param("i", $post_id);
                        $stmt->execute();
                        $post = $stmt->get_result()->fetch_assoc();
                    } else {
                        $error = 'Error updating post!';
                        logError("Post update failed for post $post_id: " . $stmt->error);
                    }
                } else {
                    $error = 'A system error occurred.';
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
    <title>Edit Post - Ministry Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .edit-post-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
        }

        .edit-post-form {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            animation: slideIn 0.6s ease-out;
        }

        .edit-post-form h1 {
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

        .current-image {
            margin-top: 15px;
        }

        .current-image img {
            max-width: 200px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }

        .btn-submit {
            padding: 12px 40px;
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

        .btn-cancel {
            padding: 12px 40px;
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
            .edit-post-container {
                padding: 15px;
            }

            .edit-post-form {
                padding: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-wrap: wrap;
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
                <a href="admin/dashboard.php" class="btn-admin">Admin Panel</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="edit-post-container">
        <form method="POST" enctype="multipart/form-data" class="edit-post-form">
            <h1>✏️ Edit Post</h1>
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
                    <input type="text" name="title" required value="<?php echo e($post['title']); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Ministry Section *</label>
                    <select name="ministry_section" required>
                        <option value="">Select a section</option>
                        <option value="personal-ministries" <?php echo $post['ministry_section'] === 'personal-ministries' ? 'selected' : ''; ?>>Personal Ministries</option>
                        <option value="amm" <?php echo $post['ministry_section'] === 'amm' ? 'selected' : ''; ?>>AMM</option>
                        <option value="aym" <?php echo $post['ministry_section'] === 'aym' ? 'selected' : ''; ?>>AYM</option>
                        <option value="woman-ministries" <?php echo $post['ministry_section'] === 'woman-ministries' ? 'selected' : ''; ?>>Woman Ministries</option>
                    </select>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Post Content *</label>
                    <textarea name="content" required><?php echo e($post['content']); ?></textarea>
                </div>
            </div>

            <div class="form-row full">
                <div class="form-group">
                    <label>Post Image</label>
                    
                    <?php if ($post['post_image']): ?>
                        <div class="current-image">
                            <p style="margin-bottom: 10px; color: #999; font-size: 14px;">Current Image:</p>
                            <img src="uploads/<?php echo e($post['post_image']); ?>" alt="Current post image">
                        </div>
                    <?php endif; ?>

                    <div class="file-input-wrapper" style="margin-top: 15px;">
                        <label class="file-input-label" for="image">
                            📷 Click to select new image or drag & drop
                        </label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="file-name" id="file-name"></div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">✓ Update Post</button>
                <a href="index.php" class="btn-cancel">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        const fileInput = document.getElementById('image');
        const fileName = document.getElementById('file-name');

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                fileName.textContent = `Selected: ${e.target.files[0].name}`;
            }
        });

        // Drag & drop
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