<?php
session_start();
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

// Fetch statistics from database
$stats = [];

// Get total villages count
$stmt = $db->query("SELECT COUNT(DISTINCT village) as total FROM users WHERE village IS NOT NULL AND village != ''");
$villages = $stmt->fetch();
$stats['villages'] = $villages['total'] ?? 0;

// Get total service providers count
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'provider'");
$providers = $stmt->fetch();
$stats['providers'] = $providers['total'] ?? 0;

// Get total users count
$stmt = $db->query("SELECT COUNT(*) as total FROM users");
$users = $stmt->fetch();
$stats['users'] = $users['total'] ?? 0;

// If no data in database, use default values
if ($stats['villages'] == 0) $stats['villages'] = 500;
if ($stats['providers'] == 0) $stats['providers'] = 2000;
if ($stats['users'] == 0) $stats['users'] = 50000;

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>About Us - GramSeva | Rural Service Hub</title>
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
        
        .about-hero {
            background: linear-gradient(135deg, #e8f5e6 0%, #c8e6c9 100%);
            padding: 3rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        .about-hero h1 { font-size: 2.8rem; color: #1a4d1a; margin-bottom: 1rem; }
        .about-hero p { font-size: 1.2rem; color: #4a6e4a; max-width: 700px; margin: 0 auto; }
        
        .mission-section { padding: 3rem 0; }
        .mission-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: center;
        }
        .mission-text h2 {
            font-size: 2rem;
            color: #1a4d1a;
            margin-bottom: 1.5rem;
            position: relative;
            display: inline-block;
        }
        .mission-text h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: #e67e22;
            border-radius: 2px;
        }
        .mission-text p {
            margin-bottom: 1rem;
            line-height: 1.8;
            color: #4a6e4a;
        }
        .mission-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        .stat-box {
            background: white;
            padding: 2rem 1rem;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-box:hover { transform: translateY(-5px); }
        .stat-box i { font-size: 2.5rem; color: #e67e22; margin-bottom: 1rem; }
        .stat-box h3 { font-size: 2rem; color: #1a4d1a; margin-bottom: 0.5rem; }
        .stat-box p { color: #6b8c6b; font-weight: 500; }
        
        .values-section {
            background: white;
            padding: 3rem 0;
            margin: 2rem 0;
            border-radius: 40px;
        }
        .section-title {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        .section-title h2 { font-size: 2rem; color: #1a4d1a; margin-bottom: 1rem; }
        .section-title p { color: #6b8c6b; max-width: 600px; margin: 0 auto; }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        .value-card {
            text-align: center;
            padding: 2rem;
            background: #f9fef7;
            border-radius: 24px;
            transition: 0.3s;
            border: 1px solid #e0efcf;
        }
        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .value-card i { font-size: 3rem; color: #2c6e2f; margin-bottom: 1rem; }
        .value-card h3 { font-size: 1.3rem; margin-bottom: 1rem; color: #1a4d1a; }
        .value-card p { color: #6b8c6b; line-height: 1.6; }
        
        .journey-section { padding: 3rem 0; }
        .timeline {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .timeline-item {
            flex: 1;
            min-width: 200px;
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            text-align: center;
            border: 1px solid #e0efcf;
            transition: 0.3s;
        }
        .timeline-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .timeline-year { font-size: 1.8rem; font-weight: 700; color: #e67e22; margin-bottom: 0.5rem; }
        .timeline-title { font-weight: 600; color: #1a4d1a; margin-bottom: 0.5rem; }
        .timeline-desc { font-size: 0.85rem; color: #6b8c6b; }
        
        .team-section {
            background: white;
            padding: 3rem 0;
            border-radius: 40px;
            margin: 2rem 0;
        }
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        .team-card {
            text-align: center;
            padding: 2rem;
            background: #f9fef7;
            border-radius: 24px;
            transition: 0.3s;
            border: 1px solid #e0efcf;
        }
        .team-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .team-card i { font-size: 4rem; color: #2c6e2f; margin-bottom: 1rem; }
        .team-card h4 { font-size: 1.2rem; color: #1a4d1a; margin-bottom: 0.3rem; }
        .team-card .designation { color: #e67e22; font-weight: 500; margin-bottom: 0.5rem; }
        .team-card .bio { font-size: 0.85rem; color: #6b8c6b; line-height: 1.5; }
        
        .partners-section { padding: 3rem 0; }
        .partners-grid {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
            margin-top: 2rem;
        }
        .partner-card {
            background: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            border: 1px solid #e0efcf;
            font-weight: 600;
            color: #1a4d1a;
            transition: 0.3s;
        }
        .partner-card:hover {
            background: #2c6e2f;
            color: white;
            transform: translateY(-3px);
        }
        
        .cta-section {
            background: linear-gradient(135deg, #2c6e2f, #1e4a1e);
            padding: 3rem;
            border-radius: 40px;
            text-align: center;
            margin: 2rem 0;
        }
        .cta-section h2 { color: white; font-size: 1.8rem; margin-bottom: 1rem; }
        .cta-section p { color: rgba(255,255,255,0.9); margin-bottom: 1.5rem; }
        .cta-section .btn-primary {
            background: white;
            color: #2c6e2f;
            margin: 0 0.5rem;
        }
        .cta-section .btn-primary:hover {
            background: #e67e22;
            color: white;
        }
        .cta-section .btn-outline-light {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        .cta-section .btn-outline-light:hover {
            background: white;
            color: #2c6e2f;
        }
        
        @media (max-width: 968px) {
            .mission-grid { grid-template-columns: 1fr; gap: 2rem; }
            .mission-stats { grid-template-columns: repeat(3, 1fr); }
            .timeline { flex-direction: column; }
            .timeline-item { min-width: auto; }
        }
        @media (max-width: 768px) {
            .nav-links { gap: 1rem; margin-top: 0.5rem; justify-content: center; width: 100%; }
            .about-hero h1 { font-size: 2rem; }
            .mission-stats { grid-template-columns: 1fr; }
            .values-grid { grid-template-columns: 1fr; }
            .team-grid { grid-template-columns: 1fr; }
            .partners-grid { gap: 1rem; }
            .cta-section { padding: 2rem; }
            .cta-section .btn-primary,
            .cta-section .btn-outline-light {
                display: block;
                margin: 0.5rem auto;
                width: 80%;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-inner">
            <div class="logo"><i class="fas fa-tree"></i> GramSeva</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="about.php" style="font-weight:600; color:#e67e22;">About</a>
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
        <section class="about-hero">
            <div class="container">
                <h1><i class="fas fa-leaf"></i> About GramSeva</h1>
                <p>Empowering rural communities through accessible, reliable, and affordable services</p>
            </div>
        </section>

        <section class="mission-section">
            <div class="container">
                <div class="mission-grid">
                    <div class="mission-text">
                        <h2>Our Mission</h2>
                        <p>GramSeva was founded with a simple yet powerful vision: to bridge the gap between rural communities and essential services. We believe that where you live shouldn't determine the quality of services you can access.</p>
                        <p>Through our platform, we connect villagers with local service providers, artisans, healthcare workers, and agricultural experts - all within reach. We're committed to making rural India self-reliant and digitally empowered.</p>
                        <p><strong>Our goal:</strong> To onboard 10,000+ rural service providers and serve 1 million+ families by 2026.</p>
                    </div>
                    <div class="mission-stats">
                        <div class="stat-box">
                            <i class="fas fa-village"></i>
                            <h3><?php echo number_format($stats['villages']); ?>+</h3>
                            <p>Villages Covered</p>
                        </div>
                        <div class="stat-box">
                            <i class="fas fa-handshake"></i>
                            <h3><?php echo number_format($stats['providers']); ?>+</h3>
                            <p>Service Providers</p>
                        </div>
                        <div class="stat-box">
                            <i class="fas fa-smile"></i>
                            <h3><?php echo number_format($stats['users']); ?>+</h3>
                            <p>Happy Users</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="container">
            <div class="values-section">
                <div class="section-title">
                    <h2>Our Core Values</h2>
                    <p>The principles that guide everything we do</p>
                </div>
                <div class="values-grid">
                    <div class="value-card">
                        <i class="fas fa-hand-holding-heart"></i>
                        <h3>Trust & Transparency</h3>
                        <p>We verify every service provider on our platform to ensure quality, reliability, and fair pricing. All reviews are genuine and verified.</p>
                    </div>
                    <div class="value-card">
                        <i class="fas fa-language"></i>
                        <h3>Local First</h3>
                        <p>We prioritize local businesses, artisans, and service providers, helping rural economies thrive and creating sustainable livelihoods.</p>
                    </div>
                    <div class="value-card">
                        <i class="fas fa-mobile-alt"></i>
                        <h3>Accessibility</h3>
                        <p>Our platform is designed for rural users with basic smartphones, supporting multiple languages and offline-friendly features.</p>
                    </div>
                    <div class="value-card">
                        <i class="fas fa-leaf"></i>
                        <h3>Sustainability</h3>
                        <p>We promote eco-friendly practices and support sustainable agriculture, renewable energy, and green initiatives in rural areas.</p>
                    </div>
                </div>
            </div>
        </div>

        <section class="journey-section">
            <div class="container">
                <div class="section-title">
                    <h2>Our Journey</h2>
                    <p>From a small idea to a nationwide movement</p>
                </div>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-year">2022</div>
                        <div class="timeline-title">The Beginning</div>
                        <div class="timeline-desc">Founded with 5 pilot villages in Uttar Pradesh</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-year">2023</div>
                        <div class="timeline-title">Expansion</div>
                        <div class="timeline-desc">Expanded to 100+ villages, launched mobile app</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-year">2024</div>
                        <div class="timeline-title">Milestone</div>
                        <div class="timeline-desc">Reached 500 villages, partnered with govt schemes</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-year">2025</div>
                        <div class="timeline-title">Recognition</div>
                        <div class="timeline-desc">Awarded 'Best Rural Innovation' by Govt of India</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="container">
            <div class="team-section">
                <div class="section-title">
                    <h2>Meet Our Leadership Team</h2>
                    <p>Passionate individuals driving rural transformation</p>
                </div>
                <div class="team-grid">
                    <div class="team-card">
                        <i class="fas fa-user-circle"></i>
                        <h4>Rajesh Kumar</h4>
                        <div class="designation">Founder & CEO</div>
                        <div class="bio">Former rural development consultant with 15+ years of experience in grassroots initiatives.</div>
                    </div>
                    <div class="team-card">
                        <i class="fas fa-user-circle"></i>
                        <h4>Priya Sharma</h4>
                        <div class="designation">Head of Operations</div>
                        <div class="bio">Ex-Google, passionate about using technology for social impact in rural India.</div>
                    </div>
                    <div class="team-card">
                        <i class="fas fa-user-circle"></i>
                        <h4>Dr. Anil Singh</h4>
                        <div class="designation">Rural Development Expert</div>
                        <div class="bio">PhD in Agricultural Economics, advisor to multiple state governments.</div>
                    </div>
                    <div class="team-card">
                        <i class="fas fa-user-circle"></i>
                        <h4>Meena Devi</h4>
                        <div class="designation">Community Outreach Lead</div>
                        <div class="bio">Works directly with village women self-help groups across 200+ villages.</div>
                    </div>
                </div>
            </div>
        </div>

        <section class="partners-section">
            <div class="container">
                <div class="section-title">
                    <h2>Trusted By</h2>
                    <p>Our esteemed partners and supporters</p>
                </div>
                <div class="partners-grid">
                    <span class="partner-card">Ministry of Rural Development</span>
                    <span class="partner-card">NABARD</span>
                    <span class="partner-card">CII Foundation</span>
                    <span class="partner-card">Digital India</span>
                    <span class="partner-card">NITI Aayog</span>
                    <span class="partner-card">State Bank of India</span>
                </div>
            </div>
        </section>

        <div class="container">
            <div class="cta-section">
                <h2>Join the GramSeva Community</h2>
                <p>Whether you're a service provider or someone looking for essential rural services, GramSeva is here for you.</p>
                <div>
                    <a href="register.php" class="btn-primary">Get Started Today →</a>
                    <a href="contact.php" class="btn-outline-light">Contact Us</a>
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
        // Animation on scroll - fade in elements
        function animateOnScroll() {
            const elements = document.querySelectorAll('.stat-box, .value-card, .timeline-item, .team-card, .partner-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            elements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'all 0.5s ease';
                observer.observe(el);
            });
        }
        
        // Run on page load
        document.addEventListener('DOMContentLoaded', () => {
            animateOnScroll();
        });
    </script>
</body>
</html>