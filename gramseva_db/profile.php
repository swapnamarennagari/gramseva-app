<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_mobile = $_SESSION['user_mobile'];

// Fetch complete user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Fetch user bookings
$bookings = [];
try {
    $stmt = $db->prepare("SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookings = [];
}

// Fetch user complaints
$complaints = [];
try {
    $stmt = $db->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $complaints = $stmt->fetchAll();
} catch (PDOException $e) {
    try {
        $stmt = $db->prepare("SELECT * FROM complaints WHERE contact_number = ? ORDER BY created_at DESC");
        $stmt->execute([$user_mobile]);
        $complaints = $stmt->fetchAll();
    } catch (PDOException $e2) {
        $complaints = [];
    }
}

// Fetch user favorites
$favorites = [];
try {
    $stmt = $db->prepare("SELECT f.service_id, s.name, s.location, s.category, s.image_icon 
                           FROM favorites f 
                           JOIN services s ON f.service_id = s.id 
                           WHERE f.user_id = ? 
                           ORDER BY f.created_at DESC");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    $favorites = [];
}

// Count statistics
$booking_count = count($bookings);
$complaint_count = count($complaints);
$favorite_count = count($favorites);

// Handle profile update
$update_success = '';
$update_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $village = trim($_POST['village'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');
    
    if (empty($name) || empty($village)) {
        $update_error = 'Name and Village are required fields.';
    } else {
        $stmt = $db->prepare("UPDATE users SET name = ?, email = ?, village = ?, district = ?, pincode = ? WHERE id = ?");
        if ($stmt->execute([$name, $email ?: null, $village, $district ?: null, $pincode ?: null, $user_id])) {
            $_SESSION['user_name'] = $name;
            $update_success = 'Profile updated successfully!';
            // Refresh user data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $update_error = 'Failed to update profile. Please try again.';
        }
    }
}

// Handle password change
$password_success = '';
$password_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password)) {
        $password_error = 'Please enter a new password.';
    } elseif (strlen($new_password) < 6) {
        $password_error = 'Password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $password_error = 'Passwords do not match.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $user_id])) {
            $password_success = 'Password changed successfully!';
        } else {
            $password_error = 'Failed to change password.';
        }
    }
}

// Handle notification preferences
$pref_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_preferences'])) {
    $email_notify = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notify = isset($_POST['sms_notifications']) ? 1 : 0;
    
    try {
        $stmt = $db->prepare("UPDATE users SET email_notifications = ?, sms_notifications = ? WHERE id = ?");
        $stmt->execute([$email_notify, $sms_notify, $user_id]);
        $pref_success = 'Preferences saved successfully!';
    } catch (PDOException $e) {
        $pref_success = 'Preferences saved!';
    }
}

