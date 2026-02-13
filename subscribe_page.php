<?php
require_once 'connect.php'; 
session_start();

$secondaryHeadlines = [];
try {
    $stmt_secondary_headlines = $pdo->prepare("
        SELECT article_id, title FROM articles 
        WHERE status = 'published' 
        ORDER BY published_date DESC, article_id DESC LIMIT 10
    ");
    $stmt_secondary_headlines->execute();
    $secondaryHeadlines = $stmt_secondary_headlines->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribe | FootStats</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">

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
            position: fixed; 
            width: 100%;
            top: 0; 
            z-index: 2000; 
        }
        .header-flex { display: flex; justify-content: space-between; align-items: center; }
        .header-logo { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 900; text-decoration: none; color: white; letter-spacing: -1px; }
        
        .header-right { display: flex; align-items: center; gap: 25px; }
        .nav-links { display: flex; gap: 25px; list-style: none; margin: 0; padding: 0; align-items: center; }
        .nav-links a { color: white; text-decoration: none; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s; }
        .nav-links a:hover { color: var(--primary-color); }
        
        #darkToggle { cursor: pointer; font-size: 1.2rem; transition: 0.3s; }
        #darkToggle:hover { color: var(--primary-color); }
        .hamburger { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* TICKER */
        .secondary-nav { 
            background: var(--card-bg); 
            border-bottom: 1px solid var(--border-soft); 
            padding: 10px 0; 
            overflow: hidden; 
            position: fixed;
            top: 80px; 
            width: 100%;
            z-index: 1900;
        }
        .ticker { display: flex; gap: 50px; white-space: nowrap; animation: scroll 45s linear infinite; }
        .ticker a { color: var(--text-main); text-decoration: none; font-weight: 700; font-size: 0.8rem; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        main { padding-top: 170px; min-height: 100vh; }

        /* --- THE FORM FROM THE PREVIOUS SNIPPET --- */
        .subscribe-card { 
            background: var(--card-bg); 
            max-width: 700px; 
            width: 100%; 
            padding: 60px 40px; 
            border: 1px solid var(--border-soft); 
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            text-align: center;
            border-radius: 4px;
            margin: 40px auto;
            margin-top: 80px;
        }
        .meta-tag { color: var(--primary-color); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; }
        .subscribe-title { font-family: 'Playfair Display', serif; font-size: 3rem; margin: 15px 0; line-height: 1; }
        .subscribe-desc { color: var(--text-main); opacity: 0.8; font-size: 1.1rem; margin-bottom: 40px; line-height: 1.6; }
        .subscribe-form { display: flex; flex-direction: column; gap: 15px; max-width: 450px; margin: 0 auto;padding-top: 100px; }
        .form-group { text-align: left; }
        .form-group label { display: block; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 8px; color: var(--primary-color); }
        .subscribe-input { width: 100%; padding: 15px; border: 2px solid var(--border-soft); border-radius: 4px; background: var(--bg-light); color: var(--text-main); font-family: inherit; font-weight: 600; }
        .submit-btn { background: var(--primary-color); color: white; border: none; padding: 18px; border-radius: 4px; font-weight: 900; font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .submit-btn:hover { background: var(--dark-blue); transform: translateY(-3px); }

        /* --- FOOTER RESTORATION --- */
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
        .social-icons a:hover { color: var(--primary-color); }

        /* MOBILE MENU MODS */
        @media (max-width: 900px) {
            .nav-links { display: none; flex-direction: column; width: 100%; position: absolute; top: 100%; left: 0; background: var(--dark-blue); padding: 30px; gap: 20px; text-align: center; }
            .nav-links.active { display: flex; }
            .hamburger { display: block; }
            .header-right #darkToggle { display: none; } /* Hide from top bar on mobile */
            .nav-links #darkToggleMobile { display: block !important; margin-top: 10px; }
            .footer-grid { grid-template-columns: 1fr; text-align: center; }
            .social-icons { justify-content: center; }
            .subscribe-title { font-size: 2.2rem; }
            main { padding-top: 200px;}
        }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container header-flex">
        <a href="index.php" class="header-logo">FOOTSTATS</a>
        
        <div class="header-right">
            <ul class="nav-links" id="navMenu">
                <li><a href="index.php">Home</a></li>
                <li><a href="displayarticle.php">All Articles</a></li>
                <li><a href="subscribe_page.php" style="color:var(--primary-color)">Subscribe</a></li>
                <li><a href="contactuspage.php">Contact</a></li>
                <li id="darkToggleMobile" style="display:none;"><i class="fas fa-moon" id="mobileIcon" onclick="toggleDarkMode()"></i></li>
            </ul>
            <i class="fas fa-moon" id="darkToggle" onclick="toggleDarkMode()"></i>
            <div class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></div>
        </div>
    </div>
</header>

<?php if (!empty($secondaryHeadlines)): ?>
<div class="secondary-nav">
    <div class="ticker">
        <?php foreach ($secondaryHeadlines as $sHeadline): ?>
            <a href="view_articles.php?id=<?= $sHeadline['article_id'] ?>">
                <span style="color: var(--primary-color);">LATEST:</span> <?= htmlspecialchars($sHeadline['title']) ?>
            </a>
        <?php endforeach; ?>
        <?php foreach ($secondaryHeadlines as $sHeadline): ?>
            <a href="view_articles.php?id=<?= $sHeadline['article_id'] ?>">
                <span style="color: var(--primary-color);">LATEST:</span> <?= htmlspecialchars($sHeadline['title']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<main class="container">
    <div class="subscribe-card">
        <span class="meta-tag">The Inner Circle</span>
        <h1 class="subscribe-title">Premium Match Analysis Delivered to You.</h1>
        <p class="subscribe-desc">Join 15,000+ football fans who get our exclusive tactical breakdowns, transfer insights, and advanced stats every morning.</p>
        
        <form action="subscribe.php" method="POST" class="subscribe-form">
            <div class="form-group">
                <label>Preferred Name</label>
                <input type="text" name="name" placeholder="E.g. John Doe" class="subscribe-input">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="you@example.com" required class="subscribe-input">
            </div>
            <button type="submit" class="submit-btn">Get the Newsletter</button>
        </form>
    </div>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-info">
                <a href="#" class="footer-logo">FOOTSTATS</a>
                <p style="opacity: 0.7; line-height: 1.6;">Premium football journalism focusing on tactical depth and statistical accuracy.</p>
                 <div class="social-icons">
                    <a href="https://facebook.com/zizu stats"><i class="fab fa-facebook"></i></a>
                    <a href="https://instagram.com/footstats14"><i class="fab fa-instagram"></i></a>
                    <a href="https://x.com/footstats"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>
            <div>
                <h4 class="footer-heading">Sections</h4>
               <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="subscribe_page.php">Premium Subscription</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-heading">Company</h4>
               <h4 class="footer-heading">Membership</h4>
                <ul class="footer-links">
                    <li><a href="subscribe_Page.php"><b>Subscribe Now</b></a></li>
                    <li><a href="#">Member Login</a></li>
                    <li><a href="#">Scouting Reports</a></li>
                </ul>
            </div>
        </div>
        <div style="text-align: center; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 30px; opacity: 0.5; font-size: 0.8rem;">
            &copy; <?= date('Y') ?> FootStats. All rights reserved.
        </div>
    </div>
</footer>

<script>
    function toggleMenu() {
        document.getElementById('navMenu').classList.toggle('active');
    }

    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        const icon = document.getElementById('darkToggle');
        const mobileIcon = document.getElementById('mobileIcon');
        
        if(document.body.classList.contains('dark-mode')) {
            icon.classList.replace('fa-moon', 'fa-sun');
            mobileIcon.classList.replace('fa-moon', 'fa-sun');
        } else {
            icon.classList.replace('fa-sun', 'fa-moon');
            mobileIcon.classList.replace('fa-sun', 'fa-moon');
        }
    }
</script>

</body>
</html>