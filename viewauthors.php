<?php
require_once 'connect.php'; 
session_start();

// Protection: Only logged-in authors can see the directory
if (!isset($_SESSION['author_id'])) {
    header("Location: authorslogin.php");
    exit();
}

$authors = [];
$errorMessage = '';

try {
    // UPDATED QUERY: Counts articles for each author using a LEFT JOIN
    $sql = "SELECT a.author_id, a.name, a.email, a.bio, a.profile_picture_url, 
            COUNT(art.article_id) as article_count 
            FROM authors a 
            LEFT JOIN articles art ON a.author_id = art.author_id 
            GROUP BY a.author_id 
            ORDER BY article_count DESC";
            
    $stmt = $pdo->query($sql);
    $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $errorMessage = "Error loading authors list.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Author Directory | FootStats Elite</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --bg: #0f172a; 
            --card-bg: #1e293b;
            --accent: #5e95cc; 
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg); 
            color: var(--text-main);
            margin: 0;
            padding: 40px 20px;
        }

        .container { max-width: 1100px; margin: 0 auto; }

        /* HEADER SECTION */
        .header-flex { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 40px; 
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 20px;
        }
        h1 { font-size: 2rem; font-weight: 800; margin: 0; }
        h1 span { color: var(--accent); }

        .nav-links a {
            color: var(--text-main);
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            background: rgba(255,255,255,0.05);
            font-weight: 600;
            font-size: 0.9rem;
            margin-left: 10px;
            transition: 0.3s;
        }
        .nav-links a:hover { background: var(--accent); }

        /* TABLE STYLING */
        .table-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255,255,255,0.05);
        }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { 
            background: rgba(0,0,0,0.2); 
            padding: 20px; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            color: var(--text-muted);
        }
        td { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }

        /* AUTHOR INFO */
        .author-info { display: flex; align-items: center; gap: 15px; }
        .profile-pic { 
            width: 45px; height: 45px; border-radius: 50%; 
            object-fit: cover; border: 2px solid var(--accent);
        }
        .author-name { font-weight: 700; display: block; }
        .author-email { font-size: 0.8rem; color: var(--text-muted); }

        /* STATS BADGE */
        .badge {
            background: rgba(94, 149, 204, 0.1);
            color: var(--accent);
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .bio-text { color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; max-width: 300px; }

        .view-btn {
            color: var(--accent);
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .view-btn:hover { text-decoration: underline; }

        /* FOOTER */
        .main-footer { text-align: center; margin-top: 60px; color: var(--text-muted); font-size: 0.85rem; }

        @media (max-width: 768px) {
            .bio-text, th:nth-child(3), td:nth-child(3) { display: none; }
            .header-flex { flex-direction: column; gap: 20px; text-align: center; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-flex">
            <h1>FootStats <span>Authors</span></h1>
            <div class="nav-links">
                <a href="authorpage.php"><i class="fas fa-file-alt"></i> My Panel</a>
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
            </div>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>Author</th>
                        <th>Articles</th>
                        <th>Biography</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($authors as $author): ?>
                    <tr>
                        <td>
                            <div class="author-info">
                                <img src="<?= !empty($author['profile_picture_url']) ? htmlspecialchars($author['profile_picture_url']) : 'authors_profile_pics/default-avatar.png' ?>" class="profile-pic">
                                <div>
                                    <span class="author-name"><?= htmlspecialchars($author['name']) ?></span>
                                    <span class="author-email"><?= htmlspecialchars($author['email']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="badge">
                                <i class="fas fa-pen-nib"></i>
                                <?= $author['article_count'] ?>
                            </div>
                        </td>
                        <td>
                            <div class="bio-text">
                                <?= htmlspecialchars(substr($author['bio'], 0, 80)) . (strlen($author['bio']) > 80 ? '...' : '') ?>
                            </div>
                        </td>
                        <td>
                            <a href="author_articles.php?id=<?= $author['author_id'] ?>" class="view-btn">
                                View Articles <i class="fas fa-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <footer class="main-footer">
            <p>&copy; 2026 FootStats Elite. Built for the beautiful game.</p>
        </footer>
    </div>

</body>
</html>