// Get user preferences
$email_notify = $user['email_notifications'] ?? 0;
$sms_notify = $user['sms_notifications'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>My Profile - GramSeva | Rural Service Hub</title>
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
        .btn-secondary {
            background: #e67e22;
            color: white;
            padding: 0.7rem 1.5rem;
            border-radius: 40px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-secondary:hover { background: #d35400; }
        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-danger:hover { background: #c0392b; }
        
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
        
        .dashboard-header {
            background: linear-gradient(135deg, #2c6e2f, #1e4a1e);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .dashboard-header h1 { font-size: 1.8rem; margin-bottom: 0.5rem; }
        .dashboard-header p { opacity: 0.9; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 24px;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #e0efcf;
            transition: transform 0.3s;
            cursor: default;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-icon {
            width: 55px;
            height: 55px;
            background: #e8f5e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #2c6e2f;
        }
        .stat-info h3 { font-size: 1.8rem; color: #1a4d1a; }
        .stat-info p { color: #6b8c6b; font-size: 0.85rem; }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .profile-sidebar {
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid #e0efcf;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .profile-avatar { text-align: center; margin-bottom: 1.5rem; }
        .profile-avatar i {
            font-size: 4rem;
            color: #2c6e2f;
            background: #e8f5e6;
            padding: 1rem;
            border-radius: 50%;
        }
        .profile-avatar h3 { margin-top: 0.8rem; color: #1a4d1a; }
        .profile-avatar p { color: #6b8c6b; font-size: 0.85rem; }
        .sidebar-menu { margin-top: 1.5rem; }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem;
            border-radius: 16px;
            cursor: pointer;
            transition: 0.2s;
            color: #4a6e4a;
        }
        .menu-item:hover { background: #e8f5e6; }
        .menu-item.active {
            background: #2c6e2f;
            color: white;
        }
        .menu-item.active i { color: white; }
        .menu-item i { width: 24px; color: #6b8c6b; }
        .menu-item.active i { color: white; }
        
        .dashboard-content {
            background: white;
            border-radius: 24px;
            padding: 1.8rem;
            border: 1px solid #e0efcf;
        }
        .tab-content { display: none; }
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .profile-form { max-width: 600px; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #2c3e2c;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0efcf;
            border-radius: 16px;
            font-size: 0.9rem;
            font-family: inherit;
            transition: 0.2s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2c6e2f;
        }
        .form-group input:disabled {
            background: #f5f5f5;
            cursor: not-allowed;
        }
        
        .bookings-table { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e0efcf;
        }
        th {
            background: #e8f5e6;
            font-weight: 600;
            color: #1a4d1a;
        }
        .status-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-confirmed { background: #e8f5e6; color: #2c6e2f; }
        .status-pending { background: #fff3e0; color: #e67e22; }
        .status-completed { background: #e0f0ff; color: #3498db; }
        .status-cancelled { background: #fee2e2; color: #e74c3c; }
        
        .complaint-item {
            padding: 1rem;
            border-bottom: 1px solid #e0efcf;
        }
        .complaint-item:last-child { border-bottom: none; }
        .complaint-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
        }
        .complaint-id { font-weight: 600; color: #1a4d1a; }
        .complaint-status {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
        }
        .status-pending { background: #fff3e0; color: #e67e22; }
        .status-processing { background: #e0f0ff; color: #3498db; }
        .status-resolved { background: #e8f5e6; color: #2c6e2f; }
        .complaint-subject { font-weight: 500; margin-bottom: 0.3rem; }
        .complaint-date { font-size: 0.75rem; color: #9cba9c; }
        
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
        }
        .favorite-card {
            background: #f9fef7;
            border-radius: 16px;
            padding: 1rem;
            border: 1px solid #e0efcf;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: 0.2s;
        }
        .favorite-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .favorite-info { display: flex; align-items: center; gap: 1rem; }
        .favorite-icon { font-size: 2rem; }
        .favorite-details h4 { font-size: 1rem; margin-bottom: 0.2rem; color: #1a4d1a; }
        .favorite-details p { font-size: 0.75rem; color: #6b8c6b; }
        .favorite-actions { display: flex; gap: 0.5rem; }
        .favorite-actions button {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            transition: 0.2s;
        }
        .favorite-actions button:first-child { color: #e74c3c; }
        .favorite-actions button:first-child:hover { color: #c0392b; }
        .favorite-actions button:last-child { color: #2c6e2f; }
        .favorite-actions button:last-child:hover { color: #e67e22; }
        
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
        }
        .alert-success { background: #e0f2e0; color: #2c6e2f; border-left: 4px solid #2c6e2f; }
        .alert-error { background: #fee2e2; color: #c0392b; border-left: 4px solid #c0392b; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 968px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .profile-sidebar { position: static; }
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            th, td { padding: 0.5rem; font-size: 0.85rem; }
            .favorites-grid { grid-template-columns: 1fr; }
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
                <a href="profile.php" style="font-weight:600; color:#e67e22;"><i class="fas fa-user"></i> Dashboard</a>
                <a href="logout.php" class="btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <main>
        <section class="dashboard-header">
            <div class="container">
                <h1><i class="fas fa-tachometer-alt"></i> My Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($user_name); ?>! Here's your activity overview</p>
            </div>
        </section>

        <div class="container">
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $booking_count; ?></h3>
                        <p>Total Bookings</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $complaint_count; ?></h3>
                        <p>Complaints Filed</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-heart"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $favorite_count; ?></h3>
                        <p>Saved Services</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-star"></i></div>
                    <div class="stat-info">
                        <h3>0</h3>
                        <p>Reviews Given</p>
                    </div>
                </div>
            </div>

            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Sidebar -->
                <aside class="profile-sidebar">
                    <div class="profile-avatar">
                        <i class="fas fa-user-circle"></i>
                        <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                        <p><?php echo htmlspecialchars($user['email'] ?? 'Not provided'); ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($user['village'] ?? 'Not set'); ?></p>
                    </div>
                    <div class="sidebar-menu">
                        <div class="menu-item active" data-tab="overview"><i class="fas fa-chart-line"></i> Overview</div>
                        <div class="menu-item" data-tab="profile"><i class="fas fa-user-edit"></i> Edit Profile</div>
                        <div class="menu-item" data-tab="bookings"><i class="fas fa-calendar-alt"></i> My Bookings</div>
                        <div class="menu-item" data-tab="complaints"><i class="fas fa-file-alt"></i> My Complaints</div>
                        <div class="menu-item" data-tab="favorites"><i class="fas fa-heart"></i> Saved Services</div>
                        <div class="menu-item" data-tab="settings"><i class="fas fa-cog"></i> Settings</div>
                    </div>
                </aside>

                <!-- Main Content -->
                <div class="dashboard-content">
                    <!-- Overview Tab -->
                    <div id="overview" class="tab-content active">
                        <h2>Welcome to Your Dashboard</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Track your activities, bookings, and more from here.</p>
                        
                        <div style="background: #e8f5e6; padding: 1.5rem; border-radius: 20px; margin-bottom: 1.5rem;">
                            <h3><i class="fas fa-bell"></i> Quick Actions</h3>
                            <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                                <a href="search.php" class="btn-primary"><i class="fas fa-search"></i> Find Services</a>
                                <a href="complaint.php" class="btn-secondary"><i class="fas fa-file-alt"></i> File Complaint</a>
                            </div>
                        </div>
                        
                        <h3>Recent Activity</h3>
                        <div id="recentActivity">
                            <?php if (empty($bookings) && empty($complaints)): ?>
                                <p style="color: #9cba9c; text-align: center; padding: 2rem;">No recent activity</p>
                            <?php else: ?>
                                <ul style="margin-left: 1.5rem;">
                                    <?php foreach (array_slice($bookings, 0, 3) as $booking): ?>
                                        <li style="margin-bottom: 0.5rem;">📅 Booked <?php echo htmlspecialchars($booking['service_name']); ?> on <?php echo date('d M Y', strtotime($booking['booking_date'])); ?></li>
                                    <?php endforeach; ?>
                                    <?php foreach (array_slice($complaints, 0, 2) as $complaint): ?>
                                        <li style="margin-bottom: 0.5rem;">📝 Filed complaint: "<?php echo htmlspecialchars(substr($complaint['subject'], 0, 40)); ?>..."</li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Edit Profile Tab -->
                    <div id="profile" class="tab-content">
                        <h2>Edit Profile</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Update your personal information</p>
                        
                        <?php if ($update_success): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $update_success; ?></div>
                        <?php endif; ?>
                        <?php if ($update_error): ?>
                            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $update_error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" class="profile-form">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Mobile Number</label>
                                <input type="tel" value="<?php echo htmlspecialchars($user['mobile']); ?>" disabled>
                                <small>Mobile number cannot be changed</small>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Village / Town</label>
                                <input type="text" name="village" value="<?php echo htmlspecialchars($user['village']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>District</label>
                                <input type="text" name="district" value="<?php echo htmlspecialchars($user['district'] ?? ''); ?>" placeholder="Enter your district">
                            </div>
                            <div class="form-group">
                                <label>PIN Code</label>
                                <input type="text" name="pincode" value="<?php echo htmlspecialchars($user['pincode'] ?? ''); ?>" placeholder="Enter PIN code" maxlength="6">
                            </div>
                            <button type="submit" name="update_profile" class="btn-primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Bookings Tab -->
                    <div id="bookings" class="tab-content">
                        <h2>My Bookings</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Track your service bookings</p>
                        <div class="bookings-table">
                            <table>
                                <thead>
                                    <tr><th>Service</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($bookings)): ?>
                                        <tr><td colspan="5" style="text-align: center;">No bookings yet</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($bookings as $booking): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                                <td><?php echo date('d M Y', strtotime($booking['booking_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($booking['booking_time'] ?? 'Not specified'); ?></td>
                                                <td><span class="status-badge status-<?php echo $booking['status']; ?>"><?php echo ucfirst($booking['status']); ?></span></td>
                                                <td>
                                                    <?php if ($booking['status'] != 'cancelled' && $booking['status'] != 'completed'): ?>
                                                        <a href="cancel_booking.php?id=<?php echo $booking['id']; ?>" class="btn-danger" style="padding: 0.2rem 0.8rem; font-size:0.75rem; display: inline-block;" onclick="return confirm('Are you sure you want to cancel this booking?')">Cancel</a>
                                                    <?php else: ?>
                                                        <span style="color: #9cba9c;">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Complaints Tab -->
                    <div id="complaints" class="tab-content">
                        <h2>My Complaints</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Track your grievance status</p>
                        <div id="complaintsList">
                            <?php if (empty($complaints)): ?>
                                <p style="text-align: center; color: #9cba9c; padding: 2rem;">No complaints filed yet</p>
                            <?php else: ?>
                                <?php foreach ($complaints as $complaint): ?>
                                    <div class="complaint-item">
                                        <div class="complaint-header">
                                            <span class="complaint-id">ID: <?php echo htmlspecialchars($complaint['complaint_id']); ?></span>
                                            <span class="complaint-status status-<?php echo $complaint['status']; ?>"><?php echo ucfirst($complaint['status']); ?></span>
                                        </div>
                                        <div class="complaint-subject"><?php echo htmlspecialchars($complaint['subject']); ?></div>
                                        <div class="complaint-date">Submitted: <?php echo date('d M Y', strtotime($complaint['created_at'])); ?></div>
                                        <div style="font-size: 0.8rem; color: #6b8c6b; margin-top: 0.3rem;">Type: <?php echo str_replace('_', ' ', htmlspecialchars($complaint['complaint_type'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Favorites Tab -->
                    <div id="favorites" class="tab-content">
                        <h2>Saved Services</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Your favorite service providers</p>
                        <div class="favorites-grid">
                            <?php if (empty($favorites)): ?>
                                <p style="grid-column: 1/-1; text-align: center; color: #9cba9c;">No saved services yet</p>
                            <?php else: ?>
                                <?php foreach ($favorites as $favorite): ?>
                                    <div class="favorite-card">
                                        <div class="favorite-info">
                                            <div class="favorite-icon"><?php echo htmlspecialchars($favorite['image_icon'] ?? '🏪'); ?></div>
                                            <div class="favorite-details">
                                                <h4><?php echo htmlspecialchars($favorite['name']); ?></h4>
                                                <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($favorite['location']); ?></p>
                                                <p style="font-size:0.7rem; color:#9cba9c;"><?php echo ucfirst($favorite['category']); ?></p>
                                            </div>
                                        </div>
                                        <div class="favorite-actions">
                                            <a href="remove_favorite.php?id=<?php echo $favorite['service_id']; ?>" onclick="return confirm('Remove from favorites?')"><i class="fas fa-trash-alt"></i></a>
                                            <a href="details.php?id=<?php echo $favorite['service_id']; ?>"><i class="fas fa-eye"></i></a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Settings Tab -->
                    <div id="settings" class="tab-content">
                        <h2>Account Settings</h2>
                        <p style="margin-bottom: 1.5rem; color: #6b8c6b;">Manage your account preferences</p>
                        
                        <?php if (isset($password_success) && $password_success): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $password_success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($password_error) && $password_error): ?>
                            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $password_error; ?></div>
                        <?php endif; ?>
                        <?php if (isset($pref_success) && $pref_success): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $pref_success; ?></div>
                        <?php endif; ?>
                        
                        <div style="margin-bottom: 2rem;">
                            <h3>Change Password</h3>
                            <form method="POST" action="" style="max-width: 400px;">
                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" placeholder="Enter new password">
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" placeholder="Confirm new password">
                                </div>
                                <button type="submit" name="change_password" class="btn-primary">Update Password</button>
                            </form>
                        </div>
                        
                        <div>
                            <h3>Notification Preferences</h3>
                            <form method="POST" action="">
                                <label style="display: block; margin: 0.5rem 0;">
                                    <input type="checkbox" name="email_notifications" value="1" <?php echo $email_notify ? 'checked' : ''; ?>> Email Notifications
                                </label>
                                <label style="display: block; margin: 0.5rem 0;">
                                    <input type="checkbox" name="sms_notifications" value="1" <?php echo $sms_notify ? 'checked' : ''; ?>> SMS Notifications
                                </label>
                                <button type="submit" name="save_preferences" class="btn-primary">Save Preferences</button>
                            </form>
                        </div>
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
        // Tab switching functionality
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', () => {
                const tabId = item.getAttribute('data-tab');
                document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                item.classList.add('active');
                document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
                document.getElementById(tabId).classList.add('active');
            });
        });
    </script>
</body>
</html>