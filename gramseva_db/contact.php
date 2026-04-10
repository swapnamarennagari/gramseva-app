<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();
$error = '';
$success = '';

// Auto-fill user data if logged in
$user_data = null;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT name, mobile, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['fullname'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = $_POST['subject'] ?? '';
    $message = trim($_POST['message'] ?? '');
    $agree_terms = isset($_POST['agree_terms']);
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors['name'] = 'Please enter your full name';
    } elseif (strlen($name) < 3) {
        $errors['name'] = 'Name must be at least 3 characters';
    }
    
    if (empty($mobile)) {
        $errors['mobile'] = 'Mobile number is required';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors['mobile'] = 'Please enter a valid 10-digit mobile number';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (empty($subject)) {
        $errors['subject'] = 'Please select a subject';
    }
    
    if (empty($message)) {
        $errors['message'] = 'Please enter your message';
    } elseif (strlen($message) < 10) {
        $errors['message'] = 'Message must be at least 10 characters';
    }
    
    if (!$agree_terms) {
        $errors['terms'] = 'Please agree to the Terms of Service';
    }
    
    if (empty($errors)) {
        // Save to database
        $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;
        
        $stmt = $db->prepare("INSERT INTO contact_messages (user_id, name, mobile, email, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'unread', NOW())");
        
        if ($stmt->execute([$user_id, $name, $mobile, $email ?: null, $subject, $message])) {
            // Send email notification (optional - configure SMTP)
            $to = "support@gramseva.com";
            $email_subject = "New Contact Message: " . ucfirst($subject);
            $email_message = "Name: $name\nMobile: $mobile\nEmail: $email\n\nMessage:\n$message";
            $headers = "From: " . ($email ?: $mobile . "@gramseva.com") . "\r\n";
            
            // Uncomment to enable email sending
            // mail($to, $email_subject, $email_message, $headers);
            
            $success = "Thank you for reaching out! Our team will contact you within 24 hours.";
            
            // Clear form data
            $_POST = array();
        } else {
            $error = "Failed to send message. Please try again.";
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
    <title>Contact Us - GramSeva | Rural Service Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5faf2;
            color: #1a2e1a;
            line-height: 1.5;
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
        
        .contact-hero {
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            padding: 3rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        .contact-hero h1 { font-size: 2.5rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .contact-hero p { color: #4a6e4a; font-size: 1.1rem; }
        
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .contact-info-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid #e0efcf;
            height: fit-content;
        }
        .contact-info-card h2 { font-size: 1.5rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .contact-subtitle { color: #6b8c6b; margin-bottom: 2rem; }
        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.8rem;
            padding: 1rem;
            background: #f9fef7;
            border-radius: 20px;
            transition: 0.2s;
        }
        .info-item:hover { transform: translateX(5px); background: #e8f5e6; }
        .info-icon {
            width: 50px;
            height: 50px;
            background: #e8f5e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #2c6e2f;
        }
        .info-text h3 { font-size: 1rem; margin-bottom: 0.3rem; color: #1a4d1a; }
        .info-text p { color: #4a6e4a; font-size: 0.9rem; line-height: 1.4; }
        .info-text a { color: #e67e22; }
        .info-text a:hover { text-decoration: underline; }
        
        .social-links { margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #e0efcf; }
        .social-links h3 { margin-bottom: 1rem; font-size: 1rem; }
        .social-icons { display: flex; gap: 1rem; }
        .social-icon {
            width: 45px;
            height: 45px;
            background: #e8f5e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            color: #2c6e2f;
            font-size: 1.2rem;
        }
        .social-icon:hover { background: #2c6e2f; color: white; transform: translateY(-3px); }
        
        .contact-form-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid #e0efcf;
        }
        .contact-form-card h2 { font-size: 1.5rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e2c;
            font-size: 0.9rem;
        }
        .form-group label .required { color: #e74c3c; }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 2px solid #e0efcf;
            border-radius: 16px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s;
            background: #fefefe;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2c6e2f;
            box-shadow: 0 0 0 3px rgba(44, 110, 47, 0.1);
        }
        .form-group input.error,
        .form-group select.error,
        .form-group textarea.error { border-color: #e74c3c; }
        .error-message {
            color: #e74c3c;
            font-size: 0.75rem;
            margin-top: 0.3rem;
            display: block;
        }
        
        .map-section {
            margin: 2rem 0;
            background: white;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid #e0efcf;
        }
        .map-section h3 { padding: 1.5rem 1.5rem 0; color: #1a4d1a; }
        .map-container {
            width: 100%;
            height: 350px;
            background: #e8f5e6;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .map-placeholder { text-align: center; color: #6b8c6b; }
        .map-placeholder i { font-size: 3rem; margin-bottom: 0.5rem; color: #2c6e2f; }
        
        .faq-section { margin: 2rem 0; }
        .faq-section h2 { text-align: center; font-size: 1.8rem; color: #1a4d1a; margin-bottom: 2rem; }
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }
        .faq-item {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid #e0efcf;
            cursor: pointer;
            transition: 0.2s;
        }
        .faq-item:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); }
        .faq-question {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: #1a4d1a;
        }
        .faq-question i { color: #e67e22; transition: 0.2s; }
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            color: #6b8c6b;
            font-size: 0.9rem;
            line-height: 1.6;
        }
        .faq-item.active .faq-answer { max-height: 200px; margin-top: 1rem; }
        .faq-item.active .faq-question i { transform: rotate(180deg); }
        
        .alert {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            z-index: 1100;
            animation: slideInRight 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .alert-success { background: #2c6e2f; color: white; }
        .alert-error { background: #e74c3c; color: white; }
        @keyframes slideInRight {
            from { transform: translateX(100px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .form-message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .form-message.success { background: #e0f2e0; color: #2c6e2f; border-left: 4px solid #2c6e2f; }
        .form-message.error { background: #fee2e2; color: #c0392b; border-left: 4px solid #c0392b; }
        
        @media (max-width: 968px) {
            .contact-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .contact-hero h1 { font-size: 1.8rem; }
            .faq-grid { grid-template-columns: 1fr; }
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
                <a href="contact.php" style="font-weight:600; color:#e67e22;">Contact</a>
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php" class="btn-outline-light"><i class="fas fa-user"></i> Profile</a>
                    <a href="logout.php" class="btn-primary" style="padding:0.4rem 1rem;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-outline-light"><i class="fas fa-user"></i> Login</a>
                    <a href="register.php" class="btn-primary" style="padding:0.4rem 1rem;">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <section class="contact-hero">
            <div class="container">
                <h1><i class="fas fa-headset"></i> Get in Touch</h1>
                <p>We're here to help and answer any questions you might have</p>
            </div>
        </section>

        <div class="container">
            <?php if ($error): ?>
                <div class="form-message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="form-message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="contact-grid">
                <div class="contact-info-card">
                    <h2>Contact Information</h2>
                    <p class="contact-subtitle">Reach out to us through any of these channels</p>
                    
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="info-text">
                            <h3>Phone / Helpline</h3>
                            <p>Toll Free: <a href="tel:18001234567">1800-123-4567</a><br>
                            Support: <a href="tel:9123456789">+91-9123456789</a><br>
                            Mon-Sat: 9:00 AM - 6:00 PM</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                        <div class="info-text">
                            <h3>Email Us</h3>
                            <p>General Queries: <a href="mailto:info@gramseva.com">info@gramseva.com</a><br>
                            Support: <a href="mailto:support@gramseva.com">support@gramseva.com</a><br>
                            Complaints: <a href="mailto:grievance@gramseva.com">grievance@gramseva.com</a></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="info-text">
                            <h3>Office Address</h3>
                            <p>GramSeva Foundation<br>
                            Block Office Road, Civil Lines<br>
                            Lucknow, Uttar Pradesh - 226001<br>
                            India</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-clock"></i></div>
                        <div class="info-text">
                            <h3>Working Hours</h3>
                            <p>Monday - Friday: 9:00 AM - 7:00 PM<br>
                            Saturday: 10:00 AM - 5:00 PM<br>
                            Sunday: Closed (Emergency support available)</p>
                        </div>
                    </div>
                    
                    <div class="social-links">
                        <h3>Follow Us on Social Media</h3>
                        <div class="social-icons">
                            <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" class="social-icon"><i class="fab fa-youtube"></i></a>
                            <a href="#" class="social-icon"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    </div>
                </div>

                <div class="contact-form-card">
                    <h2>Send us a Message</h2>
                    <p class="contact-subtitle">We'll get back to you within 24 hours</p>
                    
                    <form method="POST" action="" id="contactForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="fullname" id="fullname" value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ($user_data['name'] ?? ''); ?>">
                                <span class="error-message" id="nameError"><?php echo isset($errors['name']) ? htmlspecialchars($errors['name']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label>Mobile Number <span class="required">*</span></label>
                                <input type="tel" name="mobile" id="mobile" value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ($user_data['mobile'] ?? ''); ?>">
                                <span class="error-message" id="mobileError"><?php echo isset($errors['mobile']) ? htmlspecialchars($errors['mobile']) : ''; ?></span>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" id="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ($user_data['email'] ?? ''); ?>">
                                <span class="error-message" id="emailError"><?php echo isset($errors['email']) ? htmlspecialchars($errors['email']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label>Subject <span class="required">*</span></label>
                                <select name="subject" id="subject">
                                    <option value="">Select subject</option>
                                    <option value="general" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'general') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="support" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'support') ? 'selected' : ''; ?>>Technical Support</option>
                                    <option value="partnership" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'partnership') ? 'selected' : ''; ?>>Partnership / Collaboration</option>
                                    <option value="feedback" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'feedback') ? 'selected' : ''; ?>>Feedback / Suggestion</option>
                                    <option value="complaint" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'complaint') ? 'selected' : ''; ?>>Complaint</option>
                                    <option value="other" <?php echo (isset($_POST['subject']) && $_POST['subject'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                                <span class="error-message" id="subjectError"><?php echo isset($errors['subject']) ? htmlspecialchars($errors['subject']) : ''; ?></span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Message <span class="required">*</span></label>
                            <textarea name="message" id="message" rows="5"><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message']) : ''; ?></textarea>
                            <span class="error-message" id="messageError"><?php echo isset($errors['message']) ? htmlspecialchars($errors['message']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="agree_terms" id="agree_terms" <?php echo isset($_POST['agree_terms']) ? 'checked' : ''; ?>>
                                I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-primary" name="submit" style="width: 100%;">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>

            <div class="map-section">
                <h3><i class="fas fa-map"></i> Find Us Here</h3>
                <div class="map-container">
                    <div class="map-placeholder">
                        <i class="fas fa-map-marked-alt"></i>
                        <p>📍 GramSeva Head Office, Lucknow, Uttar Pradesh</p>
                        <p style="font-size: 0.8rem;">Interactive map would load here</p>
                        <a href="https://maps.google.com/?q=Lucknow+Uttar+Pradesh" target="_blank" class="btn-outline-light" style="display: inline-block; margin-top: 1rem;">View on Google Maps →</a>
                    </div>
                </div>
            </div>

            <div class="faq-section">
                <h2><i class="fas fa-question-circle"></i> Frequently Asked Questions</h2>
                <div class="faq-grid">
                    <div class="faq-item">
                        <div class="faq-question">How do I find services near me? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">You can use the search bar on the homepage or go to the Services page. Enter your village name or service type, and our platform will show you relevant service providers in your area.</div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">Is GramSeva free to use? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">Yes! GramSeva is completely free for users. You can search, browse, and contact service providers without any charges. Service providers pay a nominal fee for verified listings.</div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">How do I file a complaint about a service? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">You can file a complaint through our Grievance page. Simply go to the "Grievance" section in the navigation menu, fill out the complaint form with details about the issue, and our team will investigate and resolve it within 7-10 business days.</div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">How can I become a service provider? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">To become a registered service provider on GramSeva, please contact our partnership team at partnership@gramseva.com or call our helpline. We'll guide you through the verification process and listing creation.</div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">What areas do you currently cover? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">Currently, GramSeva operates in over 500 villages across Uttar Pradesh, Bihar, and Madhya Pradesh. We're expanding rapidly and plan to cover 2000+ villages by the end of this year.</div>
                    </div>
                    
                    <div class="faq-item">
                        <div class="faq-question">How do I reset my password? <i class="fas fa-chevron-down"></i></div>
                        <div class="faq-answer">On the login page, click on "Forgot Password". Enter your registered mobile number or email, and you'll receive an OTP to reset your password. If you need assistance, contact our support team.</div>
                    </div>
                </div>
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
        // FAQ Accordion
        document.querySelectorAll('.faq-item').forEach(item => {
            item.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });
        
        // Client-side validation
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            let isValid = true;
            
            // Clear previous errors
            document.querySelectorAll('.error-message').forEach(el => el.textContent = '');
            document.querySelectorAll('input, select, textarea').forEach(el => el.classList.remove('error'));
            
            // Validate name
            const name = document.getElementById('fullname').value.trim();
            if(!name) {
                document.getElementById('nameError').textContent = 'Please enter your full name';
                document.getElementById('fullname').classList.add('error');
                isValid = false;
            } else if(name.length < 3) {
                document.getElementById('nameError').textContent = 'Name must be at least 3 characters';
                document.getElementById('fullname').classList.add('error');
                isValid = false;
            }
            
            // Validate mobile
            const mobile = document.getElementById('mobile').value.trim();
            if(!mobile) {
                document.getElementById('mobileError').textContent = 'Mobile number is required';
                document.getElementById('mobile').classList.add('error');
                isValid = false;
            } else if(!/^[0-9]{10}$/.test(mobile)) {
                document.getElementById('mobileError').textContent = 'Please enter a valid 10-digit mobile number';
                document.getElementById('mobile').classList.add('error');
                isValid = false;
            }
            
            // Validate email
            const email = document.getElementById('email').value.trim();
            if(email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                document.getElementById('emailError').textContent = 'Please enter a valid email address';
                document.getElementById('email').classList.add('error');
                isValid = false;
            }
            
            // Validate subject
            const subject = document.getElementById('subject').value;
            if(!subject) {
                document.getElementById('subjectError').textContent = 'Please select a subject';
                document.getElementById('subject').classList.add('error');
                isValid = false;
            }
            
            // Validate message
            const message = document.getElementById('message').value.trim();
            if(!message) {
                document.getElementById('messageError').textContent = 'Please enter your message';
                document.getElementById('message').classList.add('error');
                isValid = false;
            } else if(message.length < 10) {
                document.getElementById('messageError').textContent = 'Message must be at least 10 characters';
                document.getElementById('message').classList.add('error');
                isValid = false;
            }
            
            // Validate terms
            const agree = document.getElementById('agree_terms').checked;
            if(!agree) {
                alert('Please agree to the Terms of Service and Privacy Policy');
                isValid = false;
            }
            
            if(!isValid) {
                e.preventDefault();
            }
        });
    </script>
</body>
<html