<?php
include 'includes/config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $user = getUserByEmail($email);
            if (!$user) {
                $success = 'If that email exists, a password reset link has been sent.';
            } else {
                $token = generatePasswordResetToken();
                $expires_at = time() + PASSWORD_RESET_EXPIRY;
                if (requestPasswordReset($user['id'], $token, $expires_at)) {
                    $resetUrl = BASE_URL . 'reset-password.php?token=' . urlencode($token);
                    $sent = sendPasswordResetEmail($user['email'], $resetUrl);
                    if ($sent) {
                        $success = 'If that email exists, a password reset link has been sent.';
                    } else {
                        logError('Failed to send password reset email to ' . $user['email']);
                        $error = 'Unable to send reset instructions right now. Please try again later.';
                    }
                } else {
                    $error = 'Unable to create password reset request. Please try again.';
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
    <title>Forgot Password - Ministry Hub</title>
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
        <h1>Forgot Password</h1>
        <p>Enter your email address and we’ll send you a link to reset your password.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" name="email" id="email" placeholder="you@example.com" required>
            </div>
            <button type="submit" class="btn">Send reset link</button>
        </form>

        <a class="nav-link" href="login.php">Back to login</a>
    </div>
</body>
</html>
