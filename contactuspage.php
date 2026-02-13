<?php
require_once 'connect.php'; 
session_start();

$secondaryHeadlines = [];
try {
    $stmt_secondary_headlines = $pdo->prepare("SELECT article_id, title FROM articles WHERE status = 'published' ORDER BY published_date DESC LIMIT 10");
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
    <title>Contact Us | FootStats Editorial</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">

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
        
        .nav-links { display: flex; gap: 25px; list-style: none; margin: 0; padding: 0; align-items: center; }
        .nav-links a { color: white; text-decoration: none; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }
        .hamburger {  display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* TICKER */
        .secondary-nav { 
            background: var(--card-bg); 
            border-bottom: 1px solid var(--border-soft); 
            padding: 10px 0; 
            position: fixed;
            top: 80px; 
            width: 100%;
            z-index: 1900;
        }
        .ticker-wrapper { display: flex; overflow: hidden; }
        .ticker { display: flex; gap: 50px; white-space: nowrap; animation: scroll 45s linear infinite; }
        .ticker a { color: var(--text-main); text-decoration: none; font-weight: 700; font-size: 0.8rem; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* MAIN PADDING */
        main { padding-top: 170px; min-height: 100vh; }

        /* CONTACT LAYOUT */
        .contact-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 60px; margin-top: 60px; }
        
        .contact-info-card { 
            background: var(--card-bg); 
            padding: 40px; 
            border: 1px solid var(--border-soft); 
            border-radius: 4px;
            position: sticky;
            top: 180px;
            height: fit-content;
        }

        .editorial-title { font-family: 'Playfair Display', serif; font-size: 3.5rem; margin-bottom: 10px; line-height: 1; }
        .sub-heading { color: var(--primary-color); font-weight: 800; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 2px; margin-bottom: 20px; display: block; }

        .info-item { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; }
        .info-item i { font-size: 1.5rem; color: var(--primary-color); width: 30px; }
        .info-item span { font-weight: 700; font-size: 1.1rem; }

        /* FORM STYLES */
        .contact-form { background: var(--card-bg); padding: 50px; border: 1px solid var(--border-soft); border-radius: 4px; }
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; margin-bottom: 10px; color: var(--primary-color); }
        
        .form-control { 
            width: 100%; 
            padding: 15px; 
            background: var(--bg-light); 
            border: 2px solid var(--border-soft); 
            color: var(--text-main);
            font-family: inherit;
            font-weight: 600;
            transition: 0.3s;
        }
        .form-control:focus { outline: none; border-color: var(--primary-color); }

        .submit-btn { 
            background: var(--primary-color); 
            color: white; 
            border: none; 
            padding: 20px 40px; 
            font-weight: 900; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            cursor: pointer;
            width: 100%;
            transition: 0.3s;
        }
        .submit-btn:hover { background: var(--dark-blue); transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }

        /* FOOTER */
        .site-footer { background: var(--dark-blue); color: white; padding: 60px 0; margin-top: 80px; }
        .footer-flex { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 40px; }
        .logo-text { font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 900; }
        .social-icons { display: flex; gap: 20px; margin-top: 20px; }
        .social-icons a { color: white; font-size: 1.5rem; transition: 0.3s; }
        .social-icons a:hover { color: var(--primary-color); }
        .footer-nav { list-style: none; padding: 0; }
        .footer-nav li { margin-bottom: 10px; }
        .footer-nav a { color: rgba(255,255,255,0.7); text-decoration: none; font-size: 0.9rem; }

        /* MOBILE FIXES */
        @media (max-width: 900px) {
            .hamburger { display: block;  }
            .nav-links { 
                display: none; 
                flex-direction: column; 
                position: absolute; 
                top: 100%; 
                left: 0; 
                width: 100%; 
                background: var(--dark-blue); 
                padding: 30px; 
                border-bottom: 3px solid var(--primary-color);
            }
            .nav-links.active { display: flex; }
            
            .contact-grid { grid-template-columns: 1fr; gap: 30px; }
            
            /* THIS FIXES THE PROBLEM: Unsticks the card on mobile */
            .contact-info-card { 
                position: static; 
                padding: 30px; 
                margin-bottom: 20px; 
            }
            
            .contact-form { padding: 30px; }
            .editorial-title { font-size: 2.8rem; }
            main { padding-top: 180px; }
        }
    </style>
</head>
<body class="light-mode">

    <header class="site-header">
        <div class="container header-flex">
            <a href="index.php" class="header-logo">FOOTSTATS</a>
            <div class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="displayarticle.php">All Articles</a></li>
                <li><a href="subscribe_page.php" style="color:var(--primary-color)">Subscribe</a></li>
                <li><a href="contactuspage.php">Contact</a></li>
                <li><i class="fas fa-moon" id="themeIcon" style="cursor:pointer" onclick="toggleTheme()"></i></li>
            </ul>
        </div>
    </header>

    <?php if (!empty($secondaryHeadlines)): ?>
    <nav class="secondary-nav">
        <div class="ticker-wrapper">
            <div class="ticker">
                <?php foreach ($secondaryHeadlines as $s): ?>
                    <a href="view_articles.php?id=<?= $s['article_id'] ?>">● <?= htmlspecialchars($s['title']) ?></a>
                <?php endforeach; ?>
                <?php foreach ($secondaryHeadlines as $s): ?>
                    <a href="view_articles.php?id=<?= $s['article_id'] ?>">● <?= htmlspecialchars($s['title']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <main>
        <div class="container">
            <div class="contact-grid">
                <div class="contact-info-card">
                    <span class="sub-heading">Editorial Office</span>
                    <h1 class="editorial-title">Get In Touch</h1>
                    <p style="margin-bottom: 40px; line-height: 1.6; opacity: 0.8;">Have a tip, a correction, or a business inquiry? Our editorial team is ready to listen.</p>
                    
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>123 Stadium Way, London, UK</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <span>press@footstats.com</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <span>+44 20 7946 0000</span>
                    </div>
                </div>

                <div class="contact-form">
                    <form action="process-form.php" method="post">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Kylian Mbappé" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control" placeholder="Editorial Inquiry">
                        </div>
                        <div class="form-group">
                            <label>Your Message</label>
                            <textarea name="message" class="form-control" rows="8" placeholder="How can we help you?" required></textarea>
                        </div>
                        <button type="submit" class="submit-btn">Send Correspondence</button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-flex">
            <div style="max-width: 400px;">
                <span class="logo-text">FOOT STATS</span>
                <p style="opacity:0.6; font-size:0.9rem; margin-top:15px;">Deep-dive football journalism and technical statistics for the modern enthusiast.</p>
                <div class="social-icons">
                    <a href="https://facebook.com/zizu stats"><i class="fab fa-facebook"></i></a>
                    <a href="https://instagram.com/footstats14"><i class="fab fa-instagram"></i></a>
                    <a href="https://x.com/footstats"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>
            <div>
                <h4 style="color:var(--primary-color); text-transform:uppercase; font-size:0.8rem;">Explore</h4>
                <ul class="footer-nav">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="displayarticle.php">All Articles</a></li>
                    <li><a href="subscription.php">Subscribe</a></li>
                </ul>
            </div>
        </div>
        <div style="text-align:center; margin-top:50px; opacity:0.4; font-size:0.8rem;">
            &copy; <?= date('Y'); ?> Foot Stats Media Group.
        </div>
    </footer>

    <script>
        function toggleMenu() { 
            document.getElementById('navLinks').classList.toggle('active'); 
        }

        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const icon = document.getElementById('themeIcon');
            const isDark = document.body.classList.contains('dark-mode');
            
            icon.classList.remove('fa-moon', 'fa-sun');
            icon.classList.add(isDark ? 'fa-sun' : 'fa-moon');
            
            localStorage.setItem('theme', isDark ? 'dark-mode' : '');
        }

        // Initialize theme and icon on load
        window.onload = () => {
            if(localStorage.getItem('theme') === 'dark-mode') {
                document.body.classList.add('dark-mode');
                document.getElementById('themeIcon').classList.replace('fa-moon', 'fa-sun');
            }
        };
    </script>
</body>
</html>