<?php
// displayarticle.php - Displays all articles in the Premium Foot Stats Style
require_once 'connect.php'; 
session_start();

// Basic error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

$articles = []; 
$errorMessage = null;

try {
    $sql = "SELECT a.article_id, a.title, a.content, a.published_date, a.featured_image, au.name AS author_name
             FROM articles a
             JOIN authors au ON a.author_id = au.author_id
             WHERE a.status = 'published' 
             ORDER BY a.published_date DESC"; 

    $stmt = $pdo->query($sql);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC); 

} catch (PDOException $e) {
    error_log($e->getMessage());
    $errorMessage = "Error loading articles.";
}

// Fetch secondary headlines for the ticker
$secondaryHeadlines = [];
try {
    $stmt_sec = $pdo->query("SELECT article_id, title FROM articles WHERE status = 'published' ORDER BY published_date DESC LIMIT 8");
    $secondaryHeadlines = $stmt_sec->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { /* silent fail */ }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Articles | Foot Stats Premium</title>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Inter:wght@400;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #20b2aa; /* LightSeaGreen */
            --dark-blue: #0f172a;
            --bg-light: #fcfaf8; 
            --text-main: #1e293b;
            --border-soft: #e2e8f0;
            --card-bg: #ffffff;
        }

        body.dark-mode {
            --bg-light: #020617;
            --text-main: #f1f5f9;
            --border-soft: #1e293b;
            --card-bg: #0f172a;
        }

        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); color: var(--text-main); margin: 0; transition: 0.3s; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        /* FIXED HEADER */
        .site-header { 
            background: rgba(15, 23, 42, 0.95); 
            backdrop-filter: blur(10px);
            color: white; padding: 15px 0; border-bottom: 4px solid var(--primary-color); 
            position: fixed; width: 100%; top: 0; z-index: 2000; 
            height: 80px;
        }
        .header-flex { display: flex; justify-content: space-between; align-items: center; }
        .header-logo-container { display: flex; align-items: center; text-decoration: none; color: white; }
        .site-logo { height: 50px; width: 50px; border-radius: 50%; object-fit: cover; margin-right: 15px; border: 2px solid var(--primary-color); }
        .logo-text { font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 900; }

        .nav-links { display: flex; gap: 25px; list-style: none; margin: 0; padding: 0; }
        .nav-links a { color: white; text-decoration: none; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; transition: 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: var(--primary-color); }
        .hamburger { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* TICKER */
        .secondary-nav { 
            background: var(--card-bg); border-bottom: 1px solid var(--border-soft); padding: 10px 0; 
            position: fixed; top: 80px; width: 100%; z-index: 1900; overflow: hidden;
        }
        .ticker { display: flex; gap: 50px; white-space: nowrap; animation: scroll 40s linear infinite; }
        .ticker a { color: var(--text-main); text-decoration: none; font-weight: 700; font-size: 0.8rem; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* MAIN CONTENT AREA */
        main { padding-top: 160px; min-height: 80vh; }
        .page-title { font-family: 'Playfair Display', serif; font-size: 3rem; margin-bottom: 40px; border-bottom: 5px solid var(--primary-color); display: inline-block; }

        /* SEARCH BAR */
        .search-form { display: flex; gap: 10px; margin-bottom: 50px; max-width: 600px; }
        .search-form input { flex: 1; padding: 15px; border: 2px solid var(--border-soft); border-radius: 5px; background: var(--card-bg); color: var(--text-main); }
        .search-form button { background: var(--primary-color); color: white; border: none; padding: 0 30px; border-radius: 5px; font-weight: 800; cursor: pointer; }

        /* ARTICLE GRID (Editorial Style) */
        .articles-grid { display: grid; grid-template-columns: 1fr; gap: 40px; }
        .article-card { 
            display: grid; grid-template-columns: 400px 1fr; gap: 30px; 
            background: var(--card-bg); padding: 25px; border-radius: 8px; 
            border: 1px solid var(--border-soft); text-decoration: none; color: inherit; transition: 0.3s;
        }
        .article-card:hover { transform: translateY(-5px); border-color: var(--primary-color); box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .card-img-box { height: 250px; overflow: hidden; border-radius: 5px; }
        .card-img-box img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
        .article-card:hover img { transform: scale(1.05); }

        .article-card h2 { font-family: 'Playfair Display', serif; font-size: 2rem; margin: 10px 0; line-height: 1.2; }
        .meta { color: var(--primary-color); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; }

        /* ADS */
        .ad-banner { background: #f1f5f9; border: 1px dashed #cbd5e1; padding: 40px; text-align: center; margin: 40px 0; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }

        /* FOOTER */
        .site-footer { background: var(--dark-blue); color: white; padding: 60px 0; margin-top: 80px; }
        .footer-flex { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 40px; }
        .social-icons { display: flex; gap: 20px; margin-top: 20px; }
        .social-icons a { color: white; font-size: 1.5rem; transition: 0.3s; }
        .social-icons a:hover { color: var(--primary-color); }
        .footer-nav { list-style: none; padding: 0; }
        .footer-nav li { margin-bottom: 10px; }
        .footer-nav a { color: rgba(255,255,255,0.7); text-decoration: none; font-size: 0.9rem; }
        .footer-nav a:hover { color: var(--primary-color); }

        /* MOBILE */
        @media (max-width: 900px) {
            .nav-links { display: none; flex-direction: column; width: 100%; position: absolute; top: 100%; left: 0; background: var(--dark-blue); padding: 20px; }
            .nav-links.active { display: flex; }
            .hamburger { display: block; }
            .article-card { grid-template-columns: 1fr; }
            .card-img-box { height: 200px; }
            main { padding-top: 200px; }
        }
    </style>
</head>
<body class="<?= $_SESSION['theme'] ?? '' ?>">

<header class="site-header">
    <div class="container header-flex">
        <a href="index.php" class="header-logo-container">
        
            <span class="logo-text">FOOT STATS</span>
        </a>
        <div class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></div>
        <nav>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="displayarticle.php" class="active">All Articles</a></li>
                <li><a href="subscribe_page.php" style="color:var(--primary-color)">Subscribe</a></li>
                <li><a href="contactuspage.php">Contact</a></li>
                <li><i class="fas fa-moon" style="cursor:pointer" onclick="toggleTheme()"></i></li>
            </ul>
        </nav>
    </div>
</header>

<div class="secondary-nav">
    <div class="ticker">
        <?php foreach ($secondaryHeadlines as $sHeadline): ?>
            <a href="view_articles.php?id=<?= $sHeadline['article_id'] ?>">⚡ BREAKING: <?= htmlspecialchars($sHeadline['title']); ?></a>
        <?php endforeach; ?>
    </div>
</div>

<main class="container">
    <h1 class="page-title">The Archive</h1>

    <form action="index.php" method="GET" class="search-form">
        <input type="text" name="search" placeholder="Filter by player, team or analyst...">
        <button type="submit">SEARCH</button>
    </form>

    <div class="ad-banner">— Premium Partner Advertisement —</div>

    <div class="articles-grid">
        <?php if (!empty($articles)): ?>
            <?php foreach ($articles as $index => $article): ?>
                <a href="view_articles.php?id=<?= $article['article_id']; ?>" class="article-card">
                    <div class="card-img-box">
                        <?php if (!empty($article['featured_image'])): ?>
                            <img src="<?= htmlspecialchars($article['featured_image']); ?>" alt="News">
                        <?php else: ?>
                            <div style="background:#eee; height:100%; display:flex; align-items:center; justify-content:center; color:#ccc;">NO IMAGE</div>
                        <?php endif; ?>
                    </div>
                    <div class="card-content">
                        <span class="meta">Analysis • By <?= htmlspecialchars($article['author_name']); ?></span>
                        <h2><?= htmlspecialchars($article['title']); ?></h2>
                        <p style="opacity: 0.8; font-size: 0.95rem; line-height: 1.6;">
                            <?= substr(strip_tags($article['content']), 0, 180) . '...'; ?>
                        </p>
                        <span style="color:var(--primary-color); font-weight:700;">Read Analysis →</span>
                    </div>
                </a>

                <?php if (($index + 1) % 4 == 0): ?>
                    <div class="ad-banner">— Advertisement —</div>
                <?php endif; ?>

            <?php endforeach; ?>
        <?php else: ?>
            <p>No articles found.</p>
        <?php endif; ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-flex">
        <div style="max-width: 400px;">
            <span class="logo-text">FOOT STATS</span>
            <p style="opacity:0.6; font-size:0.9rem; margin-top:15px;">Deep-dive football journalism and technical statistics for the modern enthusiast.</p>
            <div class="social-icons">
                <a href="https://facebook.com/zizu_stats" target="_blank"><i class="fab fa-facebook"></i></a>
                <a href="https://instagram.com/footstats14" target="_blank"><i class="fab fa-instagram"></i></a>
                <a href="https://x.com/footstats" target="_blank"><i class="fab fa-x-twitter"></i></a>
            </div>
        </div>
        <div>
            <h4 style="color:var(--primary-color); text-transform:uppercase; font-size:0.8rem;">Explore</h4>
            <ul class="footer-nav">
                <li><a href="index.php">Home</a></li>
                <li><a href="displayarticle.php">All Articles</a></li>
                <li><a href="subscribe_page.php"><b>Subscribe Premium</b></a></li>
                <li><a href="contact.php">Contact Us</a></li>
            </ul>
        </div>
        <div>
            <h4 style="color:var(--primary-color); text-transform:uppercase; font-size:0.8rem;">Legal</h4>
            <ul class="footer-nav">
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">Terms of Service</a></li>
                <li><a href="#">Cookie Policy</a></li>
            </ul>
        </div>
    </div>
    <div style="text-align:center; margin-top:50px; opacity:0.4; font-size:0.8rem;">
        &copy; <?= date('Y'); ?> Foot Stats Media Group. All rights reserved.
    </div>
</footer>

<script>
    function toggleMenu() { document.getElementById('navLinks').classList.toggle('active'); }
    function toggleTheme() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark-mode' : '');
    }
    // Load theme
    if(localStorage.getItem('theme')) document.body.classList.add('dark-mode');
</script>
</body>
</html>