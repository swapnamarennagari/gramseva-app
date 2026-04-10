<?php
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Check if already logged in
if (isLoggedIn()) {
    redirect('profile.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username/email and password';
    } else {
        // Check if username is email or mobile
        $is_email = filter_var($username, FILTER_VALIDATE_EMAIL);
        
        if ($is_email) {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$username]);
        } else {
            $stmt = $db->prepare("SELECT * FROM users WHERE mobile = ?");
            $stmt->execute([$username]);
        }
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_mobile'] = $user['mobile'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Remember me (30 days)
            if ($remember_me) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                
                $stmt = $db->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user['id'],
                    $token,
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    $expires
                ]);
                
                setcookie('remember_token', $token, strtotime('+30 days'), '/');
            }
            
            $success = 'Login successful! Redirecting...';
            header("Refresh: 1; url=profile.php");
        } else {
            $error = 'Invalid email/mobile or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Login - GramSeva | Rural Service Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Same CSS as your original file - keeping it identical */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            color: #1a2e1a;
            line-height: 1.5;
            min-height: 100vh;
        }
        a { text-decoration: none; color: #2c6e2f; }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
        
        /* Navbar */
        .navbar {
            background: #ffffffea;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid #d0e6b5;
        }
        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            padding: 0.9rem 0;
        }
        .logo {
            font-size: 1.7rem;
            font-weight: 700;
            background: linear-gradient(135deg, #2b6e2f, #5e9c4e);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .logo i { color: #3c8c40; background: none; }
        .nav-links {
            display: flex;
            gap: 1.8rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .nav-links a { font-weight: 500; transition: 0.2s; }
        .nav-links a:hover { color: #e67e22; }
        .btn-outline-light {
            border: 1px solid #2c6e2f;
            padding: 0.4rem 1rem;
            border-radius: 40px;
            background: white;
            font-weight: 500;
        }
        .btn-outline-light:hover { background: #2c6e2f; color: white; }
        .btn-primary {
            background: #2c6e2f;
            color: white;
            padding: 0.7rem 1.5rem;
            border-radius: 40px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: 0.2s;
            display: inline-block;
            font-size: 1rem;
        }
        .btn-primary:hover { background: #1f5422; transform: translateY(-2px); }
        .btn-primary:disabled { background: #9cba9c; cursor: not-allowed; transform: none; }
        
        footer {
            background: #1e3a1e;
            color: #e2f0da;
            margin-top: 3rem;
            padding: 2rem 0 1.5rem;
        }
        .footer-grid {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 2rem;
        }
        .footer-copyright {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.85rem;
            opacity: 0.8;
        }
        
        /* Login Page Styles */
        .login-container {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .login-card {
            background: white;
            max-width: 480px;
            width: 100%;
            padding: 2.5rem;
            border-radius: 32px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid #e0efcf;
            transition: transform 0.3s;
        }
        .login-card:hover { transform: translateY(-5px); }
        .login-header { text-align: center; margin-bottom: 2rem; }
        .login-header .logo-icon { font-size: 3rem; color: #2c6e2f; margin-bottom: 0.5rem; }
        .login-header h2 { font-size: 1.8rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .login-header p { color: #6b8c6b; font-size: 0.9rem; }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e2c;
            font-size: 0.9rem;
        }
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-group i:first-child {
            position: absolute;
            left: 1rem;
            color: #9cba9c;
            font-size: 1rem;
        }
        .form-group input {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 2.5rem;
            border: 2px solid #e0efcf;
            border-radius: 16px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s;
            background: #fefefe;
        }
        .form-group input:focus {
            outline: none;
            border-color: #2c6e2f;
            box-shadow: 0 0 0 3px rgba(44,110,47,0.1);
        }
        .password-toggle {
            position: absolute;
            right: 1rem;
            left: auto;
            cursor: pointer;
            color: #9cba9c;
        }
        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            color: #4a6e4a;
        }
        .forgot-link { color: #e67e22; }
        .forgot-link:hover { color: #d35400; text-decoration: underline; }
        .login-btn { width: 100%; padding: 1rem; font-size: 1rem; font-weight: 600; margin-bottom: 1.5rem; }
        .divider {
            text-align: center;
            position: relative;
            margin: 1.5rem 0;
        }
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e0efcf;
        }
        .divider span {
            background: white;
            padding: 0 1rem;
            position: relative;
            color: #9cba9c;
            font-size: 0.85rem;
        }
        .demo-credentials {
            background: #f0f7ed;
            padding: 1rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .demo-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .demo-btn {
            background: white;
            border: 1px solid #2c6e2f;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            color: #2c6e2f;
        }
        .demo-btn:hover { background: #2c6e2f; color: white; }
        .signup-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #e0efcf;
            color: #6b8c6b;
        }
        .signup-link a { color: #e67e22; font-weight: 600; }
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            animation: slideIn 0.3s ease;
        }
        .alert-error { background: #fee2e2; color: #c0392b; border-left: 4px solid #c0392b; }
        .alert-success { background: #e0f2e0; color: #2c6e2f; border-left: 4px solid #2c6e2f; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 768px) {
            .login-card { padding: 1.5rem; }
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .login-header h2 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-inner">
            <div class="logo"><i class="fas fa-tree"></i> GramSeva</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="about.php">About</a>
                <a href="search.php">Services</a>
                <a href="complaint.php">Grievance</a>
                <a href="contact.php">Contact</a>
                <a href="login.php" style="font-weight:600; color:#e67e22;"><i class="fas fa-user"></i> Login</a>
                <a href="signup.php" class="btn-primary" style="padding:0.4rem 1rem;">Sign Up</a>
            </div>
        </div>
    </nav>

    <main>
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="logo-icon"><i class="fas fa-tree"></i></div>
                    <h2>Welcome Back!</h2>
                    <p>Login to access your GramSeva account</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo escape($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo escape($success); ?></span>
                    </div>
                <?php endif; ?>

                <div class="demo-credentials">
                    <p><i class="fas fa-info-circle"></i> Demo Credentials (Click to auto-fill)</p>
                    <div class="demo-buttons">
                        <button type="button" class="demo-btn" onclick="fillDemo('demo@gramseva.com', 'demo123')">Demo User</button>
                        <button type="button" class="demo-btn" onclick="fillDemo('rajesh@gramseva.com', 'rajesh123')">Service Provider</button>
                        <button type="button" class="demo-btn" onclick="fillDemo('9876543210', 'demo123')">Mobile Login</button>
                    </div>
                </div>

                <form method="POST" action="" id="loginForm">
                    <div class="form-group">
                        <label>Email or Mobile Number</label>
                        <div class="input-group">
                            <i class="fas fa-envelope"></i>
                            <input type="text" name="username" id="username" placeholder="Enter your email or mobile number" value="<?php echo isset($_COOKIE['remember_username']) ? escape($_COOKIE['remember_username']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" id="password" placeholder="Enter your password">
                            <i class="fas fa-eye password-toggle" id="togglePassword" style="left: auto; right: 1rem; cursor: pointer;"></i>
                        </div>
                    </div>

                    <div class="options-row">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember_me" id="remember_me"> 
                            <span>Remember me</span>
                        </label>
                        <a href="forgot_password.php" class="forgot-link">Forgot Password?</a>
                    </div>

                    <button type="submit" class="btn-primary login-btn" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div class="divider"><span>New to GramSeva?</span></div>
                <div class="signup-link">Don't have an account? <a href="signup.php">Create Account</a></div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div><h4>GramSeva</h4><p>Bridging rural communities with essential services.</p></div>
                <div><h4>Quick Links</h4><p><a href="about.php" style="color:#c6e0b4;">About Us</a><br><a href="search.php" style="color:#c6e0b4;">Find Services</a><br><a href="complaint.php" style="color:#c6e0b4;">File Complaint</a></p></div>
                <div><h4>Legal</h4><p><a href="#" style="color:#c6e0b4;">Privacy Policy</a><br><a href="#" style="color:#c6e0b4;">Terms of Service</a></p></div>
            </div>
            <div class="footer-copyright">© 2025 GramSeva - Empowering Rural India | All Rights Reserved</div>
        </div>
    </footer>

    <script>
        function fillDemo(username, password) {
            document.getElementById('username').value = username;
            document.getElementById('password').value = password;
            document.getElementById('remember_me').checked = true;
        }
        
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const type = password.type === 'password' ? 'text' : 'password';
            password.type = type;
            this.classList.toggle('fa-eye-slash');
        });
    </script>
</body>
</html>