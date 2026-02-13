<?php
// index.php - Foot Stats Premium Editorial
require_once 'connect.php'; 
session_start();

// Data fetching logic
$featuredArticles = []; 
$headlines = []; 
$bottomLatestArticles = []; 
$secondaryHeadlines = [];
$isSearch = false; 

try {
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $searchTerm = '%' . trim($_GET['search']) . '%'; 
        $isSearch = true; 
        $sql = "SELECT a.*, au.name AS author_name FROM articles a JOIN authors au ON a.author_id = au.author_id WHERE a.status = 'published' AND (a.title LIKE :searchTerm OR a.content LIKE :searchTerm) ORDER BY a.published_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':searchTerm' => $searchTerm]);
        $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Feature 1: Top 6 Featured
        $stmtFeatured = $pdo->prepare("SELECT a.*, au.name AS author_name FROM articles a JOIN authors au ON a.author_id = au.author_id WHERE a.status = 'published' AND a.is_featured = 1 ORDER BY a.published_date DESC LIMIT 6");
        $stmtFeatured->execute();
        $featuredArticles = $stmtFeatured->fetchAll(PDO::FETCH_ASSOC);
        
        // Feature 2: Sidebar Headlines
        $stmtHeadlines = $pdo->prepare("SELECT article_id, title FROM articles WHERE status = 'published' AND is_featured = 0 ORDER BY published_date DESC LIMIT 8");
        $stmtHeadlines->execute();
        $headlines = $stmtHeadlines->fetchAll(PDO::FETCH_ASSOC);

        // Feature 3: Secondary Ticker
        $stmtSec = $pdo->prepare("SELECT article_id, title FROM articles WHERE status = 'published' ORDER BY published_date DESC LIMIT 8");
        $stmtSec->execute();
        $secondaryHeadlines = $stmtSec->fetchAll(PDO::FETCH_ASSOC);

        // Feature 4: Bottom Latest
        $stmtBottom = $pdo->prepare("SELECT a.*, au.name AS author_name FROM articles a JOIN authors au ON a.author_id = au.author_id WHERE a.status = 'published' AND a.is_featured = 0 ORDER BY a.published_date DESC LIMIT 6");
        $stmtBottom->execute();
        $bottomLatestArticles = $stmtBottom->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) { $errorMessage = "Database error."; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foot Stats | Premium Football Insights</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Inter:wght@400;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #20b2aa; 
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
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); color: var(--text-main); margin: 0; transition: 0.3s; overflow-x: hidden; }
        .container { max-width: 1250px; margin: 0 auto; padding: 0 20px; }

        /* FIXED HEADER */
        .site-header { 
            background: rgba(15, 23, 42, 0.95); 
            backdrop-filter: blur(10px);
            color: white; 
            padding: 15px 0; 
            border-bottom: 4px solid var(--primary-color); 
            position: fixed; /* FIXED TOP */
            width: 100%;
            top: 0; 
            z-index: 2000; 
        }
        .header-flex { display: flex; justify-content: space-between; align-items: center; }
        .header-logo { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 900; text-decoration: none; color: white; letter-spacing: -1px; }
        
        .nav-links { display: flex; gap: 25px; list-style: none; margin: 0; padding: 0; }
        .nav-links a { color: white; text-decoration: none; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .nav-links a:hover { color: var(--primary-color); }
        .hamburger {  display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* MAIN PADDING FOR FIXED HEADER */
        main { padding-top: 170px; min-height: 100vh; } /* Space for header + ticker */

        /* TICKER (Adjusted for Fixed Header) */
        .secondary-nav { 
            background: var(--card-bg); 
            border-bottom: 1px solid var(--border-soft); 
            padding: 10px 0; 
            overflow: hidden; 
            position: fixed;
            top: 80px; /* Height of the header */
            width: 100%;
            z-index: 1900;
        }
        .ticker { display: flex; gap: 50px; white-space: nowrap; animation: scroll 45s linear infinite; }
        .ticker a { color: var(--text-main); text-decoration: none; font-weight: 700; font-size: 0.8rem; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* SEARCH */
        .search-area { background: var(--card-bg); padding: 30px 0; border-bottom: 1px solid var(--border-soft); margin-top: 40px; }
        .search-box { max-width: 600px; margin: 0 auto; display: flex; gap: 10px; }
        .search-box input { flex: 1; padding: 12px; border: 2px solid var(--border-soft); border-radius: 4px; font-family: inherit; }
        .search-box button { background: var(--primary-color); color: white; border: none; padding: 0 25px; border-radius: 4px; cursor: pointer; font-weight: 700; }

        /* CONTENT STYLES */
        .main-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 50px; margin-top: 40px; }
        .article-card { margin-bottom: 50px; border-bottom: 1px solid var(--border-soft); padding-bottom: 30px; }
        .img-box { width: 100%; height: 450px; overflow: hidden; border-radius: 4px; margin-bottom: 20px; }
        .img-box img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
        .article-card:hover img { transform: scale(1.03); }
        .article-title { font-family: 'Playfair Display', serif; font-size: 2.5rem; margin: 15px 0; line-height: 1.1; }
        .article-title a { text-decoration: none; color: inherit; }
        .meta { color: var(--primary-color); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; }

        /* SIDEBAR */
        .sidebar { background: var(--card-bg); padding: 30px; border: 1px solid var(--border-soft); height: fit-content; position: sticky; top: 160px; }
        .sidebar-title { font-family: 'Playfair Display', serif; font-size: 1.5rem; border-bottom: 3px solid var(--primary-color); padding-bottom: 10px; margin-bottom: 20px; }
        .headline-item { padding: 15px 0; border-bottom: 1px solid var(--border-soft); }
        .headline-item a { text-decoration: none; color: var(--text-main); font-weight: 700; line-height: 1.4; transition: 0.2s; }
        .headline-item a:hover { color: var(--primary-color); }

        /* CONTACT/SUBSCRIPTION */
        .contact-cta { background: var(--primary-color); color: white; padding: 70px 20px; text-align: center; border-radius: 8px; margin: 60px 0; }
        .contact-cta h2 { font-family: 'Playfair Display', serif; font-size: 2.8rem; margin: 0 0 20px 0; }
        .big-button { display: inline-block; background: var(--dark-blue); color: white; padding: 20px 50px; border-radius: 50px; text-decoration: none; font-weight: 900; font-size: 1.1rem; transition: 0.3s; text-transform: uppercase; }
        .big-button:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.2); }

        /* AD STRIPS */
        .ad-strip { background: #f1f5f9; border: 1px dashed #cbd5e1; margin: 40px 0; padding: 40px; text-align: center; color: #94a3b8; font-weight: 700; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 2px; }

        /* LATEST LIST */
        .latest-editorial-list { display: flex; flex-direction: column; gap: 50px; }
        .latest-full-card { display: grid; grid-template-columns: 350px 1fr; gap: 30px; align-items: start; padding-bottom: 30px; border-bottom: 1px solid var(--border-soft); }
        .latest-full-card .img-box-small { height: 220px; overflow: hidden; border-radius: 4px; }
        .latest-full-card .img-box-small img { width: 100%; height: 100%; object-fit: cover; }
        .latest-full-card h3 { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin: 10px 0; }
        .latest-full-card h3 a { text-decoration: none; color: inherit; }

        /* FOOTER */
        .site-footer { background: var(--dark-blue); color: white; padding: 80px 0 40px 0; margin-top: 100px; }
        .footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-logo { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 900; margin-bottom: 20px; display: block; color: white; text-decoration: none; }
        .footer-heading { color: var(--primary-color); text-transform: uppercase; font-size: 0.8rem; font-weight: 800; letter-spacing: 1px; margin-bottom: 25px; }
        .footer-links { list-style: none; padding: 0; margin: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: rgba(255,255,255,0.7); text-decoration: none; transition: 0.3s; font-size: 0.95rem; }
        .footer-links a:hover { color: var(--primary-color); padding-left: 5px; }
        
        .social-icons { display: flex; gap: 20px; margin-top: 20px; }
        .social-icons a { color: white; font-size: 1.4rem; transition: 0.3s; }
        .social-icons a:hover { color: var(--primary-color); transform: translateY(-3px); }

        /* MOBILE */
        @media (max-width: 900px) {
            .nav-links {  display: none; 
                flex-direction: column; 
                position: absolute; 
                top: 100%; 
                left: 0; 
                width: 100%; 
                background: var(--dark-blue); 
                padding: 30px; 
                border-bottom: 3px solid var(--primary-color);      }
            .nav-links.active { display: flex; }
            .hamburger { display: block; }
            .main-grid, .latest-full-card, .footer-grid { grid-template-columns: 1fr; }
            .img-box { height: 300px; }
            main { padding-top: 180px; }
            
      
        }
    </style>
</head>
<body class="<?= $_SESSION['theme'] ?? '' ?>">

<header class="site-header">
    <div class="container header-flex">
        <a href="index.php" class="header-logo">FOOT STATS</a>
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
        <?php foreach ($secondaryHeadlines as $sh): ?>
            <a href="view.php?id=<?= $sh['article_id'] ?>">⚽ <?= htmlspecialchars($sh['title']) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<main class="container">
    <div class="search-area">
        <form action="index.php" method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search tactics, teams, or players..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit">SEARCH</button>
        </form>
    </div>

    <div class="main-grid">
       <section>
    <?php 
    $feed = $isSearch ? $searchResults : $featuredArticles;
    foreach ($feed as $art): 
    ?>
        <article class="article-card">
            <div class="img-box">
                <img src="<?= $art['featured_image'] ?>" alt="Football">
            </div>
            
            <span class="meta">
                Featured • By <?= htmlspecialchars($art['author_name']) ?> • 
                <?= date('M d, Y', strtotime($art['published_date'])) ?>
            </span>

            <h2 class="article-title">
                <a href="view_articles.php?id=<?= $art['article_id'] ?>">
                    <?= htmlspecialchars($art['title']) ?>
                </a>
            </h2>
            <p style="line-height:1.7; opacity:0.8;">
                <?= substr(strip_tags($art['content']), 0, 220) ?>...
            </p>
        </article>
    <?php endforeach; ?>
</section>

        <aside>
            <div class="sidebar">
                <h3 class="sidebar-title">Global Headlines</h3>
                <?php foreach ($headlines as $hl): ?>
                    <div class="headline-item">
                        <a href="viewarticles.php?id=<?= $hl['article_id'] ?>"><?= htmlspecialchars($hl['title']) ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>

    <section class="contact-cta">
        <h2>Unlock The Full Database</h2>
        <p>Get daily analytical reports and exclusive scouting content.</p>
        <br>
        <a href="subscribe_page.php" class="big-button">Join Premium</a>
    </section>

    <div class="ad-strip">— Sponsored Content —</div>

    <?php if (!$isSearch): ?>
    <section style="margin-bottom: 50px;">
        <h3 class="sidebar-title">More Stories</h3>
        <div class="latest-editorial-list">
            <?php foreach ($bottomLatestArticles as $index => $btm): ?>
                <article class="latest-full-card">
                    <div class="img-box-small">
                        <img src="<?= $btm['featured_image'] ?>" alt="News">
                    </div>
                    <div class="content">
                        <span class="meta"><?= date('M d, Y', strtotime($btm['published_date'])) ?></span>
                        <h3><a href="view.php?id=<?= $btm['article_id'] ?>"><?= htmlspecialchars($btm['title']) ?></a></h3>
                        <p style="font-size: 0.95rem; opacity: 0.8;"><?= substr(strip_tags($btm['content']), 0, 160) ?>...</p>
                    </div>
                </article>
                <?php if (($index + 1) % 3 == 0) echo '<div class="ad-strip">— Advertisement —</div>'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="index.php" class="footer-logo">FOOT STATS</a>
                <p style="opacity:0.6; line-height:1.6; font-size:0.9rem;">World-class football data journalism. Providing deep insights into the beautiful game since 2024.</p>
                <div class="social-icons">
                    <a href="https://facebook.com/zizu stats"><i class="fab fa-facebook"></i></a>
                    <a href="https://instagram.com/footstats14"><i class="fab fa-instagram"></i></a>
                    <a href="https://x.com/footstats"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>
            
            <div>
                <h4 class="footer-heading">Navigation</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="subscribe_page.php">Premium Subscription</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                </ul>
            </div>
            
            <div>
                <h4 class="footer-heading">Membership</h4>
                <ul class="footer-links">
                    <li><a href="subscribe_Page.php"><b>Subscribe Now</b></a></li>
                    <li><a href="#">Member Login</a></li>
                    <li><a href="#">Scouting Reports</a></li>
                </ul>
            </div>
        </div>
        <div style="border-top:1px solid rgba(255,255,255,0.1); padding-top:30px; text-align:center; font-size:0.8rem; opacity:0.5;">
            &copy; 2026 Foot Stats Media Group. All rights reserved.
        </div>
    </div>
</footer>

<script>
    function toggleMenu() { document.getElementById('navLinks').classList.toggle('active'); }
    function toggleTheme() {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark-mode' : '');
    }
    window.onload = () => { if(localStorage.getItem('theme')) document.body.classList.add('dark-mode'); }
</script>
</body>
</html>