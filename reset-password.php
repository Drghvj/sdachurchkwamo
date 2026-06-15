<?php
include 'includes/config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$success = '';
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$request = null;

if (!empty($token)) {
    $request = getPasswordResetRequest($token);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $token = trim($_POST['token']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($token) || !is_string($token)) {
            $error = 'Missing password reset token.';
        } elseif (empty($password) || empty($confirm_password)) {
            $error = 'Please enter and confirm your new password.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $request = getPasswordResetRequest($token);
            if (!$request) {
                $error = 'This password reset link is invalid or has expired.';
            } else {
                $newPasswordHash = hashPassword($password);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("si", $newPasswordHash, $request['user_id']);
                    if ($stmt->execute()) {
                        deletePasswordResetRequest($token);
                        $success = 'Your password has been reset successfully. You can now log in.';
                    } else {
                        logError('Password update failed: ' . $stmt->error);
                        $error = 'Unable to reset your password. Please try again.';
                    }
                } else {
                    logError('Password update query failed: ' . $conn->error);
                    $error = 'Unable to reset your password. Please try again.';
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
    <title>Reset Password - Ministry Hub</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #0f0c29, #302b63, #24243e); color: #fff; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { width: 100%; max-width: 420px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12); border-radius: 24px; padding: 32px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        h1 { font-size: 28px; margin-bottom: 12px; }
        p { color: rgba(255,255,255,0.75); margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; color: rgba(255,255,255,0.8); }
        .form-group input { width: 100%; padding: 14px 16px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.06); color: #fff; }
        .form-group input::placeholder { color: rgba(255,255,255,0.5); }
        .btn { width: 100%; padding: 14px 16px; border: none; border-radius: 12px; background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; font-weight: 700; cursor: pointer; }
        .alert { padding: 14px 16px; border-radius: 12px; margin-bottom: 20px; }
        .alert-error { background: rgba(255,107,107,0.15); color: #ffb3b3; border: 1px solid rgba(255,107,107,0.25); }
        .alert-success { background: rgba(81,207,102,0.12); color: #d2ffd2; border: 1px solid rgba(81,207,102,0.25); }
        .nav-link { margin-top: 18px; display: block; text-align: center; color: rgba(255,255,255,0.7); text-decoration: none; }
        .nav-link:hover { color: #fff; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Reset Password</h1>
        <p>Choose a new password for your account.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if (empty($success)): ?>
            <?php if (!$request): ?>
                <div class="alert alert-error">This password reset link is invalid or has expired.</div>
                <a class="nav-link" href="forgot-password.php">Request a new reset link</a>
            <?php else: ?>
                <form method="POST">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="token" value="<?php echo e($token); ?>">
                    <div class="form-group">
                        <label for="password">New password</label>
                        <input type="password" name="password" id="password" placeholder="New password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm password</label>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm password" required minlength="6">
                    </div>
                    <button type="submit" class="btn">Reset password</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <a class="nav-link" href="login.php">Back to login</a>
    </div>
</body>
</html>
