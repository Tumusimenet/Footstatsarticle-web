<?php
require_once 'connect.php';
session_start();

// 1. Get the Author ID from the URL
$author_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Initialize $articles as an empty array so count() doesn't crash
$articles = []; 
$author = null;

if ($author_id) {
    try {
        // 2. Fetch Author Details
        $stmt_author = $pdo->prepare("SELECT name, bio, profile_picture_url FROM authors WHERE author_id = ?");
        $stmt_author->execute([$author_id]);
        $author = $stmt_author->fetch(PDO::FETCH_ASSOC);

        if ($author) {
            // 3. Fetch all articles using YOUR specific column names:
            // 'published_date' instead of 'date_published'
            // 'featured_image' instead of 'image_url'
            $stmt_articles = $pdo->prepare("SELECT article_id, title, content, excerpt, published_date, featured_image FROM articles WHERE author_id = ? ORDER BY published_date DESC");
            $stmt_articles->execute([$author_id]);
            $articles = $stmt_articles->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        // Log the error but keep $articles as an empty array
        error_log("Database error: " . $e->getMessage());
    }
}

// Redirect if no author was found at all
if (!$author) {
    header("Location: viewauthors.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($author['name']) ?> | FootStats Articles</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --bg: #0f172a; 
            --card-bg: #1e293b;
            --accent: #5e95cc; 
            --white: #ffffff;
            --text-muted: #94a3b8;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--white); margin: 0; }
        .container { max-width: 1000px; margin: 0 auto; padding: 40px 20px; }

        /* AUTHOR PROFILE HEADER */
        .profile-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 40px;
            border-radius: 24px;
            border: 1px solid rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 50px;
        }
        .profile-pic-large {
            width: 120px; height: 120px; border-radius: 50%;
            object-fit: cover; border: 4px solid var(--accent);
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
        }
        .profile-info h1 { margin: 0; font-size: 2.2rem; font-weight: 800; }
        .profile-info p { color: var(--text-muted); line-height: 1.6; margin-top: 10px; max-width: 600px; }

        /* ARTICLES GRID */
        .section-title { font-size: 1.2rem; text-transform: uppercase; letter-spacing: 2px; color: var(--accent); margin-bottom: 25px; display: block; }
        
        .article-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
        
        .article-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            transition: 0.3s;
            border: 1px solid rgba(255,255,255,0.05);
            text-decoration: none;
            color: inherit;
        }
        .article-card:hover { transform: translateY(-5px); border-color: var(--accent); }
        
        .article-img { width: 100%; height: 180px; object-fit: cover; }
        
        .article-content { padding: 20px; }
        .article-date { font-size: 0.75rem; color: var(--accent); font-weight: 700; text-transform: uppercase; }
        .article-title { font-size: 1.2rem; font-weight: 700; margin: 10px 0; line-height: 1.4; }
        .article-excerpt { font-size: 0.9rem; color: var(--text-muted); line-height: 1.5; }

        .empty-state { text-align: center; padding: 60px; color: var(--text-muted); }
        .back-link { color: var(--accent); text-decoration: none; font-weight: 600; margin-bottom: 20px; display: inline-block; }

        @media (max-width: 600px) {
            .profile-header { flex-direction: column; text-align: center; padding: 20px; }
            .article-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="container">
    <a href="editorsviewauthors.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Authors</a>

    <header class="profile-header">
        <img src="<?= !empty($author['profile_picture_url']) ? htmlspecialchars($author['profile_picture_url']) : 'authors_profile_pics/default-avatar.png' ?>" class="profile-pic-large">
        <div class="profile-info">
            <h1><?= htmlspecialchars($author['name']) ?></h1>
            <p><?= nl2br(htmlspecialchars($author['bio'])) ?></p>
        </div>
    </header>

    <span class="section-title">Published Articles (<?= count($articles) ?>)</span>

   <div class="article-grid">
    <?php foreach ($articles as $art): ?>
        <a href="view_article.php?id=<?= $art['article_id'] ?>" class="article-card">
            <?php if (!empty($art['featured_image'])): ?>
                <img src="<?= htmlspecialchars($art['featured_image']) ?>" class="article-img">
            <?php endif; ?>
            
            <div class="article-content">
                <span class="article-date"><?= date('M d, Y', strtotime($art['published_date'])) ?></span>
                <h3 class="article-title"><?= htmlspecialchars($art['title']) ?></h3>
                
                <p class="article-excerpt">
                    <?php 
                        // If excerpt is NULL, take first 100 characters of content
                        $preview = !empty($art['excerpt']) ? $art['excerpt'] : $art['content'];
                        echo htmlspecialchars(substr(strip_tags($preview), 0, 100)) . '...';
                    ?>
                </p>
            </div>
        </a>
    <?php endforeach; ?>
</div>
</div>

</body>
</html>