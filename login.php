<?php
include 'includes/config.php';

// If user is already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$success = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (empty($password)) {
            $error = 'Password is required.';
        } else {
            $stmt = $conn->prepare("SELECT id, username, email, password, role FROM users WHERE email = ?");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    if (verifyPassword($password, $user['password'])) {
                        // Regenerate session ID to prevent session fixation
                        session_regenerate_id(true);
                        
                        $_SESSION['user'] = [
                            'id' => $user['id'],
                            'username' => $user['username'],
                            'email' => $user['email'],
                            'role' => $user['role']
                        ];
                        
                        // Check if there's a redirect URL stored
                        $redirect = BASE_URL . 'index.php';
                        if (isset($_SESSION['redirect_after_login'])) {
                            $redirect = $_SESSION['redirect_after_login'];
                            unset($_SESSION['redirect_after_login']);
                        }
                        
                        header('Location: ' . $redirect);
                        exit;
                    } else {
                        $error = 'Invalid email or password!';
                    }
                } else {
                    $error = 'Invalid email or password!';
                }
            } else {
                logError("Login query failed: " . $conn->error);
                $error = 'A system error occurred. Please try again.';
            }
        }
    }
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Validate inputs
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address!';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match!';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters!';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters!';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores!';
        } else {
            // Check if user exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $email, $username);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) {
                    $error = 'Email or username already exists!';
                } else {
                    $hashed_password = hashPassword($password);
                    $role = 'user';

                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                    if ($stmt) {
                        $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);
                        if ($stmt->execute()) {
                            $success = 'Account created successfully! Please login.';
                        } else {
                            logError("Registration failed: " . $stmt->error);
                            $error = 'Error creating account!';
                        }
                    } else {
                        logError("Registration query failed: " . $conn->error);
                        $error = 'A system error occurred. Please try again.';
                    }
                }
            } else {
                logError("User check query failed: " . $conn->error);
                $error = 'A system error occurred. Please try again.';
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
    <title>Login - SDA CHURCH, Kwamo Hub</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;

























            
            overflow: hidden;
            position: relative;
        }

        /* ─── Animated floating orbs ─── */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.4;
            animation: orbFloat 12s ease-in-out infinite alternate;
            pointer-events: none;
            z-index: 0;
        }
        .orb-1 {
            width: 500px; height: 500px;
            background: radial-gradient(circle, #667eea, #764ba2);
            top: -150px; left: -100px;
            animation-delay: 0s;
        }
        .orb-2 {
            width: 400px; height: 400px;
            background: radial-gradient(circle, #f093fb, #f5576c);
            bottom: -100px; right: -80px;
            animation-delay: -4s;
        }
        .orb-3 {
            width: 300px; height: 300px;
            background: radial-gradient(circle, #4facfe, #00f2fe);
            bottom: 20%; left: 10%;
            animation-delay: -8s;
        }
        @keyframes orbFloat {
            0%   { transform: translate(0, 0) scale(1); }
            33%  { transform: translate(30px, -40px) scale(1.1); }
            66%  { transform: translate(-20px, 20px) scale(0.9); }
            100% { transform: translate(10px, -30px) scale(1.05); }
        }

        /* ─── Floating particles ─── */
        .particles {
            position: fixed; inset: 0; overflow: hidden; z-index: 0; pointer-events: none;
        }
        .particle {
            position: absolute;
            width: 4px; height: 4px;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            animation: particleDrift linear infinite;
        }
        @keyframes particleDrift {
            0%   { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10%  { opacity: 1; }
            90%  { opacity: 1; }
            100% { transform: translateY(-10vh) rotate(720deg); opacity: 0; }
        }

        /* ─── Glow line behind card ─── */
        .glow-line {
            position: absolute; z-index: 0;
            width: 600px; height: 2px;
            background: linear-gradient(90deg, transparent, #667eea, #764ba2, #f093fb, transparent);
            animation: glowSweep 6s linear infinite;
            opacity: 0.5;
            border-radius: 50%;
        }
        @keyframes glowSweep {
            0%   { transform: translateX(-300px) rotate(-5deg); }
            100% { transform: translateX(300px) rotate(-5deg); }
        }

        /* ─── Main Container ─── */
        .login-wrapper {
            position: relative; z-index: 1;
            width: 100%;
            max-width: 960px;
            display: flex;
            perspective: 1200px;
        }

        .login-container {
            display: flex;
            width: 100%;
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.08);
            overflow: hidden;
            animation: cardEntrance 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
            transform-style: preserve-3d;
            transition: transform 0.4s ease;
        }
        .login-container:hover {
            transform: rotateY(-1deg) rotateX(1deg);
            box-shadow: 0 30px 100px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.12);
        }

        @keyframes cardEntrance {
            0%   { opacity: 0; transform: translateY(60px) rotateX(10deg) scale(0.95); }
            100% { opacity: 1; transform: translateY(0) rotateX(0) scale(1); }
        }

        /* ─── Form Side ─── */
        .form-container {
            flex: 1;
            padding: 50px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            z-index: 2;
        }

        .brand {
            text-align: center;
            margin-bottom: 36px;
            animation: fadeUp 0.6s 0.2s both;
        }
        .brand .brand-icon {
            font-size: 48px;
            display: block;
            margin-bottom: 8px;
        }
        .brand h1 {
            background: linear-gradient(135deg, #667eea, #f093fb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 32px;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
        }
        .brand p {
            color: rgba(255,255,255,0.5);
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        /* ─── Tab Switcher ─── */
        .tab-switcher {
            display: flex;
            position: relative;
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 28px;
            border: 1px solid rgba(255,255,255,0.06);
            animation: fadeUp 0.6s 0.3s both;
        }
        .tab-switcher .slider {
            position: absolute;
            top: 4px; bottom: 4px;
            width: 50%;
            background: rgba(102,126,234,0.2);
            border-radius: 10px;
            transition: transform 0.45s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            z-index: 0;
        }
        .tab-switcher .slider.right { transform: translateX(100%); }
        .tab-switcher .slider.left { transform: translateX(0); }

        .tab-btn {
            flex: 1;
            position: relative; z-index: 1;
            background: none; border: none;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 600;
            color: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: color 0.3s ease;
            border-radius: 10px;
            letter-spacing: 0.3px;
        }
        .tab-btn.active { color: #fff; }

        /* ─── Forms ─── */
        .tab-content {
            display: none;
            animation: formFadeIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
        }
        .tab-content.active { display: block; }

        @keyframes formFadeIn {
            0%   { opacity: 0; transform: translateY(12px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
            animation: fadeUp 0.5s both;
        }
        .form-group:nth-child(1) { animation-delay: 0.35s; }
        .form-group:nth-child(2) { animation-delay: 0.40s; }
        .form-group:nth-child(3) { animation-delay: 0.45s; }
        .form-group:nth-child(4) { animation-delay: 0.50s; }

        .form-group .input-wrap {
            position: relative;
        }
        .form-group .input-wrap .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 16px;
            opacity: 0.5;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        .form-group .input-wrap:focus-within .input-icon {
            opacity: 0.9;
        }

        .form-group input {
            width: 100%;
            padding: 14px 14px 14px 44px;
            background: rgba(255,255,255,0.06);
            border: 1.5px solid rgba(255,255,255,0.10);
            border-radius: 12px;
            font-size: 14px;
            color: rgba(255,255,255,0.9);
            transition: all 0.3s ease;
            font-family: inherit;
            outline: none;
        }
        .form-group input::placeholder {
            color: rgba(255,255,255,0.25);
        }
        .form-group input:focus {
            border-color: #667eea;
            background: rgba(102,126,234,0.06);
            box-shadow: 0 0 0 4px rgba(102,126,234,0.12), 0 4px 20px rgba(102,126,234,0.1);
        }
        .form-group input:-webkit-autofill,
        .form-group input:-webkit-autofill:hover,
        .form-group input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 30px rgba(48,43,99,0.95) inset !important;
            -webkit-text-fill-color: rgba(255,255,255,0.9) !important;
            border-color: #667eea;
        }

        .form-group label {
            display: block;
            color: rgba(255,255,255,0.5);
            margin-bottom: 6px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* ─── Focus border animation ─── */
        .input-border {
            position: absolute;
            bottom: 0; left: 50%;
            width: 0; height: 2px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 2px;
            transition: all 0.35s ease;
            transform: translateX(-50%);
        }
        .form-group .input-wrap:focus-within .input-border {
            width: 80%;
        }

        /* ─── Alerts ─── */
        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: alertSlide 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) both;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error {
            background: rgba(255,107,107,0.12);
            color: #ff6b6b;
            border: 1px solid rgba(255,107,107,0.18);
        }
        .alert-success {
            background: rgba(81,207,102,0.12);
            color: #51cf66;
            border: 1px solid rgba(81,207,102,0.18);
        }
        @keyframes alertSlide {
            0%   { opacity: 0; transform: translateY(-10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* ─── Buttons ─── */
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.35s ease;
            margin-top: 6px;
            position: relative;
            overflow: hidden;
            letter-spacing: 0.5px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(102,126,234,0.35);
        }
        .btn-primary:active {
            transform: scale(0.97);
        }

        /* Ripple effect */
        .btn .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            transform: scale(0);
            animation: rippleAnim 0.6s linear;
            pointer-events: none;
        }
        @keyframes rippleAnim {
            to { transform: scale(4); opacity: 0; }
        }

        .btn:nth-child(1) { animation-delay: 0.50s; }
        .btn:nth-child(2) { animation-delay: 0.55s; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ─── Right Panel ─── */
        .info-panel {
            flex: 1;
            background: linear-gradient(160deg, rgba(102,126,234,0.15), rgba(118,75,162,0.10));
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.9);
            text-align: center;
            padding: 50px 40px;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            animation: fadeUp 0.6s 0.4s both;
        }
        .info-panel::before {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(ellipse at 50% 0%, rgba(102,126,234,0.15), transparent 70%);
            pointer-events: none;
        }
        .info-panel .info-icon {
            font-size: 72px;
            margin-bottom: 16px;
            animation: iconFloat 3s ease-in-out infinite;
        }
        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }
        .info-panel h2 {
            font-size: 28px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #fff, rgba(255,255,255,0.6));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .info-panel p {
            font-size: 15px;
            line-height: 1.7;
            color: rgba(255,255,255,0.5);
            margin-bottom: 30px;
            max-width: 280px;
        }

        .feature-items {
            display: flex;
            flex-direction: column;
            gap: 14px;
            width: 100%;
            max-width: 260px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            background: rgba(255,255,255,0.04);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: all 0.3s ease;
            text-align: left;
        }
        .feature-item:hover {
            background: rgba(255,255,255,0.08);
            transform: translateX(6px);
            border-color: rgba(102,126,234,0.2);
        }
        .feature-item .fi-icon {
            font-size: 22px;
            flex-shrink: 0;
        }
        .feature-item .fi-text {
            font-size: 13px;
            color: rgba(255,255,255,0.6);
            font-weight: 500;
        }

        /* ─── Typewriter ─── */
        .typewriter {
            display: inline-block;
            overflow: hidden;
            white-space: nowrap;
            border-right: 2px solid #667eea;
            animation: typewriter 3s steps(30) 0.8s forwards, blink 0.8s step-end infinite;
            max-width: 0;
            font-size: 15px;
            color: rgba(255,255,255,0.5);
            margin-bottom: 24px;
        }
        @keyframes typewriter {
            to { max-width: 280px; }
        }
        @keyframes blink {
            50% { border-color: transparent; }
        }

        /* ─── Responsive ─── */
        @media (max-width: 820px) {
            .login-container { flex-direction: column; }
            .info-panel { display: none; }
            .form-container { padding: 40px 28px; }
            .brand h1 { font-size: 26px; }
            .orb-1, .orb-2 { width: 300px; height: 300px; }
        }
        @media (max-width: 480px) {
            .form-container { padding: 32px 20px; }
            .tab-btn { font-size: 13px; padding: 10px 12px; }
            .brand h1 { font-size: 22px; }
            .form-group input { padding: 12px 12px 12px 40px; font-size: 13px; }
        }
    </style>
</head>
<body>
    <!-- Floating Orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <!-- Particles (generated by JS) -->
    <div class="particles" id="particles"></div>

    <div class="login-wrapper">
        <div class="login-container">
            <!-- Left: Forms -->
            <div class="form-container">
                <div class="brand">
                    <span class="brand-icon">🙏</span>
                    <h1>Ministry Hub</h1>
                    <p>Community of Faith and Service</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">⚠️ <?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">✅ <?php echo e($success); ?></div>
                <?php endif; ?>

                <!-- Tab Switcher -->
                <div class="tab-switcher" id="tabSwitcher">
                    <div class="slider left" id="tabSlider"></div>
                    <button class="tab-btn active" data-tab="login">🔑 Login</button>
                    <button class="tab-btn" data-tab="register">📝 Register</button>
                </div>

                <!-- Login Form -->
                <div id="tab-login" class="tab-content active">
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">📧</span>
                                <input type="email" name="email" placeholder="Email address" required>
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">🔒</span>
                                <input type="password" name="password" placeholder="Password" required>
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary">Sign In</button>
                        <div class="help-item"><a href="forgot-password.php">Forgot password?</a></div>
                    </form>
                </div>

                <!-- Register Form -->
                <div id="tab-register" class="tab-content">
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">👤</span>
                                <input type="text" name="username" placeholder="Username" required minlength="3" maxlength="50">
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">📧</span>
                                <input type="email" name="email" placeholder="Email address" required>
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">🔒</span>
                                <input type="password" name="password" placeholder="Password (min 6 chars)" required minlength="6">
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="input-wrap">
                                <span class="input-icon">✓</span>
                                <input type="password" name="confirm_password" placeholder="Confirm password" required>
                                <div class="input-border"></div>
                            </div>
                        </div>
                        <button type="submit" name="register" class="btn btn-primary">Create Account</button>
                    </form>
                </div>
            </div>

            <!-- Right: Info Panel -->
            <div class="info-panel">
                <div class="info-icon">🙏</div>
                <h2>Welcome!</h2>
                <div class="typewriter">Join our community of faith.</div>
                <p>Stay connected with live streams, updates, and ministry activities.</p>
                <div class="feature-items">
                    <div class="feature-item">
                        <span class="fi-icon">📺</span>
                        <span class="fi-text">Live Streaming Events</span>
                    </div>
                    <div class="feature-item">
                        <span class="fi-icon">💬</span>
                        <span class="fi-text">Community Discussions</span>
                    </div>
                    <div class="feature-item">
                        <span class="fi-icon">📢</span>
                        <span class="fi-text">Ministry Updates</span>
                    </div>
                    <div class="feature-item">
                        <span class="fi-icon">🤝</span>
                        <span class="fi-text">Connect with Members</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // ─── Particles ───
        (function createParticles() {
            const container = document.getElementById('particles');
            for (let i = 0; i < 40; i++) {
                const p = document.createElement('div');
                p.className = 'particle';
                p.style.left = Math.random() * 100 + '%';
                p.style.width = p.style.height = (2 + Math.random() * 4) + 'px';
                p.style.animationDuration = (10 + Math.random() * 20) + 's';
                p.style.animationDelay = (Math.random() * 20) + 's';
                container.appendChild(p);
            }
        })();

        // ─── Tab Switcher ───
        const switcher = document.getElementById('tabSwitcher');
        const slider = document.getElementById('tabSlider');
        const tabs = document.querySelectorAll('.tab-btn[data-tab]');
        const contents = {
            login: document.getElementById('tab-login'),
            register: document.getElementById('tab-register')
        };

        tabs.forEach(btn => {
            btn.addEventListener('click', function() {
                const tab = this.dataset.tab;

                // Update slider position
                const idx = Array.from(tabs).indexOf(this);
                slider.className = 'slider ' + (idx === 0 ? 'left' : 'right');

                // Update active class
                tabs.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                // Show content
                Object.keys(contents).forEach(key => {
                    contents[key].classList.remove('active');
                });
                contents[tab].classList.add('active');
            });
        });

        // ─── Button Ripple Effect ───
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const ripple = document.createElement('span');
                ripple.className = 'ripple';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.style.width = ripple.style.height = '20px';
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });

        // ─── 3D Mouse Tilt ───
        const container = document.querySelector('.login-container');
        container.addEventListener('mousemove', function(e) {
            const rect = this.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            this.style.transform = 'rotateY(' + (x * 2) + 'deg) rotateX(' + (-y * 2) + 'deg)';
        });
        container.addEventListener('mouseleave', function() {
            this.style.transform = 'rotateY(0deg) rotateX(0deg)';
        });
    </script>
</body>
</html>