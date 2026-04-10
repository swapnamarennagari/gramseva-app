<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Fetch featured services from database
$stmt = $db->prepare("SELECT * FROM services WHERE status = 'active' ORDER BY rating DESC, reviews_count DESC LIMIT 6");
$stmt->execute();
$featured_services = $stmt->fetchAll();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>GramSeva | Rural Service Hub</title>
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
        
        .hero {
            padding: 3rem 0 2rem;
            text-align: center;
        }
        .hero h1 {
            font-size: 2.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #1f4f1f, #559e3e);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .search-bar {
            display: flex;
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            border-radius: 60px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.05);
            border: 1px solid #cde2bc;
        }
        .search-bar input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: none;
            background: transparent;
            font-size: 1rem;
            outline: none;
        }
        .search-bar button {
            background: #2c6e2f;
            border: none;
            border-radius: 60px;
            padding: 0 1.8rem;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        .category-card {
            background: white;
            padding: 1.5rem;
            text-align: center;
            border-radius: 28px;
            transition: 0.2s;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            border: 1px solid #e2f0d3;
            cursor: pointer;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        .category-card i {
            font-size: 2.2rem;
            color: #3c8c40;
            margin-bottom: 0.5rem;
        }
        .featured-services { margin: 2.5rem 0; }
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.8rem;
            margin-top: 1.5rem;
        }
        .service-card {
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 6px 14px rgba(0,0,0,0.05);
            transition: 0.2s;
            border: 1px solid #e0efcf;
            cursor: pointer;
        }
        .service-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(0,0,0,0.1);
        }
        .service-img {
            height: 160px;
            background: #cfe3c2;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #2b5e2a;
        }
        .service-info { padding: 1.2rem; }
        .rating { color: #f4b942; margin: 0.3rem 0; }
        .badge {
            background: #eef5e9;
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .hero h1 { font-size: 2rem; }
            .category-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-inner">
            <div class="logo"><i class="fas fa-tree"></i> GramSeva</div>
            <div class="nav-links">
                <a href="index.php" style="font-weight:600;">Home</a>
                <a href="about.php">About</a>
                <a href="search.php">Services</a>
                <a href="complaint.php">Grievance</a>
                <a href="contact.php">Contact</a>
                <?php if ($is_logged_in): ?>
                    <a href="profile.php" class="btn-outline-light"><i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?></a>
                    <a href="logout.php" class="btn-primary" style="padding:0.4rem 1rem;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-outline-light"><i class="fas fa-user"></i> Login</a>
                    <a href="register.php" class="btn-primary" style="padding:0.4rem 1rem;">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main>
        <div class="container hero">
            <h1>Essential rural services, <br> just a click away</h1>
            <p style="margin-top: 1rem; color: #2e4a2a;">Discover local agricultural experts, healthcare, repair shops, and more.</p>
            <div class="search-bar">
                <input type="text" id="homeSearchInput" placeholder="🔍 Search for services near you... (e.g., vet, plumber)">
                <button id="homeSearchBtn"><i class="fas fa-search"></i> Search</button>
            </div>
        </div>

        <div class="container">
            <h2 style="font-size:1.8rem;">Explore by category</h2>
            <div class="category-grid">
                <div class="category-card" data-cat="agriculture"><i class="fas fa-tractor"></i><h3>Agriculture</h3></div>
                <div class="category-card" data-cat="healthcare"><i class="fas fa-stethoscope"></i><h3>Healthcare</h3></div>
                <div class="category-card" data-cat="repair"><i class="fas fa-wrench"></i><h3>Repair & Tools</h3></div>
                <div class="category-card" data-cat="education"><i class="fas fa-chalkboard-user"></i><h3>Education</h3></div>
                <div class="category-card" data-cat="livestock"><i class="fas fa-paw"></i><h3>Livestock care</h3></div>
                <div class="category-card" data-cat="shop"><i class="fas fa-store"></i><h3>Local Shops</h3></div>
            </div>
        </div>

        <div class="container featured-services">
            <h2>🌟 Trusted local providers</h2>
            <div class="service-grid" id="featuredGrid">
                <?php foreach ($featured_services as $service): ?>
                    <div class="service-card" onclick="window.location.href='details.php?id=<?php echo $service['id']; ?>'">
                        <div class="service-img"><?php echo htmlspecialchars($service['image_icon'] ?? '🏪'); ?></div>
                        <div class="service-info">
                            <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                            <div class="rating">⭐ <?php echo number_format($service['rating'], 1); ?> · <?php echo htmlspecialchars($service['location']); ?></div>
                            <p style="font-size:0.85rem; color:#4b6b3b;"><?php echo htmlspecialchars(substr($service['description'], 0, 80)) . (strlen($service['description']) > 80 ? '...' : ''); ?></p>
                            <span class="badge"><?php echo ucfirst(htmlspecialchars($service['category'])); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div><h4>GramSeva</h4><p>Bridging rural communities with essential services.</p></div>
                <div><h4>Quick links</h4><p><a href="about.php" style="color:#c6e0b4;">About Us</a><br><a href="contact.php" style="color:#c6e0b4;">Support</a><br><a href="profile.php" style="color:#c6e0b4;">My Account</a></p></div>
                <div><h4>Legal</h4><p><a href="#" style="color:#c6e0b4;">Privacy</a><br><a href="#" style="color:#c6e0b4;">Terms</a></p></div>
            </div>
            <div class="footer-copyright">© 2025 GramSeva - Empowering rural India</div>
        </div>
    </footer>

    <script>
        // Search redirect
        document.getElementById("homeSearchBtn")?.addEventListener("click", () => {
            const query = document.getElementById("homeSearchInput").value.trim();
            if(query) {
                window.location.href = `results.php?q=${encodeURIComponent(query)}`;
            } else {
                alert("Please enter a service name or keyword");
            }
        });
        
        // Enter key search
        document.getElementById("homeSearchInput")?.addEventListener("keypress", (e) => {
            if(e.key === 'Enter') {
                const query = document.getElementById("homeSearchInput").value.trim();
                if(query) {
                    window.location.href = `results.php?q=${encodeURIComponent(query)}`;
                } else {
                    alert("Please enter a service name or keyword");
                }
            }
        });
        
        // Category cards redirect
        document.querySelectorAll(".category-card").forEach(card => {
            card.addEventListener("click", () => {
                const cat = card.getAttribute("data-cat");
                window.location.href = `search.php?category=${cat}`;
            });
        });
    </script>
</body>
</html>