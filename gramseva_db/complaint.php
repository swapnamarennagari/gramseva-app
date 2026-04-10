<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();
$error = '';
$success = '';
$complaint_id = '';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_data = null;

if ($is_logged_in) {
    $stmt = $db->prepare("SELECT name, mobile, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
}

// Fetch user's recent complaints from database
$user_complaints = [];
if ($is_logged_in) {
    $stmt = $db->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $user_complaints = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $complaint_type = $_POST['complaint_type'] ?? '';
    $provider_name = trim($_POST['provider_name'] ?? '');
    $priority = $_POST['priority'] ?? 'medium';
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $agree_terms = isset($_POST['agree_terms']);
    
    // Handle file upload
    $attachment_path = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['attachment']['type'], $allowed_types) && $_FILES['attachment']['size'] <= $max_size) {
            $upload_dir = '../uploads/complaints/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['attachment']['name']);
            $attachment_path = 'uploads/complaints/' . $file_name;
            move_uploaded_file($_FILES['attachment']['tmp_name'], '../' . $attachment_path);
        }
    }
    
    // Validation
    $errors = [];
    
    if (empty($complaint_type)) {
        $errors['complaint_type'] = 'Please select complaint type';
    }
    
    if (empty($subject)) {
        $errors['subject'] = 'Subject is required';
    } elseif (strlen($subject) < 5) {
        $errors['subject'] = 'Subject must be at least 5 characters';
    }
    
    if (empty($description)) {
        $errors['description'] = 'Description is required';
    } elseif (strlen($description) < 10) {
        $errors['description'] = 'Please provide more details (minimum 10 characters)';
    }
    
    if (empty($contact_number)) {
        $errors['contact_number'] = 'Contact number is required';
    } elseif (!preg_match('/^[0-9]{10}$/', $contact_number)) {
        $errors['contact_number'] = 'Please enter a valid 10-digit mobile number';
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (!$agree_terms) {
        $errors['terms'] = 'Please confirm that the information is accurate';
    }
    
    if (empty($errors)) {
        // Generate unique complaint ID
        $complaint_id = 'GRM' . strtoupper(uniqid());
        $user_id = $is_logged_in ? $_SESSION['user_id'] : null;
        
        $stmt = $db->prepare("INSERT INTO complaints (user_id, complaint_type, subject, description, provider_name, priority, contact_number, email, attachment_path, complaint_id, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        
        if ($stmt->execute([$user_id, $complaint_type, $subject, $description, $provider_name, $priority, $contact_number, $email ?: null, $attachment_path, $complaint_id])) {
            $success = true;
            // Clear form data
            $_POST = array();
            // Refresh complaints list
            if ($is_logged_in) {
                $stmt = $db->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                $stmt->execute([$_SESSION['user_id']]);
                $user_complaints = $stmt->fetchAll();
            }
        } else {
            $error = 'Failed to submit complaint. Please try again.';
        }
    } else {
        $error = 'Please fix the errors below.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>File a Complaint - GramSeva | Rural Service Hub</title>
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
        
        .complaint-hero {
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            padding: 2.5rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        .complaint-hero h1 { font-size: 2rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .complaint-hero p { color: #4a6e4a; font-size: 1rem; }
        
        .complaint-container {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .info-sidebar {
            background: white;
            border-radius: 24px;
            padding: 1.8rem;
            border: 1px solid #e0efcf;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .info-sidebar h3 {
            font-size: 1.3rem;
            color: #1a4d1a;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .info-sidebar h3 i { color: #e67e22; }
        .info-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.2rem;
            padding: 0.8rem;
            background: #f9fef7;
            border-radius: 16px;
        }
        .info-icon {
            width: 40px;
            height: 40px;
            background: #e8f5e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2c6e2f;
            font-size: 1.2rem;
        }
        .info-text h4 { font-size: 0.9rem; color: #6b8c6b; margin-bottom: 0.2rem; }
        .info-text p { font-size: 0.9rem; color: #1a4d1a; font-weight: 500; }
        
        .tracking-status {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #e0efcf;
        }
        .tracking-status h4 { margin-bottom: 0.8rem; color: #1a4d1a; }
        .status-steps { display: flex; flex-direction: column; gap: 0.8rem; }
        .step {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-size: 0.85rem;
            color: #9cba9c;
        }
        .step.active { color: #2c6e2f; }
        .step.completed { color: #e67e22; }
        .step-dot {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e0efcf;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        .step.active .step-dot { background: #2c6e2f; color: white; }
        .step.completed .step-dot { background: #e67e22; color: white; }
        
        .complaint-form-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            border: 1px solid #e0efcf;
        }
        .complaint-form-card h2 { font-size: 1.5rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .form-subtitle { color: #6b8c6b; margin-bottom: 1.5rem; font-size: 0.9rem; }
        
        .form-group { margin-bottom: 1.5rem; }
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
            padding: 0.8rem 1rem;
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
            box-shadow: 0 0 0 3px rgba(44,110,47,0.1);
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
        
        .file-upload {
            border: 2px dashed #cde2bc;
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9fef7;
        }
        .file-upload:hover { border-color: #2c6e2f; background: #f0f7ed; }
        .file-upload i { font-size: 2rem; color: #9cba9c; margin-bottom: 0.5rem; }
        .file-upload p { font-size: 0.85rem; color: #6b8c6b; }
        .file-upload input { display: none; }
        .file-list { margin-top: 0.5rem; font-size: 0.8rem; color: #2c6e2f; }
        
        .priority-options {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .priority-option {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            border: 2px solid #e0efcf;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.3s;
            background: #fefefe;
        }
        .priority-option.selected { border-color: #2c6e2f; background: #e8f5e6; }
        .priority-option.high.selected { border-color: #e74c3c; background: #fee2e2; }
        .priority-option.medium.selected { border-color: #e67e22; background: #fff3e0; }
        .priority-option.low.selected { border-color: #2c6e2f; background: #e8f5e6; }
        .priority-label { font-weight: 600; margin-bottom: 0.2rem; }
        .priority-desc { font-size: 0.7rem; color: #6b8c6b; }
        
        .recent-complaints {
            margin-top: 2rem;
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid #e0efcf;
        }
        .recent-complaints h3 { font-size: 1.2rem; color: #1a4d1a; margin-bottom: 1rem; }
        .complaint-list {
            max-height: 300px;
            overflow-y: auto;
        }
        .complaint-item {
            padding: 1rem;
            border-bottom: 1px solid #e0efcf;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .complaint-item:last-child { border-bottom: none; }
        .complaint-info h4 { font-size: 0.9rem; margin-bottom: 0.2rem; }
        .complaint-info p { font-size: 0.75rem; color: #6b8c6b; }
        .complaint-status {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .status-pending { background: #fff3e0; color: #e67e22; }
        .status-resolved { background: #e8f5e6; color: #2c6e2f; }
        .status-processing { background: #e0f0ff; color: #3498db; }
        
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
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white;
            max-width: 400px;
            width: 90%;
            padding: 2rem;
            border-radius: 24px;
            text-align: center;
            animation: modalSlideIn 0.3s ease;
        }
        @keyframes modalSlideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-content i { font-size: 3rem; color: #2c6e2f; margin-bottom: 1rem; }
        .modal-content h3 { margin-bottom: 0.5rem; }
        .modal-content p { color: #6b8c6b; margin-bottom: 1.5rem; }
        .modal-buttons { display: flex; gap: 1rem; justify-content: center; }
        
        @media (max-width: 968px) {
            .complaint-container { grid-template-columns: 1fr; }
            .info-sidebar { position: static; }
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .priority-options { flex-direction: column; }
            .complaint-form-card { padding: 1.5rem; }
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
                <a href="complaint.php" style="font-weight:600; color:#e67e22;">Grievance</a>
                <a href="contact.php">Contact</a>
                <?php if ($is_logged_in): ?>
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
        <section class="complaint-hero">
            <div class="container">
                <h1><i class="fas fa-file-alt"></i> File a Grievance</h1>
                <p>We take every complaint seriously and ensure timely resolution</p>
            </div>
        </section>

        <div class="container">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <div class="complaint-container">
                <aside class="info-sidebar">
                    <h3><i class="fas fa-info-circle"></i> Grievance Guide</h3>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-clock"></i></div>
                        <div class="info-text">
                            <h4>Response Time</h4>
                            <p>Within 48 hours</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="info-text">
                            <h4>Resolution Time</h4>
                            <p>7-10 business days</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="info-text">
                            <h4>Emergency Helpline</h4>
                            <p>1800-123-4567</p>
                        </div>
                    </div>
                    
                    <div class="tracking-status">
                        <h4><i class="fas fa-chart-line"></i> Complaint Status</h4>
                        <div class="status-steps">
                            <div class="step completed"><div class="step-dot"><i class="fas fa-check"></i></div><span>Submitted</span></div>
                            <div class="step active"><div class="step-dot">2</div><span>Under Review</span></div>
                            <div class="step"><div class="step-dot">3</div><span>Processing</span></div>
                            <div class="step"><div class="step-dot">4</div><span>Resolved</span></div>
                        </div>
                    </div>
                </aside>

                <div class="complaint-form-card">
                    <h2>Submit Your Complaint</h2>
                    <p class="form-subtitle">Please provide detailed information for faster resolution</p>
                    
                    <form method="POST" action="" enctype="multipart/form-data" id="complaintForm">
                        <div class="form-group">
                            <label>Complaint Type <span class="required">*</span></label>
                            <select name="complaint_type" id="complaintType" required>
                                <option value="">Select complaint type</option>
                                <option value="poor_service" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'poor_service') ? 'selected' : ''; ?>>Poor Service Quality</option>
                                <option value="overcharging" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'overcharging') ? 'selected' : ''; ?>>Overcharging / Price Issue</option>
                                <option value="misbehavior" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'misbehavior') ? 'selected' : ''; ?>>Misbehavior by Provider</option>
                                <option value="delay" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'delay') ? 'selected' : ''; ?>>Delay in Service</option>
                                <option value="fraud" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'fraud') ? 'selected' : ''; ?>>Fraud / Cheating</option>
                                <option value="safety" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'safety') ? 'selected' : ''; ?>>Safety Concern</option>
                                <option value="other" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <span class="error-message" id="typeError"><?php echo isset($errors['complaint_type']) ? htmlspecialchars($errors['complaint_type']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Service Provider Name</label>
                            <input type="text" name="provider_name" id="providerName" placeholder="e.g., Shree Agri Clinic (optional)" value="<?php echo isset($_POST['provider_name']) ? htmlspecialchars($_POST['provider_name']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Priority Level <span class="required">*</span></label>
                            <div class="priority-options" id="priorityOptions">
                                <div class="priority-option low <?php echo (!isset($_POST['priority']) || $_POST['priority'] == 'low') ? 'selected' : ''; ?>" data-priority="low">
                                    <div class="priority-label">🟢 Low</div>
                                    <div class="priority-desc">Suggestion / Feedback</div>
                                </div>
                                <div class="priority-option medium <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'medium') ? 'selected' : ''; ?>" data-priority="medium">
                                    <div class="priority-label">🟡 Medium</div>
                                    <div class="priority-desc">Minor issue / Delay</div>
                                </div>
                                <div class="priority-option high <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>" data-priority="high">
                                    <div class="priority-label">🔴 High</div>
                                    <div class="priority-desc">Urgent / Financial loss</div>
                                </div>
                            </div>
                            <input type="hidden" name="priority" id="priority" value="<?php echo isset($_POST['priority']) ? htmlspecialchars($_POST['priority']) : 'medium'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Subject <span class="required">*</span></label>
                            <input type="text" name="subject" id="subject" placeholder="Brief subject line" value="<?php echo isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : ''; ?>" required>
                            <span class="error-message" id="subjectError"><?php echo isset($errors['subject']) ? htmlspecialchars($errors['subject']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Description <span class="required">*</span></label>
                            <textarea name="description" id="description" rows="5" placeholder="Please provide detailed information about your complaint..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            <span class="error-message" id="descError"><?php echo isset($errors['description']) ? htmlspecialchars($errors['description']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Your Contact Number <span class="required">*</span></label>
                            <input type="tel" name="contact_number" id="contactNumber" placeholder="10-digit mobile number" value="<?php echo isset($_POST['contact_number']) ? htmlspecialchars($_POST['contact_number']) : ($user_data['mobile'] ?? ''); ?>" required>
                            <span class="error-message" id="contactError"><?php echo isset($errors['contact_number']) ? htmlspecialchars($errors['contact_number']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Alternative Email (Optional)</label>
                            <input type="email" name="email" id="email" placeholder="your@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ($user_data['email'] ?? ''); ?>">
                            <span class="error-message" id="emailError"><?php echo isset($errors['email']) ? htmlspecialchars($errors['email']) : ''; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Upload Supporting Documents (Optional)</label>
                            <div class="file-upload" id="fileUpload">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload images or documents</p>
                                <p style="font-size: 0.7rem;">Max 5MB (JPG, PNG, PDF)</p>
                                <input type="file" name="attachment" id="fileInput" accept="image/*,.pdf">
                            </div>
                            <div id="fileList" class="file-list"></div>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="agree_terms" id="agreeTerms" <?php echo isset($_POST['agree_terms']) ? 'checked' : ''; ?> required>
                                I confirm that the information provided is true and accurate to the best of my knowledge.
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-primary" id="submitBtn" style="width: 100%;">
                            <i class="fas fa-paper-plane"></i> Submit Complaint
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="recent-complaints">
                <h3><i class="fas fa-history"></i> Your Recent Complaints</h3>
                <div id="complaintList" class="complaint-list">
                    <?php if (empty($user_complaints)): ?>
                        <p style="text-align: center; color: #9cba9c; padding: 2rem;">No complaints submitted yet</p>
                    <?php else: ?>
                        <?php foreach ($user_complaints as $complaint): ?>
                            <div class="complaint-item">
                                <div class="complaint-info">
                                    <h4><?php echo htmlspecialchars(substr($complaint['subject'], 0, 50)) . (strlen($complaint['subject']) > 50 ? '...' : ''); ?></h4>
                                    <p><i class="fas fa-tag"></i> <?php echo str_replace('_', ' ', htmlspecialchars($complaint['complaint_type'])); ?> | ID: <?php echo htmlspecialchars($complaint['complaint_id']); ?></p>
                                    <p><i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($complaint['created_at'])); ?></p>
                                </div>
                                <span class="complaint-status status-<?php echo $complaint['status']; ?>">
                                    <?php echo ucfirst($complaint['status']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Success Modal -->
    <div id="successModal" class="modal <?php echo $success ? 'active' : ''; ?>">
        <div class="modal-content">
            <i class="fas fa-check-circle"></i>
            <h3>Complaint Submitted Successfully!</h3>
            <p>Your complaint has been registered.</p>
            <p><strong>Complaint ID: <?php echo htmlspecialchars($complaint_id); ?></strong></p>
            <p>We will get back to you within 48 hours.</p>
            <div class="modal-buttons">
                <button class="btn-primary" onclick="closeModal()">OK</button>
            </div>
        </div>
    </div>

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
        // Priority selection
        let selectedPriority = document.getElementById('priority').value;
        document.querySelectorAll('.priority-option').forEach(option => {
            option.addEventListener('click', () => {
                document.querySelectorAll('.priority-option').forEach(opt => opt.classList.remove('selected'));
                option.classList.add('selected');
                selectedPriority = option.dataset.priority;
                document.getElementById('priority').value = selectedPriority;
            });
        });
        
        // File upload handling
        const fileUpload = document.getElementById('fileUpload');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        
        if (fileUpload) {
            fileUpload.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    const file = e.target.files[0];
                    fileList.innerHTML = `<div><i class="fas fa-file"></i> ${file.name} (${(file.size/1024).toFixed(1)} KB)</div>`;
                } else {
                    fileList.innerHTML = '';
                }
            });
        }
        
        function closeModal() {
            document.getElementById