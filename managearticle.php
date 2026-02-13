<?php
require_once 'connect.php'; 
session_start();

// Authentication placeholder - Enable this when ready
// if (!isset($_SESSION['author_id'])) { header("Location: login.php"); exit(); }

ini_set('display_errors', 1);
error_reporting(E_ALL);

$articles = [];
$stats = ['total' => 0, 'featured' => 0, 'published' => 0];
$errorMessage = $_GET['error'] ?? '';
$successMessage = $_GET['message'] ?? '';

try {
    // 1. Fetch Articles
    $stmt = $pdo->query("
        SELECT a.article_id, a.title, a.status, a.published_date, a.is_featured, au.name AS author_name 
        FROM articles AS a 
        JOIN authors AS au ON a.author_id = au.author_id 
        ORDER BY a.published_date DESC
    ");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Simple Analytics (Calculated from the fetched array)
    $stats['total'] = count($articles);
    foreach ($articles as $art) {
        if ($art['is_featured']) $stats['featured']++;
        if ($art['status'] === 'published') $stats['published']++;
    }

} catch (PDOException $e) {
    $errorMessage = "Database Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Console | FootStats</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Playfair+Display:wght@900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #20b2aa;
            --dark-navy: #0f172a;
            --sidebar-bg: #1e293b;
            --body-bg: #f8fafc;
            --text-main: #334155;
            --white: #ffffff;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--body-bg); color: var(--text-main); display: flex; }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 280px; height: 100vh; background: var(--dark-navy);
            color: white; position: fixed; padding: 40px 20px;
            display: flex; flex-direction: column;
        }
        .sidebar h2 { font-family: 'Playfair Display', serif; color: var(--primary); font-size: 1.8rem; margin-bottom: 40px; text-align: center; }
        .nav-link {
            color: #cbd5e1; text-decoration: none; padding: 12px 15px;
            border-radius: 8px; margin-bottom: 10px; display: flex; align-items: center; gap: 12px;
            font-weight: 600; transition: 0.3s;
        }
        .nav-link:hover, .nav-link.active { background: var(--primary); color: white; }

        /* --- MAIN CONTENT --- */
        .main-wrapper { flex: 1; margin-left: 280px; padding: 40px; }
        
        .welcome-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .welcome-header h1 { font-size: 1.5rem; font-weight: 800; color: var(--dark-navy); }

        /* --- ANALYTICS CARDS --- */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card {
            background: white; padding: 25px; border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-bottom: 4px solid var(--primary);
        }
        .stat-card h3 { font-size: 0.8rem; text-transform: uppercase; color: #64748b; margin-bottom: 10px; }
        .stat-card .number { font-size: 2rem; font-weight: 800; color: var(--dark-navy); }

        /* --- TABLE STYLING --- */
        .content-card { background: white; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .table-header { padding: 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8fafc; padding: 15px; text-align: left; font-size: 0.75rem; text-transform: uppercase; color: #64748b; letter-spacing: 1px; }
        td { padding: 18px 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        tr:hover { background: #fcfcfc; }

        /* --- BUTTONS & BADGES --- */
        .btn { padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; cursor: pointer; border: none; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { opacity: 0.9; transform: translateY(-2px); }
        
        .status-pill { padding: 4px 12px; border-radius: 20px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; }
        .status-published { background: #dcfce7; color: #166534; }
        .status-featured { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

        .action-icons a, .action-icons button { color: #64748b; margin-right: 15px; background: none; border: none; cursor: pointer; font-size: 1.1rem; }
        .action-icons a:hover { color: var(--primary); }
        .delete-btn:hover { color: #ef4444 !important; }

        @media (max-width: 1024px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .sidebar h2, .nav-link span { display: none; }
            .main-wrapper { margin-left: 80px; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <h2>FS</h2>
    <nav>
        <a href="managearticle.php" class="nav-link active"><i class="fas fa-chart-line"></i> <span>Dashboard</span></a>
        <a href="editorsarticle.php" class="nav-link"><i class="fas fa-plus-circle"></i> <span>New Article</span></a>
        <a href="index.php" class="nav-link"><i class="fas fa-globe"></i> <span>View Website</span></a>
        <a href="editorsviewauthors.php" class="nav-link"><i class="fas fa-users"></i> <span>Writers</span></a>
        <a href="logout.php" class="nav-link" style="margin-top: 50px; color: #fca5a5;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
    </nav>
</aside>

<main class="main-wrapper">
    <header class="welcome-header">
        <div>
            <h1>Article Management</h1>
            <p style="color: #64748b;">Welcome back, <?= htmlspecialchars($_SESSION['author_name'] ?? 'Editor') ?></p>
        </div>
        <a href="article.php" class="btn btn-primary"><i class="fas fa-pen-nib"></i> Write Article</a>
    </header>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Articles</h3>
            <div class="number"><?= $stats['total'] ?></div>
        </div>
        <div class="stat-card" style="border-color: #3b82f6;">
            <h3>Published</h3>
            <div class="number"><?= $stats['published'] ?></div>
        </div>
        <div class="stat-card" style="border-color: #f59e0b;">
            <h3>Featured Stories</h3>
            <div class="number"><?= $stats['featured'] ?></div>
        </div>
    </div>

    <?php if ($successMessage): ?>
        <div style="background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">
            <i class="fas fa-check-circle"></i> <?= $successMessage ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <div class="table-header">
            <h2 style="font-size: 1.1rem;">Recent Stories</h2>
            <div style="font-size: 0.8rem; color: #64748b;">Showing all entries</div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Article</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                <tr>
                    <td>
                        <div style="font-weight: 700; color: var(--dark-navy);"><?= htmlspecialchars($article['title']) ?></div>
                        <?php if($article['is_featured']): ?>
                            <span class="status-pill status-featured" style="font-size: 0.6rem;">Featured</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($article['author_name']) ?></td>
                    <td>
                        <span class="status-pill status-published"><?= htmlspecialchars($article['status']) ?></span>
                    </td>
                    <td style="color: #64748b;"><?= date('M d, Y', strtotime($article['published_date'])) ?></td>
                    <td class="action-icons">
                        <a href="editarticle.php?id=<?= $article['article_id'] ?>" title="Edit"><i class="fas fa-edit"></i></a>
                        
                        <form action="set_featured.php" method="POST" style="display:inline;">
                            <input type="hidden" name="article_id" value="<?= $article['article_id'] ?>">
                            <button type="submit" style="color: <?= $article['is_featured'] ? '#f59e0b' : '#cbd5e1' ?>;">
                                <i class="fas fa-star"></i>
                            </button>
                        </form>

                        <form action="deletearticle.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this article?');">
                            <input type="hidden" name="article_id" value="<?= $article['article_id'] ?>">
                            <button type="submit" class="delete-btn"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

</body>
</html>