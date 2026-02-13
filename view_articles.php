<?php
// --- DEBUGGING ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'connect.php'; 
session_start();

$article_id = (int)($_GET['id'] ?? 0);
if ($article_id === 0) { die("No article ID provided."); }

try {
    // Fetch article and author
    $stmt_article = $pdo->prepare("
        SELECT a.*, au.name AS author_name, au.profile_picture_url AS author_profile_pic
        FROM articles AS a
        JOIN authors AS au ON a.author_id = au.author_id
        WHERE a.article_id = ? AND a.status = 'published'
    ");
    $stmt_article->execute([$article_id]);
    $article_data = $stmt_article->fetch();

    if (!$article_data) { die("Article not found or not published."); }

    // Fetch Secondary Headlines for Ticker
    $stmt_ticker = $pdo->prepare("SELECT article_id, title FROM articles WHERE status = 'published' ORDER BY published_date DESC LIMIT 8");
    $stmt_ticker->execute();
    $secondaryHeadlines = $stmt_ticker->fetchAll(PDO::FETCH_ASSOC);

    // Fetch categories
    $stmt_cat = $pdo->prepare("SELECT c.name FROM article_categories ac JOIN categories c ON ac.category_id = c.category_id WHERE ac.article_id = ?");
    $stmt_cat->execute([$article_id]);
    $categories = $stmt_cat->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($article_data['title']) ?> | FootStats</title>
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

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); color: var(--text-main); line-height: 1.6; transition: 0.3s; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        /* --- FIXED HEADER --- */
        .site-header { 
            background: rgba(15, 23, 42, 0.95); 
            backdrop-filter: blur(10px);
            color: white; padding: 15px 0; 
            border-bottom: 4px solid var(--primary-color); 
            position: fixed; width: 100%; top: 0; z-index: 2000; 
        }
        .header-flex { display: flex; justify-content: space-between; align-items: center; }
        .header-logo { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 900; color: white; text-decoration: none; }
        
        .header-right { display: flex; align-items: center; gap: 25px; }
        .nav-links { display: flex; gap: 25px; list-style: none; align-items: center; }
        .nav-links a { color: white; text-decoration: none; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }
        .nav-links a:hover { color: var(--primary-color); }
        
        #darkToggle { cursor: pointer; font-size: 1.2rem; transition: 0.3s; }
        .hamburger { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* TICKER */
        .secondary-nav { 
            background: var(--card-bg); border-bottom: 1px solid var(--border-soft); 
            padding: 10px 0; position: fixed; top: 80px; width: 100%; z-index: 1900; overflow: hidden;
        }
        .ticker { display: flex; gap: 50px; white-space: nowrap; animation: scroll 40s linear infinite; }
        .ticker a { color: var(--text-main); text-decoration: none; font-weight: 700; font-size: 0.8rem; }
        @keyframes scroll { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* --- ARTICLE LAYOUT --- */
       main { 
   margin-top: 250px !important; /* Forces the whole article container down */
    display: block !important;    /* Ensures it's not hidden by flexbox issues */
    max-width: 850px; 
    margin-left: auto; 
    margin-right: auto; 
    padding-bottom: 80px; 
    position: relative;
    z-index: 1; 
}
        .article-hero { text-align: center; margin-bottom: 30px; }
        .category-badge { background: var(--primary-color); color: white; padding: 5px 15px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; border-radius: 2px; margin-bottom: 15px; display: inline-block; }
        
        .article-title { font-family: 'Playfair Display', serif; font-size: 3rem; line-height: 1.1; margin-bottom: 20px; color: var(--text-main); }
        
        .article-meta { display: flex; align-items: center; justify-content: center; gap: 15px; font-size: 0.9rem; opacity: 0.8; font-weight: 600; }
        .author-img-small { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-color); }

        /* Featured Image Fixes */
        .featured-image-container { margin: 40px 0 20px 0; width: 100%; }
        .featured-image-container img { 
            width: 100%; 
            max-height: 500px; 
            object-fit: cover; 
            border-radius: 8px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.1); 
            display: block;
        }
        
        .image-attribution { 
            font-size: 0.75rem; padding: 12px; margin-top: 10px;
            background: rgba(0,0,0,0.03); border-left: 3px solid var(--primary-color);
            opacity: 0.8; display: flex; flex-direction: column; gap: 2px;
        }
        body.dark-mode .image-attribution { background: rgba(255,255,255,0.05); }
        .image-attribution a { color: var(--primary-color); text-decoration: none; font-weight: 700; }

        .article-body { font-size: 1.15rem; line-height: 1.8; color: var(--text-main); }
        .article-body p { margin-bottom: 25px; }
        .article-body img { max-width: 100%; max-height: 500px; object-fit: cover; border-radius: 6px; margin: 25px 0; }

        /* --- FOOTER --- */
        .site-footer { background: var(--dark-blue); color: white; padding: 80px 0 40px; margin-top: 60px; }
        .footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 50px; }
        .footer-logo { font-family: 'Playfair Display', serif; font-size: 2rem; color: white; text-decoration: none; font-weight: 900; }
        .footer-links { list-style: none; margin-top: 20px; }
        .footer-links a { color: rgba(255,255,255,0.6); text-decoration: none; display: block; margin-bottom: 12px; font-size: 0.95rem; }
        .footer-links a:hover { color: var(--primary-color); padding-left: 5px; transition: 0.3s; }
        .social-icons { display: flex; gap: 20px; margin-top: 20px; font-size: 1.4rem; }
        .social-icons a { color: white; }

        /* MOBILE */
        @media (max-width: 900px) {
            .nav-links { display: none; flex-direction: column; width: 100%; position: absolute; top: 100%; left: 0; background: var(--dark-blue); padding: 30px; }
            .nav-links.active { display: flex; }
            .hamburger { display: block; }
            #darkToggle { display: none; }
            .nav-links #darkToggleMobile { display: block !important; margin-top: 15px; }
            .article-title { font-size: 2.2rem; }
            .footer-grid { grid-template-columns: 1fr; text-align: center; }
            .social-icons { justify-content: center; }
            main { 
        padding-top: 180px; 
    }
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
                <li id="darkToggleMobile" style="display:none;"><i class="fas fa-moon" onclick="toggleDarkMode()"></i></li>
            </ul>
            <i class="fas fa-moon" id="darkToggle" onclick="toggleDarkMode()"></i>
            <div class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></div>
        </div>
    </div>
</header>

<div class="secondary-nav">
    <div class="ticker">
        <?php foreach ($secondaryHeadlines as $sHeadline): ?>
            <a href="view_articles.php?id=<?= $sHeadline['article_id'] ?>">
                <span style="color: var(--primary-color);">TRENDING:</span> <?= htmlspecialchars($sHeadline['title']) ?>
            </a>
        <?php endforeach; ?>
        <?php foreach ($secondaryHeadlines as $sHeadline): ?>
            <a href="view_articles.php?id=<?= $sHeadline['article_id'] ?>">
                <span style="color: var(--primary-color);">TRENDING:</span> <?= htmlspecialchars($sHeadline['title']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<main class="container">
    <article>
        <div class="article-hero">
            <?php foreach ($categories as $cat): ?>
                <span class="category-badge"><?= htmlspecialchars($cat['name']) ?></span>
            <?php endforeach; ?>
            
            <h1 class="article-title"><?= htmlspecialchars($article_data['title']) ?></h1>
            
            <div class="article-meta">
                <img src="<?= htmlspecialchars($article_data['author_profile_pic']) ?>" class="author-img-small">
                <span>By <?= htmlspecialchars($article_data['author_name']) ?></span>
                <span>•</span>
                <span><?= date('M d, Y', strtotime($article_data['published_date'])) ?></span>
            </div>
        </div>

       <?php 
// 1. Check if the featured image URL is already inside the article content
$is_already_in_content = false;
if (!empty($article_data['featured_image'])) {
    $is_already_in_content = strpos($article_data['content'], $article_data['featured_image']) !== false;
}
?>

<?php if ($article_data['featured_image'] && !$is_already_in_content): ?>
    <div class="featured-image-container">
        <img src="<?= htmlspecialchars($article_data['featured_image']) ?>" alt="Featured Image">
    </div>
<?php endif; ?>

<?php if (!empty($article_data['image_source_name'])): ?>
    <div class="image-attribution" style="max-width: 850px; margin: 0 auto 30px auto;">
        <span>
            <strong>Source:</strong> 
            <?php if (!empty($article_data['image_source_url'])): ?>
                <a href="<?= $article_data['image_source_url'] ?>" target="_blank" rel="noopener">
                    <?= htmlspecialchars($article_data['image_source_name']) ?>
                </a>
            <?php else: ?>
                <?= htmlspecialchars($article_data['image_source_name']) ?>
            <?php endif; ?>
        </span>
        
        <?php if (!empty($article_data['image_author'])): ?>
            <span><strong>Photographer:</strong> <?= htmlspecialchars($article_data['image_author']) ?></span>
        <?php endif; ?>
    </div>
<?php endif; ?>

        <div class="article-body">
            <?= $article_data['content'] ?>
        </div>
    </article>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="#" class="footer-logo">FOOTSTATS</a>
                <p style="margin-top:20px; opacity: 0.6;">The home of deep-dive tactical analysis and real-time football intelligence.</p>
                <div class="social-icons">
                    <a href="https://facebook.com/zizu stats"><i class="fab fa-facebook"></i></a>
                    <a href="https://instagram.com/footstats14"><i class="fab fa-instagram"></i></a>
                    <a href="https://x.com/footstats"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>
            <div>
                <h4 style="color: var(--primary-color); text-transform: uppercase; font-size: 0.8rem;">Navigation</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="displayarticle.php">All Articles</a></li>
                    <li><a href="subscribe_page.php">Premium Access</a></li>
                </ul>
            </div>
            <div>
                <h4 style="color: var(--primary-color); text-transform: uppercase; font-size: 0.8rem;">Support</h4>
               <h4 class="footer-heading">Membership</h4>
                <ul class="footer-links">
                    <li><a href="subscribe_Page.php"><b>Subscribe Now</b></a></li>
                    <li><a href="#">Member Login</a></li>
                    <li><a href="#">Scouting Reports</a></li>
                </ul>
            </div>
        </div>
        <div style="text-align:center; padding-top:40px; border-top: 1px solid rgba(255,255,255,0.1); opacity: 0.4; font-size: 0.8rem;">
            &copy; <?= date('Y') ?> FootStats. Developed by Kayitareidne.
        </div>
    </div>
</footer>

<script>
    function toggleMenu() { document.getElementById('navMenu').classList.toggle('active'); }

    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        const isDark = document.body.classList.contains('dark-mode');
        localStorage.setItem('theme', isDark ? 'dark-mode' : 'light-mode');
        const icons = [document.getElementById('darkToggle'), document.querySelector('#darkToggleMobile i')];
        icons.forEach(icon => { if(icon) icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon'; });
    }

    if(localStorage.getItem('theme') === 'dark-mode') { 
        document.body.classList.add('dark-mode'); 
        document.getElementById('darkToggle').className = 'fas fa-sun';
    }
</script>
</body>
</html>