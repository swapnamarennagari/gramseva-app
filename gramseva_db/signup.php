<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();
$error = '';
$success = '';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $name = trim($_POST['full_name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $village = trim($_POST['village'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    $user_type = $_POST['user_type'] ?? 'user';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);
    
    // Validation
    $errors = [];
    
    // Validate name
    if (empty($name)) {
        $errors['name'] = 'Full name is required';
    } elseif (strlen($name) < 3) {
        $errors['name'] = 'Name must be at least 3 characters';
    } elseif (strlen($name) > 100) {
        $errors['name'] = 'Name must be less than 100 characters';
    }
    
    // Validate mobile
    if (empty($mobile)) {
        $errors['mobile'] = 'Mobile number is required';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors['mobile'] = 'Please enter a valid 10-digit mobile number';
    }
    
    // Validate email (optional)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    // Validate village
    if (empty($village)) {
        $errors['village'] = 'Village/Town is required';
    }
    
    // Validate pincode (optional)
    if (!empty($pincode) && !preg_match('/^[0-9]{6}$/', $pincode)) {
        $errors['pincode'] = 'Please enter a valid 6-digit PIN code';
    }
    
    // Validate password
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters';
    } elseif (strlen($password) > 50) {
        $errors['password'] = 'Password must be less than 50 characters';
    }
    
    // Validate confirm password
    if ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    // Validate terms
    if (!$agree_terms) {
        $errors['terms'] = 'You must agree to the Terms of Service';
    }
    
    // If no validation errors, proceed with database insertion
    if (empty($errors)) {
        // Check if mobile already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE mobile = ?");
        $stmt->execute([$mobile]);
        
        if ($stmt->fetch()) {
            $error = "Mobile number already registered. Please login.";
        } else {
            // Check if email already exists (if provided)
            if (!empty($email)) {
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "Email already registered. Please use a different email.";
                }
            }
            
            if (empty($error)) {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $stmt = $db->prepare("INSERT INTO users (name, mobile, email, village, district, pincode, user_type, password, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                
                if ($stmt->execute([$name, $mobile, $email ?: null, $village, $district ?: null, $pincode ?: null, $user_type, $hashed_password])) {
                    $success = true;
                    // Clear form data
                    $_POST = array();
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    } else {
        $error = "Please fix the errors below.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Sign Up - GramSeva | Rural Service Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
        .logo i { color: #3c8c40; }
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
        }
        .btn-primary:hover { background: #1f5422; transform: translateY(-2px); }
        .btn-primary:disabled { background: #9cba9c; cursor: not-allowed; }
        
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
        
        .register-container {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .register-card {
            background: white;
            max-width: 600px;
            width: 100%;
            padding: 2.5rem;
            border-radius: 32px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid #e0efcf;
            transition: transform 0.3s;
        }
        .register-card:hover { transform: translateY(-5px); }
        .register-header { text-align: center; margin-bottom: 2rem; }
        .register-header .logo-icon { font-size: 3rem; color: #2c6e2f; margin-bottom: 0.5rem; }
        .register-header h2 { font-size: 1.8rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .register-header p { color: #6b8c6b; font-size: 0.9rem; }
        
        .form-group { margin-bottom: 1.2rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e2c;
            font-size: 0.9rem;
        }
        .form-group label .required { color: #e74c3c; }
        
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
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.5rem;
            border: 2px solid #e0efcf;
            border-radius: 16px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s;
            background: #fefefe;
        }
        .form-group select { padding-left: 2.5rem; cursor: pointer; }
        
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2c6e2f;
            box-shadow: 0 0 0 3px rgba(44,110,47,0.1);
        }
        .form-group input.error, .form-group select.error { border-color: #e74c3c; }
        .error-message {
            color: #e74c3c;
            font-size: 0.75rem;
            margin-top: 0.3rem;
            display: block;
        }
        
        .password-toggle {
            position: absolute;
            right: 1rem;
            left: auto;
            cursor: pointer;
            color: #9cba9c;
        }
        .password-toggle:hover { color: #2c6e2f; }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .password-strength { margin-top: 0.5rem; }
        .strength-bar {
            height: 4px;
            background: #e0efcf;
            border-radius: 2px;
            margin-top: 0.3rem;
            transition: width 0.3s, background 0.3s;
        }
        .strength-text { font-size: 0.7rem; color: #6b8c6b; margin-top: 0.2rem; }
        
        .terms-group { margin: 1.5rem 0; }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            color: #4a6e4a;
            font-size: 0.85rem;
        }
        .checkbox-label a { color: #e67e22; }
        
        .register-btn { width: 100%; padding: 1rem; font-size: 1rem; font-weight: 600; margin-bottom: 1.5rem; }
        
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
        
        .login-link { text-align: center; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e0efcf; color: #6b8c6b; }
        .login-link a { color: #e67e22; font-weight: 600; }
        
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
        
        .form-message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .form-message.success { background: #e0f2e0; color: #2c6e2f; border-left: 4px solid #2c6e2f; }
        .form-message.error { background: #fee2e2; color: #c0392b; border-left: 4px solid #c0392b; }
        
        @media (max-width: 768px) {
            .register-card { padding: 1.5rem; }
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .register-header h2 { font-size: 1.5rem; }
            .form-row { grid-template-columns: 1fr; gap: 0; }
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
                <a href="login.php" class="btn-outline-light"><i class="fas fa-user"></i> Login</a>
                <a href="register.php" style="font-weight:600; color:#e67e22;" class="btn-primary" style="padding:0.4rem 1rem;">Sign Up</a>
            </div>
        </div>
    </nav>

    <main>
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <div class="logo-icon"><i class="fas fa-user-plus"></i></div>
                    <h2>Create Account</h2>
                    <p>Join GramSeva community to access rural services</p>
                </div>

                <?php if (isset($error) && $error && !isset($success)): ?>
                    <div class="form-message error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success) && $success === true): ?>
                    <div class="form-message success">
                        <i class="fas fa-check-circle"></i> Account created successfully! Redirecting to login...
                    </div>
                    <meta http-equiv="refresh" content="2;url=login.php">
                <?php endif; ?>

                <form method="POST" action="" id="registerForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <div class="input-group">
                                <i class="fas fa-user"></i>
                                <input type="text" name="full_name" id="full_name" value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                            </div>
                            <span class="error-message"><?php echo isset($errors['name']) ? htmlspecialchars($errors['name']) : ''; ?></span>
                        </div>
                        <div class="form-group">
                            <label>Mobile Number <span class="required">*</span></label>
                            <div class="input-group">
                                <i class="fas fa-mobile-alt"></i>
                                <input type="tel" name="mobile" id="mobile" maxlength="10" value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>">
                            </div>
                            <span class="error-message"><?php echo isset($errors['mobile']) ? htmlspecialchars($errors['mobile']) : ''; ?></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address</label>
                            <div class="input-group">
                                <i class="fas fa-envelope"></i>
                                <input type="email" name="email" id="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                            <span class="error-message"><?php echo isset($errors['email']) ? htmlspecialchars($errors['email']) : ''; ?></span>
                        </div>
                        <div class="form-group">
                            <label>Village / Town <span class="required">*</span></label>
                            <div class="input-group">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" name="village" id="village" value="<?php echo isset($_POST['village']) ? htmlspecialchars($_POST['village']) : ''; ?>">
                            </div>
                            <span class="error-message"><?php echo isset($errors['village']) ? htmlspecialchars($errors['village']) : ''; ?></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>District</label>
                            <div class="input-group">
                                <i class="fas fa-city"></i>
                                <input type="text" name="district" id="district" value="<?php echo isset($_POST['district']) ? htmlspecialchars($_POST['district']) : ''; ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>PIN Code</label>
                            <div class="input-group">
                                <i class="fas fa-mail-bulk"></i>
                                <input type="text" name="pincode" id="pincode" maxlength="6" value="<?php echo isset($_POST['pincode']) ? htmlspecialchars($_POST['pincode']) : ''; ?>">
                            </div>
                            <span class="error-message"><?php echo isset($errors['pincode']) ? htmlspecialchars($errors['pincode']) : ''; ?></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>User Type</label>
                        <div class="input-group">
                            <i class="fas fa-user-tag"></i>
                            <select name="user_type" id="user_type">
                                <option value="user" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'user') ? 'selected' : ''; ?>>Regular User (Seeking Services)</option>
                                <option value="provider" <?php echo (isset($_POST['user_type']) && $_POST['user_type'] == 'provider') ? 'selected' : ''; ?>>Service Provider (Offering Services)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="password" id="password">
                            <i class="fas fa-eye password-toggle" id="togglePassword" style="left: auto; right: 1rem; cursor: pointer;"></i>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="strengthBar"></div>
                            <div class="strength-text" id="strengthText"></div>
                        </div>
                        <span class="error-message"><?php echo isset($errors['password']) ? htmlspecialchars($errors['password']) : ''; ?></span>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password <span class="required">*</span></label>
                        <div class="input-group">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="confirm_password" id="confirm_password">
                            <i class="fas fa-eye password-toggle" id="toggleConfirmPassword" style="left: auto; right: 1rem; cursor: pointer;"></i>
                        </div>
                        <span class="error-message"><?php echo isset($errors['confirm_password']) ? htmlspecialchars($errors['confirm_password']) : ''; ?></span>
                    </div>

                    <div class="terms-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="agree_terms" id="agree_terms" <?php echo isset($_POST['agree_terms']) ? 'checked' : ''; ?>>
                            <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" class="btn-primary register-btn" id="registerBtn">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <div class="divider"><span>Already have an account?</span></div>
                <div class="login-link"><a href="login.php">Login to Your Account</a></div>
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
        // Password strength checker
        function checkPasswordStrength(password) {
            const bar = document.getElementById('strengthBar');
            const text = document.getElementById('strengthText');
            
            if(!password) {
                bar.style.width = '0%';
                bar.style.background = '#e0efcf';
                text.textContent = '';
                return;
            }
            
            let strength = 0;
            if(password.length >= 6) strength++;
            if(password.length >= 8) strength++;
            if(/[A-Z]/.test(password)) strength++;
            if(/[0-9]/.test(password)) strength++;
            if(/[^A-Za-z0-9]/.test(password)) strength++;
            
            const percentages = {1: '20%', 2: '40%', 3: '60%', 4: '80%', 5: '100%'};
            const colors = {1: '#e74c3c', 2: '#e67e22', 3: '#f4b942', 4: '#2c6e2f', 5: '#27ae60'};
            const texts = {1: 'Weak', 2: 'Fair', 3: 'Good', 4: 'Strong', 5: 'Very Strong'};
            
            bar.style.width = percentages[strength] || '0%';
            bar.style.background = colors[strength] || '#e0efcf';
            text.textContent = texts[strength] ? `Password strength: ${texts[strength]}` : '';
        }
        
        // Toggle password visibility
        function togglePassword(inputId, toggleIconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(toggleIconId);
            
            if(passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Event listeners
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });
        
        document.getElementById('togglePassword').addEventListener('click', () => togglePassword('password', 'togglePassword'));
        document.getElementById('toggleConfirmPassword').addEventListener('click', () => togglePassword('confirm_password', 'toggleConfirmPassword'));
        
        // Form validation before submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const agree = document.getElementById('agree_terms').checked;
            
            if(password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if(!agree) {
                e.preventDefault();
                alert('Please agree to the Terms of Service and Privacy Policy');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>