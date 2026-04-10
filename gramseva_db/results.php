<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Get search query from URL
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Pagination variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 6;
$offset = ($page - 1) * $limit;

// Filter variables
$selected_categories = isset($_GET['categories']) ? (array)$_GET['categories'] : [];
$min_rating = isset($_GET['min_rating']) ? (int)$_GET['min_rating'] : 0;
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 0;
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

// Build the query
$sql = "SELECT * FROM services WHERE status = 'active'";
$count_sql = "SELECT COUNT(*) as total FROM services WHERE status = 'active'";
$params = [];

// Search filter
if (!empty($search_query)) {
    $sql .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ?)";
    $count_sql .= " AND (name LIKE ? OR description LIKE ? OR location LIKE ?)";
    $search_param = "%$search_query%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

// Category filter
if (!empty($selected_categories)) {
    $placeholders = implode(',', array_fill(0, count($selected_categories), '?'));
    $sql .= " AND category IN ($placeholders)";
    $count_sql .= " AND category IN ($placeholders)";
    $params = array_merge($params, $selected_categories);
}

// Rating filter
if ($min_rating > 0) {
    $sql .= " AND rating >= ?";
    $count_sql .= " AND rating >= ?";
    $params[] = $min_rating;
}

// Price filter
if ($min_price > 0) {
    $sql .= " AND CAST(SUBSTRING_INDEX(price_range, '-', 1) AS UNSIGNED) >= ?";
    $count_sql .= " AND CAST(SUBSTRING_INDEX(price_range, '-', 1) AS UNSIGNED) >= ?";
    $params[] = $min_price;
}
if ($max_price > 0) {
    $sql .= " AND CAST(SUBSTRING_INDEX(price_range, '-', -1) AS UNSIGNED) <= ?";
    $count_sql .= " AND CAST(SUBSTRING_INDEX(price_range, '-', -1) AS UNSIGNED) <= ?";
    $params[] = $max_price;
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

// Add pagination
$sql .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Execute count query
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute(array_slice($params, 0, count($params) - 2));
$total_results = $count_stmt->fetch()['total'];
$total_pages = ceil($total_results / $limit);

// Execute main query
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
    <title>Search Results - GramSeva | Rural Service Hub</title>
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
        
        .results-header {
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .results-header h1 { font-size: 1.8rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .results-header p { color: #4a6e4a; }
        .search-query {
            background: white;
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .results-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e0efcf;
        }
        .results-count { color: #4a6e4a; font-weight: 500; }
        .sort-controls { display: flex; gap: 0.5rem; align-items: center; }
        .sort-controls label { font-size: 0.85rem; color: #6b8c6b; }
        .sort-select {
            padding: 0.5rem 1rem;
            border: 1px solid #cde2bc;
            border-radius: 30px;
            background: white;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .view-toggle { display: flex; gap: 0.5rem; }
        .view-btn {
            padding: 0.5rem;
            border: 1px solid #cde2bc;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
        }
        .view-btn.active { background: #2c6e2f; color: white; border-color: #2c6e2f; }
        
        .results-layout {
            display: flex;
            gap: 2rem;
            margin: 1rem 0;
        }
        
        .filter-sidebar {
            width: 280px;
            flex-shrink: 0;
            background: white;
            border-radius: 24px;
            padding: 1.5rem;
            border: 1px solid #e0efcf;
            height: fit-content;
            position: sticky;
            top: 100px;
        }
        .filter-section {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e0efcf;
        }
        .filter-section h3 { font-size: 1rem; margin-bottom: 0.8rem; color: #1a4d1a; }
        .filter-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            font-size: 0.85rem;
            color: #4a6e4a;
        }
        .filter-option input { cursor: pointer; }
        
        .price-range { display: flex; gap: 0.5rem; }
        .price-range input {
            width: 100px;
            padding: 0.4rem;
            border: 1px solid #cde2bc;
            border-radius: 8px;
        }
        .apply-filter-btn { width: 100%; margin-top: 0.5rem; }
        
        .results-content { flex: 1; }
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .service-grid.list-view { grid-template-columns: 1fr; }
        .service-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: 0.3s;
            border: 1px solid #e0efcf;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }
        .service-card:hover { transform: translateY(-4px); box-shadow: 0 12px 24px rgba(0,0,0,0.1); }
        .list-view .service-card { flex-direction: row; }
        .list-view .service-img { width: 120px; height: 120px; flex-shrink: 0; }
        .list-view .service-info { flex: 1; }
        .service-img {
            height: 160px;
            background: linear-gradient(135deg, #cfe3c2, #b8d9a8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
        }
        .service-info { padding: 1.2rem; }
        .service-info h3 { font-size: 1.1rem; margin-bottom: 0.3rem; color: #1a4d1a; }
        .rating { color: #f4b942; margin: 0.3rem 0; font-size: 0.85rem; }
        .location { color: #6b8c6b; font-size: 0.8rem; margin: 0.3rem 0; }
        .location i { margin-right: 0.3rem; }
        .service-desc { font-size: 0.8rem; color: #4a6e4a; margin: 0.5rem 0; line-height: 1.4; }
        .badge {
            background: #eef5e9;
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 0.5rem;
        }
        .price-info { font-size: 0.8rem; color: #e67e22; font-weight: 600; margin-top: 0.3rem; }
        
        .no-results {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 24px;
        }
        .no-results i { font-size: 4rem; color: #cde2bc; margin-bottom: 1rem; }
        .no-results h3 { color: #1a4d1a; margin-bottom: 0.5rem; }
        .no-results p { color: #6b8c6b; }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .page-btn {
            padding: 0.5rem 1rem;
            border: 1px solid #cde2bc;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.2s;
            text-decoration: none;
            color: #1a2e1a;
        }
        .page-btn.active {
            background: #2c6e2f;
            color: white;
            border-color: #2c6e2f;
        }
        .page-btn:hover:not(.active) { background: #e8f5e6; }
        
        @media (max-width: 968px) {
            .results-layout { flex-direction: column; }
            .filter-sidebar { width: 100%; position: static; }
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .results-controls { flex-direction: column; align-items: flex-start; }
            .service-grid { grid-template-columns: 1fr; }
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
        <section class="results-header">
            <div class="container">
                <h1><i class="fas fa-search"></i> Search Results</h1>
                <p>Showing results for: <strong class="search-query"><?php echo htmlspecialchars($search_query ?: 'All services'); ?></strong></p>
            </div>
        </section>

        <div class="container">
            <div class="results-controls">
                <div class="results-count">Found <?php echo $total_results; ?> service(s)</div>
                <div class="sort-controls">
                    <label>Sort by:</label>
                    <form method="GET" id="sortForm" style="display: inline;">
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
                        <?php foreach ($selected_categories as $cat): ?>
                            <input type="hidden" name="categories[]" value="<?php echo htmlspecialchars($cat); ?>">
                        <?php endforeach; ?>
                        <?php if ($min_rating): ?>
                            <input type="hidden" name="min_rating" value="<?php echo $min_rating; ?>">
                        <?php endif; ?>
                        <?php if ($min_price): ?>
                            <input type="hidden" name="min_price" value="<?php echo $min_price; ?>">
                        <?php endif; ?>
                        <?php if ($max_price): ?>
                            <input type="hidden" name="max_price" value="<?php echo $max_price; ?>">
                        <?php endif; ?>
                        <select name="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="relevance" <?php echo $sort_by == 'relevance' ? 'selected' : ''; ?>>Relevance</option>
                            <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Rating (High to Low)</option>
                            <option value="name" <?php echo $sort_by == 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                        </select>
                    </form>
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid" title="Grid View"><i class="fas fa-th"></i></button>
                        <button class="view-btn" data-view="list" title="List View"><i class="fas fa-list"></i></button>
                    </div>
                </div>
            </div>

            <div class="results-layout">
                <aside class="filter-sidebar">
                    <div class="filter-section">
                        <h3><i class="fas fa-filter"></i> Filters</h3>
                    </div>
                    <form method="GET" id="filterForm">
                        <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
                        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                        
                        <div class="filter-section">
                            <h3>Categories</h3>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="agriculture" <?php echo in_array('agriculture', $selected_categories) ? 'checked' : ''; ?>> 🌾 Agriculture
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="healthcare" <?php echo in_array('healthcare', $selected_categories) ? 'checked' : ''; ?>> 🏥 Healthcare
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="repair" <?php echo in_array('repair', $selected_categories) ? 'checked' : ''; ?>> 🔧 Repair & Tools
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="education" <?php echo in_array('education', $selected_categories) ? 'checked' : ''; ?>> 📚 Education
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="livestock" <?php echo in_array('livestock', $selected_categories) ? 'checked' : ''; ?>> 🐄 Livestock Care
                            </label>
                            <label class="filter-option">
                                <input type="checkbox" name="categories[]" value="shop" <?php echo in_array('shop', $selected_categories) ? 'checked' : ''; ?>> 🛒 Local Shops
                            </label>
                        </div>
                        
                        <div class="filter-section">
                            <h3>Minimum Rating</h3>
                            <label class="filter-option">
                                <input type="checkbox" name="min_rating" value="4" <?php echo $min_rating == 4 ? 'checked' : ''; ?>> ⭐ 4.0 & above
                            </label>
                        </div>
                        
                        <div class="filter-section">
                            <h3>Price Range</h3>
                            <div class="price-range">
                                <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price ?: ''; ?>">
                                <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price ?: ''; ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-primary apply-filter-btn">Apply Filters</button>
                        <a href="results.php?q=<?php echo urlencode($search_query); ?>" class="btn-outline-light" style="margin-top: 0.5rem; width:100%; display: inline-block; text-align: center;">Clear All</a>
                    </form>
                </aside>

                <div class="results-content">
                    <?php if (empty($services)): ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h3>No services found</h3>
                            <p>Try adjusting your search or filters to find what you're looking for.</p>
                            <a href="results.php" class="btn-primary" style="margin-top: 1rem; display: inline-block;">Clear All Filters</a>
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
                                        <div class="location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($service['location']); ?></div>
                                        <p class="service-desc"><?php echo htmlspecialchars(substr($service['description'], 0, 100)) . (strlen($service['description']) > 100 ? '...' : ''); ?></p>
                                        <div class="price-info"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($service['price_range']); ?></div>
                                        <span class="badge"><?php echo ucfirst(htmlspecialchars($service['category'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?q=<?php echo urlencode($search_query); ?>&page=<?php echo $i; ?>&sort=<?php echo urlencode($sort_by); ?><?php echo !empty($selected_categories) ? '&categories[]=' . implode('&categories[]=', $selected_categories) : ''; ?><?php echo $min_rating ? '&min_rating=' . $min_rating : ''; ?><?php echo $min_price ? '&min_price=' . $min_price : ''; ?><?php echo $max_price ? '&max_price=' . $max_price : ''; ?>" 
                                       class="page-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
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
        // View toggle functionality
        let currentView = localStorage.getItem('resultsView') || 'grid';
        const grid = document.getElementById('resultsGrid');
        
        function setView(view) {
            currentView = view;
            localStorage.setItem('resultsView', view);
            if (grid) {
                grid.className = view === 'grid' ? 'service-grid' : 'service-grid list-view';
            }
            document.querySelectorAll('.view-btn').forEach(btn => {
                if (btn.dataset.view === view) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            });
        }
        
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                setView(btn.dataset.view);
            });
        });
        
        // Set initial view
        setView(currentView);
    </script>
</body>
</html>