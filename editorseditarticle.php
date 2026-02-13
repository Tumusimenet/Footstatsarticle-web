<?php
require_once 'connect.php';
session_start();

// --- SECURITY CHECK ---
if (!isset($_SESSION['author_id'])) {
    header("Location: authorslogin.php");
    exit();
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

$article_id = (int)($_GET['id'] ?? 0);

if ($article_id === 0) {
    header("Location: managearticle.php?error=" . urlencode("No article ID provided."));
    exit();
}

try {
    // Fetch authors for dropdown
    $authors = $pdo->query("SELECT author_id, name FROM authors ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all categories
    $categories = $pdo->query("SELECT category_id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Fetch the article details (Using YOUR column names: featured_image, content, etc.)
    $stmt_article = $pdo->prepare("SELECT article_id, title, content, author_id, status, featured_image FROM articles WHERE article_id = ?");
    $stmt_article->execute([$article_id]);
    $article_data = $stmt_article->fetch(PDO::FETCH_ASSOC);

    if (!$article_data) {
        header("Location: managearticle.php?error=" . urlencode("Article not found."));
        exit();
    }

    // Fetch selected categories
    $stmt_selected = $pdo->prepare("SELECT category_id FROM article_categories WHERE article_id = ?");
    $stmt_selected->execute([$article_id]);
    $selected_categories = $stmt_selected->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    header("Location: managearticle.php?error=" . urlencode("Database error: " . $e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Article | FootStats Elite</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tiny.cloud/1/heqw16bqq69aw7ityi4qjaxdl8fnmza40d1eiw9joybevkl4/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    
    <style>
        :root { 
            --bg: #0f172a; 
            --card-bg: #1e293b;
            --accent: #5e95cc; 
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --input-bg: #0f172a;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg); 
            color: var(--text-main);
            margin: 0;
            padding: 40px 20px;
        }

        .container { max-width: 900px; margin: 0 auto; }

        /* Header Navigation */
        .header-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .btn-back {
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-back:hover { color: var(--accent); }

        /* Form Card */
        .edit-card {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.05);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
        }

        h1 { font-size: 1.8rem; font-weight: 800; margin-bottom: 30px; }
        h1 span { color: var(--accent); }

        .form-group { margin-bottom: 25px; }
        label { display: block; margin-bottom: 10px; font-weight: 600; color: var(--text-muted); font-size: 0.9rem; }

        input[type="text"], select, textarea {
            width: 100%;
            padding: 12px 15px;
            background: var(--input-bg);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            color: white;
            font-family: inherit;
            font-size: 1rem;
            box-sizing: border-box;
        }

        input:focus, select:focus { border-color: var(--accent); outline: none; }

        /* Category Checkboxes */
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            background: var(--input-bg);
            padding: 15px;
            border-radius: 10px;
        }
        .category-item { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; }

        /* Image Preview */
        .preview-box {
            margin-bottom: 15px;
            padding: 10px;
            background: var(--bg);
            border-radius: 12px;
            display: inline-block;
        }
        .preview-box img { max-width: 300px; border-radius: 8px; display: block; }

        /* Submit Button */
        .btn-submit {
            background: var(--accent);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            width: 100%;
            transition: 0.3s;
            margin-top: 20px;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 15px rgba(94, 149, 204, 0.3); }

        /* TinyMCE Dark Overrides */
        .tox-tinymce { border-radius: 10px !important; border: 1px solid rgba(255,255,255,0.1) !important; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-nav">
        <a href="managearticle.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Articles</a>
        <a href="article.php" class="btn-back"><i class="fas fa-plus"></i> New Article</a>
    </div>

    <div class="edit-card">
        <h1>Edit <span>Article</span></h1>

        <form action="updatearticle.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="article_id" value="<?= $article_data['article_id'] ?>">

            <div class="form-group">
                <label for="title">Article Title</label>
                <input type="text" id="title" name="title" value="<?= htmlspecialchars($article_data['title']) ?>" required>
            </div>

            <div class="form-group">
                <label for="author_id">Author</label>
                <select id="author_id" name="author_id" required>
                    <?php foreach ($authors as $author): ?>
                        <option value="<?= $author['author_id'] ?>" <?= ($author['author_id'] == $article_data['author_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($author['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Categories</label>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-item">
                            <input type="checkbox" name="categories[]" value="<?= $category['category_id'] ?>" 
                                <?= in_array($category['category_id'], $selected_categories) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="status">Publication Status</label>
                <select id="status" name="status" required>
                    <option value="draft" <?= ($article_data['status'] == 'draft') ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= ($article_data['status'] == 'published') ? 'selected' : '' ?>>Published</option>
                    <option value="archived" <?= ($article_data['status'] == 'archived') ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>

            <div class="form-group">
                <label for="featured_image">Featured Image URL</label>
                <?php if (!empty($article_data['featured_image'])): ?>
                    <div class="preview-box">
                        <img src="<?= htmlspecialchars($article_data['featured_image']) ?>" alt="Current">
                    </div>
                <?php endif; ?>
                <input type="text" id="featured_image" name="featured_image" value="<?= htmlspecialchars($article_data['featured_image'] ?? '') ?>" placeholder="https://example.com/image.jpg">
            </div>

            <div class="form-group">
                <label for="content">Article Content</label>
                <textarea id="content" name="content"><?= $article_data['content'] ?></textarea>
            </div>

            <button type="submit" class="btn-submit">Update Article Details</button>
        </form>
    </div>
</div>

<script>
    tinymce.init({
        selector: '#content',
        skin: "oxide-dark",
        content_css: "dark",
        height: 500,
        plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
        toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image emoticons',
        automatic_uploads: true,
        images_upload_url: 'upload_editor_image.php',
    });
</script>

</body>
</html>