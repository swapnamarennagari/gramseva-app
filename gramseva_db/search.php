<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Get filter parameters
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'default';

// Build the query
$sql = "SELECT * FROM services WHERE status = 'active'";
$params = [];

// Search filter
if (!empty($search_term)) {
    $sql .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ?)";
    $search_param = "%$search_term%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

// Category filter
if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

// Sorting
switch ($sort_by) {
    case 'rating':
        $sql .= " ORDER BY rating DESC, name ASC";
        break;
    case 'name':
        $sql .= " ORDER BY name ASC";
        break;
    default:
        $sql .= " ORDER BY rating DESC, reviews_count DESC";
        break;
}

// Execute query
$stmt = $db->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Search Services - GramSeva | Rural Service Hub</title>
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
            display: inline-block;
        }
        .btn-secondary:hover { background: #d35400; transform: translateY(-2px); }
        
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
        
        .search-header {
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            padding: 2.5rem 0;
            margin-bottom: 2rem;
        }
        .search-header h1 { font-size: 2rem; color: #1a4d1a; margin-bottom: 1.5rem; }
        
        .search-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            background: white;
            padding: 1.5rem;
            border-radius: 60px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .search-input {
            flex: 2;
            padding: 0.9rem 1.2rem;
            border: 1px solid #cde2bc;
            border-radius: 50px;
            font-size: 1rem;
            outline: none;
            transition: 0.2s;
        }
        .search-input:focus {
            border-color: #2c6e2f;
            box-shadow: 0 0 0 3px rgba(44,110,47,0.1);
        }
        .filter-select {
            flex: 1;
            padding: 0.9rem 1.2rem;
            border: 1px solid #cde2bc;
            border-radius: 50px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
            outline: none;
        }
        .filter-select:focus { border-color: #2c6e2f; }
        
        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin: 1.5rem 0;
        }
        .filter-tag {
            background: #eef5e9;
            padding: 0.4rem 1rem;
            border-radius: 30px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .filter-tag i { cursor: pointer; color: #e67e22; }
        .filter-tag i:hover { color: #d35400; }
        
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e0efcf;
        }
        .results-count { color: #4a6e4a; font-weight: 500; }
        .sort-select {
            padding: 0.5rem 1rem;
            border: 1px solid #cde2bc;
            border-radius: 30px;
            background: white;
            cursor: pointer;
        }
        
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.8rem;
            margin: 1.5rem 0;
        }
        .service-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 6px 14px rgba(0,0,0,0.05);
            transition: 0.3s;
            border: 1px solid #e0efcf;
            cursor: pointer;
        }
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        .service-img {
            height: 160px;
            background: linear-gradient(135deg, #cfe3c2, #b8d9a8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }
        .service-info { padding: 1.2rem; }
        .service-info h3 { font-size: 1.2rem; margin-bottom: 0.3rem; color: #1a4d1a; }
        .rating { color: #f4b942; margin: 0.3rem 0; font-size: 0.9rem; }
        .location { color: #6b8c6b; font-size: 0.85rem; margin: 0.3rem 0; }
        .location i { margin-right: 0.3rem; }
        .service-desc { font-size: 0.85rem; color: #4a6e4a; margin: 0.5rem 0; line-height: 1.4; }
        .badge {
            background: #eef5e9;
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 0.5rem;
        }
        
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 30px;
            margin: 2rem 0;
        }
        .no-results i { font-size: 4rem; color: #cde2bc; margin-bottom: 1rem; }
        .no-results h3 { color: #1a4d1a; margin-bottom: 0.5rem; }
        .no-results p { color: #6b8c6b; }
        
        @media (max-width: 768px) {
            .search-filters { flex-direction: column; border-radius: 30px; }
            .search-input, .filter-select, .search-filters button { width: 100%; }
            .service-grid { grid-template-columns: 1fr; }
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .results-header { flex-direction: column; gap: 1rem; align-items: flex-start; }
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
                <a href="search.php" style="font-weight:600; color:#e67e22;">Services</a>
                <a href="complaint.php">Grievance</a>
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
        <section class="search-header">
            <div class="container">
                <h1><i class="fas fa-search"></i> Find Services Near You</h1>
                <form method="GET" action="" class="search-filters">
                    <input type="text" name="search" id="searchInput" class="search-input" 
                           placeholder="🔍 Search by service name, keyword, or village..." 
                           value="<?php echo htmlspecialchars($search_term); ?>">
                    <select name="category" id="categoryFilter" class="filter-select">
                        <option value="">All Categories</option>
                        <option value="agriculture" <?php echo $category == 'agriculture' ? 'selected' : ''; ?>>🌾 Agriculture</option>
                        <option value="healthcare" <?php echo $category == 'healthcare' ? 'selected' : ''; ?>>🏥 Healthcare</option>
                        <option value="repair" <?php echo $category == 'repair' ? 'selected' : ''; ?>>🔧 Repair & Tools</option>
                        <option value="education" <?php echo $category == 'education' ? 'selected' : ''; ?>>📚 Education</option>
                        <option value="livestock" <?php echo $category == 'livestock' ? 'selected' : ''; ?>>🐄 Livestock Care</option>
                        <option value="shop" <?php echo $category == 'shop' ? 'selected' : ''; ?>>🛒 Local Shops</option>
                    </select>
                    <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
                    <button type="button" id="locationBtn" class="btn-secondary"><i class="fas fa-location-dot"></i> Near Me</button>
                    <a href="search.php" class="btn-outline-light"><i class="fas fa-undo"></i> Reset</a>
                </form>
            </div>
        </section>

        <div class="container">
            <!-- Active Filters Display -->
            <div class="active-filters">
                <?php if (!empty($search_term)): ?>
                    <div class="filter-tag">
                        <span>🔍 "<?php echo htmlspecialchars($search_term); ?>"</span>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>"><i class="fas fa-times"></i></a>
                    </div>
                <?php endif; ?>
                <?php if (!empty($category)): ?>
                    <?php
                    $category_names = [
                        'agriculture' => '🌾 Agriculture',
                        'healthcare' => '🏥 Healthcare',
                        'repair' => '🔧 Repair',
                        'education' => '📚 Education',
                        'livestock' => '🐄 Livestock',
                        'shop' => '🛒 Local Shops'
                    ];
                    ?>
                    <div class="filter-tag">
                        <span><?php echo $category_names[$category] ?? $category; ?></span>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => ''])); ?>"><i class="fas fa-times"></i></a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="results-header">
                <div class="results-count">
                    <?php 
                    $count = count($services);
                    if ($count == 0) echo 'No services found';
                    elseif ($count == 1) echo 'Found 1 service';
                    else echo "Found $count services";
                    ?>
                </div>
                <form method="GET" action="" style="display: inline;">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <select name="sort" class="sort-select" onchange="this.form.submit()">
                        <option value="default" <?php echo $sort_by == 'default' ? 'selected' : ''; ?>>Sort by: Default</option>
                        <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Sort by: Rating (High to Low)</option>
                        <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Sort by: Name (A-Z)</option>
                    </select>
                </form>
            </div>

            <?php if (empty($services)): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No services found</h3>
                    <p>Try adjusting your search or filter to find what you're looking for.</p>
                    <a href="search.php" class="btn-primary" style="margin-top: 1rem; display: inline-block;">Clear All Filters</a>
                </div>
            <?php else: ?>
                <div id="resultsGrid" class="service-grid">
                    <?php foreach ($services as $service): ?>
                        <div class="service-card" onclick="window.location.href='details.php?id=<?php echo $service['id']; ?>'">
                            <div class="service-img"><?php echo htmlspecialchars($service['image_icon'] ?? '🏪'); ?></div>
                            <div class="service-info">
                                <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                                <div class="rating">
                                    <?php 
                                    $rating = round($service['rating']);
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rating ? '⭐' : '☆';
                                    }
                                    ?> <?php echo number_format($service['rating'], 1); ?> (<?php echo $service['reviews_count']; ?> reviews)
                                </div>
                                <div class="location">
                                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($service['location']); ?>
                                </div>
                                <p class="service-desc">
                                    <?php echo htmlspecialchars(substr($service['description'], 0, 80)) . (strlen($service['description']) > 80 ? '...' : ''); ?>
                                </p>
                                <span class="badge"><?php echo ucfirst(htmlspecialchars($service['category'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
        // Location-based search
        document.getElementById('locationBtn').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        // Redirect to results with location coordinates
                        window.location.href = 'results.php?lat=' + position.coords.latitude + '&lng=' + position.coords.longitude;
                    },
                    function(error) {
                        alert('Unable to get your location. Please check location permissions.');
                        console.error(error);
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser');
            }
        });
    </script>
</body>
</html>