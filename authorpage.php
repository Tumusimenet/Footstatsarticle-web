<?php
require_once 'sessionprocess.php';
require_once 'connect.php'; 

// Ensure only authors can access this page
// if ($_SESSION['role'] !== 'author') { header("Location: login.php"); exit(); }

ini_set('display_errors', 1);
error_reporting(E_ALL);

$articles = [];
$errorMessage = '';
$successMessage = '';

// Check if we have the current author's ID from the session
$current_author_id = $_SESSION['author_id'] ?? null; 

if (isset($_GET['message'])) $successMessage = htmlspecialchars($_GET['message']);
if (isset($_GET['error'])) $errorMessage = htmlspecialchars($_GET['error']);

try {
    // Logic: Authors see ONLY their own articles.
    // They can see 'is_featured' status, but we won't provide buttons to change it.
    $stmt = $pdo->prepare("
        SELECT a.article_id, a.title, a.status, a.published_date, a.is_featured, au.name AS author_name
        FROM articles AS a
        JOIN authors AS au ON a.author_id = au.author_id
        WHERE a.author_id = ?
        ORDER BY a.published_date DESC
    ");
    $stmt->execute([$current_author_id]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $errorMessage = "Could not load your workspace. Please contact the administrator.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Writer Workspace | FootStats</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Playfair+Display:wght@900&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #20b2aa; /* Professional Teal */
            --dark-navy: #0f172a;
            --bg: #f8fafc;
            --white: #ffffff;
            --border: #e2e8f0;
            --text-main: #334155;
            --gold: #f59e0b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg); color: var(--text-main); line-height: 1.6; }

        .top-bar { 
            background: var(--dark-navy); color: white; padding: 15px 30px; 
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 4px solid var(--primary);
        }
        .logo { font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 900; letter-spacing: -1px; }
        
        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }

        /* Dashboard Hero */
        .welcome-hero { background: white; padding: 30px; border-radius: 12px; border: 1px solid var(--border); margin-bottom: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .welcome-hero h1 { font-family: 'Playfair Display', serif; font-size: 2rem; color: var(--dark-navy); }
        .welcome-hero p { color: var(--primary); font-weight: 700; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 1px; margin-bottom: 5px; }

        /* Navigation Grid */
        .nav-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; margin-bottom: 40px; }
        .nav-card { 
            background: white; padding: 20px; text-align: center; border-radius: 10px; 
            text-decoration: none; color: var(--dark-navy); font-weight: 700;
            border: 1px solid var(--border); transition: 0.3s;
            display: flex; flex-direction: column; gap: 10px;
        }
        .nav-card i { font-size: 1.5rem; color: var(--primary); }
        .nav-card:hover { transform: translateY(-5px); border-color: var(--primary); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .nav-card.logout { color: #ef4444; }
        .nav-card.logout i { color: #ef4444; }

        /* Main Content Table */
        .content-card { background: white; border-radius: 12px; border: 1px solid var(--border); overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table-header { padding: 20px; border-bottom: 1px solid var(--border); background: #fcfcfd; display: flex; justify-content: space-between; align-items: center;}
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px 20px; background: #f8fafc; font-size: 0.75rem; text-transform: uppercase; color: #64748b; letter-spacing: 0.05em; }
        td { padding: 18px 20px; border-top: 1px solid var(--border); font-size: 0.95rem; }
        
        /* Status Badges */
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.725rem; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 5px; }
        .badge-published { background: #dcfce7; color: #166534; }
        .badge-draft { background: #fef9c3; color: #854d0e; }
        .badge-featured { background: #fffbeb; color: var(--gold); border: 1px solid #fde68a; }

        /* Action Buttons */
        .btn-edit { 
            padding: 8px 16px; border-radius: 6px; text-decoration: none; 
            font-size: 0.85rem; font-weight: 600; transition: 0.2s; 
            background: var(--dark-navy); color: white; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-edit:hover { background: var(--primary); }

        /* Alert Messages */
        .msg { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .msg-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .msg-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 768px) {
            .nav-grid { grid-template-columns: 1fr 1fr; }
            th:nth-child(3), td:nth-child(3) { display: none; }
        }
    </style>
</head>
<body>

<header class="top-bar">
    <div class="logo">FOOTSTATS</div>
    <div class="user-info">
        <span style="font-size: 0.8rem; font-weight: 600;"><i class="fas fa-user-edit"></i> AUTHOR PANEL</span>
    </div>
</header>

<div class="container">
    
    <div class="welcome-hero">
        <p>Welcome back,</p>
        <h1><?= htmlspecialchars($_SESSION['author_name'] ?? 'Journalist') ?></h1>
    </div>

    <?php if ($errorMessage): ?>
        <div class="msg msg-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $errorMessage; ?></div>
    <?php endif; ?>
    <?php if ($successMessage): ?>
        <div class="msg msg-success"><i class="fas fa-check-circle"></i> <?php echo $successMessage; ?></div>
    <?php endif; ?>

    <nav class="nav-grid">
        <a href="article.php" class="nav-card">
            <i class="fas fa-plus-circle"></i> New Story
        </a>
        <a href="index.php" class="nav-card">
            <i class="fas fa-newspaper"></i> Today's News
        </a>
        <a href="viewauthors.php" class="nav-card">
            <i class="fas fa-users-viewfinder"></i> Team
        </a>
        <a href="authorslogout.php" class="nav-card logout">
            <i class="fas fa-sign-out-alt"></i> Sign Out
        </a>
    </nav>

    <div class="content-card">
        <div class="table-header">
            <h3 style="font-family: 'Playfair Display', serif; color: var(--dark-navy);">My Portfolio</h3>
            <span style="font-size: 0.75rem; color: #64748b;">Showing your latest submissions</span>
        </div>
        
        <?php if (empty($articles)): ?>
            <div style="padding: 60px; text-align: center; color: #94a3b8;">
                <i class="fas fa-feather-alt" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p>Your desk is empty. Ready to write your next big scoop?</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Title & Achievements</th>
                        <th>Status</th>
                        <th>Submission Date</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $article): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: var(--dark-navy); margin-bottom: 4px;">
                                    <?php echo htmlspecialchars($article['title']); ?>
                                </div>
                                <?php if ($article['is_featured']): ?>
                                    <span class="badge badge-featured"><i class="fas fa-star"></i> Featured by Admin</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower($article['status']) == 'published' ? 'published' : 'draft' ?>">
                                    <i class="fas <?= strtolower($article['status']) == 'published' ? 'fa-check-double' : 'fa-hourglass-start' ?>"></i>
                                    <?php echo htmlspecialchars($article['status']); ?>
                                </span>
                            </td>
                            <td style="color: #64748b; font-size: 0.85rem;">
                                <?php echo date('M j, Y', strtotime($article['published_date'])); ?>
                            </td>
                            <td style="text-align: right;">
                                <a href="editarticle.php?id=<?php echo $article['article_id']; ?>" class="btn-edit">
                                    <i class="fas fa-pen-fancy"></i> Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<footer style="text-align: center; padding: 50px 20px; color: #94a3b8; font-size: 0.75rem; letter-spacing: 1px;">
    &copy; <?= date('Y') ?> FOOTSTATS MEDIA GROUP | INTERNAL CMS
</footer>

</body>
</html>