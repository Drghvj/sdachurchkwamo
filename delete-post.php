<?php
include 'includes/config.php';
requireAdmin();

// CSRF validation on POST delete (or use token in GET for backward compatibility)
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$token = isset($_GET['csrf_token']) ? $_GET['csrf_token'] : '';

// Validate CSRF token (required for deletion)
if (!validateCsrfToken($token)) {
    logError("CSRF validation failed for delete-post.php on post $post_id");
    header('Location: index.php?error=' . urlencode('Invalid security token. Please try again.'));
    exit;
}

// Get post to verify existence and delete image - admins can delete ANY post
$stmt = $conn->prepare("SELECT post_image FROM posts WHERE id = ?");
$stmt->bind_param("i", $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();

if ($post) {
    // Delete image if exists
    if ($post['post_image'] && file_exists(UPLOAD_DIR . $post['post_image'])) {
        unlink(UPLOAD_DIR . $post['post_image']);
    }

    // Delete associated reactions first (foreign key) using CASCADE instead
    $stmt = $conn->prepare("DELETE FROM reactions WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();

    // Delete associated comments
    $stmt = $conn->prepare("DELETE FROM comments WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();

    // Delete associated live streams
    $stmt = $conn->prepare("DELETE FROM live_streams WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();

    // Delete the post itself
    $stmt = $conn->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
}

header('Location: index.php');
exit;
?>
