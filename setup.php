<?php
/**
 * Ministry Hub - Setup Script
 * 
 * Use this to create your first admin account.
 * ⚠️ IMPORTANT: DELETE this file after creating your admin account!
 */
include 'includes/config.php';

// If already logged in as admin, redirect
if (isLoggedIn() && isAdmin()) {
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
    exit;
}

$error = '';
$success = '';

// Check if there's already an admin user
$admin_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$admin_exists = $admin_check && $admin_check->fetch_assoc()['count'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission.';
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address!';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match!';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters!';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores!';
        } else {
            // Check if user already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->bind_param("ss", $email, $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'A user with this email or username already exists!';
            } else {
                $hashed = hashPassword($password);
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
                $stmt->bind_param("sss", $username, $email, $hashed);
                if ($stmt->execute()) {
                    $success = '✅ Admin account created successfully! You can now <a href="login.php">login here</a>.';
                    $admin_exists = true;
                } else {
                    $error = 'Error creating admin account: ' . $stmt->error;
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
    <title>Setup - Ministry Hub</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: slideIn 0.6s ease-out;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .form-body { padding: 30px; }
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error { background: #fee; color: #c33; border: 1px solid #fcc; }
        .alert-success { background: #efe; color: #2a7a2a; border: 1px solid #cfc; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .alert-success a { color: #2a7a2a; font-weight: 600; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; color: #333; margin-bottom: 8px; font-weight: 500; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transition: all 0.3s ease;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none !important; }
        .security-note {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
            color: #856404;
        }
        .security-note strong { display: block; margin-bottom: 5px; }
        .success-actions { text-align: center; margin-top: 20px; }
        .success-actions a {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .success-actions a:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.3); }
        @media (max-width: 480px) {
            .header h1 { font-size: 22px; }
            .form-body { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🙏 Ministry Hub</h1>
            <p>Initial Setup - Create Admin Account</p>
        </div>
        <div class="form-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div class="success-actions">
                    <a href="login.php">Go to Login →</a>
                </div>
            <?php elseif ($admin_exists): ?>
                <div class="alert alert-warning">
                    ⚠️ An admin account already exists. You can login or create a regular user account on the login page.
                </div>
                <div class="success-actions">
                    <a href="login.php">Go to Login →</a>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    ⚠️ No admin account found. Create your first admin account below.
                </div>

                <form method="POST">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label>Admin Username</label>
                        <input type="text" name="username" required minlength="3" maxlength="50" placeholder="e.g. admin">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required placeholder="admin@example.com">
                    </div>
                    <div class="form-group">
                        <label>Password (min 6 characters)</label>
                        <input type="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="create_admin" class="btn btn-primary">Create Admin Account</button>
                </form>

                <div class="security-note">
                    <strong>⚠️ SECURITY NOTICE</strong>
                    After creating your admin account, <strong>DELETE this setup.php file</strong> from your server to prevent unauthorized access!
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>