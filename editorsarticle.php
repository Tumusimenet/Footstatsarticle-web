<?php
require_once 'connect.php'; 
session_start();

// Fetch authors
$authors = [];
try {
    $stmt_authors = $pdo->query("SELECT author_id, name FROM authors ORDER BY name ASC");
    $authors = $stmt_authors->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching authors: " . $e->getMessage());
}

// Fetch categories
$categories = [];
try {
    $stmt_categories = $pdo->query("SELECT category_id, name FROM categories ORDER BY name ASC");
    $categories = $stmt_categories->fetchAll();
} catch (PDOException $e) {
    error_log("Error fetching categories: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compose Story | FootStats Engine</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Playfair+Display:wght@900&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tiny.cloud/1/heqw16bqq69aw7ityi4qjaxdl8fnmza40d1eiw9joybevkl4/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

    <style>
        :root {
            --primary: #20b2aa;
            --dark-navy: #0f172a;
            --bg: #f1f5f9;
            --white: #ffffff;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg); color: #334155; padding-bottom: 50px; }

        /* Navigation Header */
        .admin-nav { 
            background: var(--dark-navy); padding: 15px 0; color: white; 
            margin-bottom: 40px; border-bottom: 4px solid var(--primary);
        }
        .nav-container { max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .nav-logo { font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 900; color: white; text-decoration: none; }
        
        .container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        
        /* Form Card */
        .editor-card { 
            background: var(--white); border-radius: 12px; padding: 40px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: 1px solid var(--border);
        }

        h1 { font-family: 'Playfair Display', serif; font-size: 2.2rem; color: var(--dark-navy); margin-bottom: 30px; }

        .form-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; }

        label { display: block; margin-bottom: 8px; font-weight: 700; font-size: 0.85rem; text-transform: uppercase; color: #64748b; }
        
        input[type="text"], select, textarea {
            width: 100%; padding: 12px; margin-bottom: 20px;
            border: 1px solid var(--border); border-radius: 6px;
            font-family: inherit; font-size: 1rem; transition: 0.3s;
        }
        input:focus, select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(32, 178, 170, 0.1); }

        /* Category Checklist */
        .category-box { 
            background: #f8fafc; border: 1px solid var(--border); 
            padding: 15px; border-radius: 6px; max-height: 200px; overflow-y: auto; 
        }
        .category-item { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 0.9rem; cursor: pointer; }
        
        .btn-submit {
            background: var(--primary); color: white; border: none;
            padding: 15px 30px; border-radius: 6px; font-weight: 800;
            font-size: 1rem; cursor: pointer; transition: 0.3s; width: 100%;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-submit:hover { background: #1a948e; transform: translateY(-2px); }

        .goback { 
            display: inline-flex; align-items: center; gap: 8px;
            color: #64748b; text-decoration: none; font-weight: 600; margin-bottom: 20px; transition: 0.3s;
        }
        .goback:hover { color: var(--primary); }

        .error-message { 
            background: #fee2e2; color: #991b1b; padding: 15px; 
            border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #ef4444;
        }

        /* TinyMCE adjustment */
        .tox-tinymce { border-radius: 8px !important; border: 1px solid var(--border) !important; }

        .main-footer { background: var(--dark-navy); color: white; padding: 40px 0; margin-top: 60px; text-align: center; }
        .footer-nav { list-style: none; display: flex; justify-content: center; gap: 20px; margin-top: 15px; }
        .footer-nav a { color: #94a3b8; text-decoration: none; font-size: 0.8rem; }
    </style>
</head>
<body>

<header class="admin-nav">
    <div class="nav-container">
        <a href="index.php" class="nav-logo">FOOTSTATS</a>
        <span style="font-size: 0.8rem; opacity: 0.7; font-weight: 700;">ARTICLE ENGINE v2.0</span>
    </div>
</header>

<div class="container">
    <a href="managearticle.php" class="goback"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    
    <div class="editor-card">
        <h1>Create New Article</h1>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="error-message"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>

        <form action="process_article.php" method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="main-fields">
                    <div class="form-group">
                        <label for="title">Headline</label>
                        <input type="text" id="title" name="title" placeholder="Enter a catchy title..." required>
                    </div>

                    <div class="form-group">
                        <label for="content">Article Content</label>
                        <textarea id="content" name="content" style="height: 500px;"></textarea> 
                    </div>
                </div>

                <div class="meta-fields">
                    <div class="form-group">
                        <label for="author_id">Assigned Author</label>
                        <select id="author_id" name="author_id" required>
                            <option value="">Select Author</option>
                            <?php foreach ($authors as $author): ?>
                                <option value="<?php echo htmlspecialchars($author['author_id']); ?>">
                                    <?php echo htmlspecialchars($author['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Categories</label>
                        <div class="category-box">
                            <?php if (empty($categories)): ?>
                                <p style="font-size: 0.8rem; color: #94a3b8;">No categories available.</p>
                            <?php else: ?>
                                <?php foreach ($categories as $category): ?>
                                    <label class="category-item">
                                        <input type="checkbox" name="categories[]" value="<?php echo htmlspecialchars($category['category_id']); ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr style="margin: 20px 0; border: 0; border-top: 1px solid var(--border);">

                    <label>Featured Image Info</label>
                    <div class="form-group">
                        <input type="text" name="image_source_url" placeholder="Image URL (Source)">
                        <input type="text" name="image_source_name" placeholder="Source Name (e.g. Getty)">
                        <input type="text" name="image_author" placeholder="Photographer Name">
                    </div>

                    <button type="submit" class="btn-submit">Publish Article</button>
                </div>
            </div>
        </form>
    </div>
</div>

<footer class="main-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> FootStats Management Console.</p>
        <ul class="footer-nav">
            <li><a href="#">Security</a></li>
            <li><a href="#">Terms of Service</a></li>
            <li><a href="#">Help Desk</a></li>
        </ul>
    </div>
</footer>

<script>
    tinymce.init({
        selector: '#content',
        plugins: ['anchor', 'autolink', 'charmap', 'codesample', 'emoticons', 'image', 'link', 'lists', 'media', 'searchreplace', 'table', 'visualblocks', 'wordcount'],
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
        height: 600,
        branding: false,
        automatic_uploads: true,
        images_upload_url: 'upload_editor_image.php',
        images_reuse_filename: false,
        file_picker_types: 'image',
        file_picker_callback: function(cb, value, meta) {
            var input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/*');
            input.onchange = function() {
                var file = this.files[0];
                var reader = new FileReader();
                reader.onload = function () {
                    var id = 'blobid' + (new Date()).getTime();
                    var blobCache = tinymce.activeEditor.editorUpload.blobCache;
                    var base64 = reader.result.split(',')[1];
                    var blobInfo = blobCache.create(id, file, base64);
                    blobCache.add(blobInfo);
                    cb(blobInfo.blobUri(), { title: file.name });
                };
                reader.readAsDataURL(file);
            };
            input.click();
        },
        paste_data_images: true
    });
</script>

</body>
</html>