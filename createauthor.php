<?php
session_start();
require_once 'connect.php';

// Redirect if already logged in
if (isset($_SESSION['author_id'])) {
    header("Location: authorpage.php");
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name'] ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $bio = trim($_POST['bio'] ?? '');
    
    // Default avatar if none uploaded
    $profilePicturePath = 'authors_profile_pics/default-avatar.png'; 

    if (empty($name) || empty($email) || empty($password)) {
        $message = "Please fill in all required fields.";
        $message_type = 'error';
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT author_id FROM authors WHERE email = ?");
            $stmt_check->execute([$email]);
            
            if ($stmt_check->rowCount() > 0) {
                $message = "This email is already registered.";
                $message_type = 'error';
            } else {
                // 1. Handle Profile Picture Upload
                if (isset($_FILES['profile_picture_file']) && $_FILES['profile_picture_file']['error'] === 0) {
                    $uploadDir = 'authors_profile_pics/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                    
                    $fileExt = strtolower(pathinfo($_FILES['profile_picture_file']['name'], PATHINFO_EXTENSION));
                    $fileName = uniqid('author_', true) . '.' . $fileExt;
                    $targetPath = $uploadDir . $fileName;

                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    if (in_array($fileExt, $allowed)) {
                        if (move_uploaded_file($_FILES['profile_picture_file']['tmp_name'], $targetPath)) {
                            $profilePicturePath = $targetPath;
                        }
                    }
                }

                // 2. Hash Password & Insert
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO authors (name, email, password, bio, profile_picture_url) VALUES (?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$name, $email, $hashedPassword, $bio, $profilePicturePath])) {
                    // Log them in immediately
                    $_SESSION['author_id'] = $pdo->lastInsertId();
                    $_SESSION['author_name'] = $name;
                    header("Location: authorpage.php");
                    exit();
                }
            }
        } catch (PDOException $e) {
            $message = "Database error. Please try again.";
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join the Team | FootStats Author Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --bg: #f8fafc; 
            --accent: #5e95cc; /* Matched to your previous blue theme */
            --dark: #0f172a; 
            --white: #ffffff; 
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); margin: 0; display: flex; min-height: 100vh; overflow-x: hidden; }

        .auth-container { display: grid; grid-template-columns: 1fr 1.2fr; width: 100%; }

        .brand-side { 
            background: var(--dark); color: white; padding: 60px; 
            display: flex; flex-direction: column; justify-content: center;
            background-image: linear-gradient(rgba(15, 23, 42, 0.85), rgba(15, 23, 42, 0.85)), url('amos2.jpg');
            background-size: cover; background-position: center;
        }

        .form-side { background: var(--white); padding: 40px; display: flex; align-items: center; justify-content: center; }
        .form-box { max-width: 450px; width: 100%; }

        /* AVATAR PREVIEW */
        .avatar-upload { position: relative; max-width: 120px; margin: 0 auto 30px; }
        .avatar-preview {
            width: 120px; height: 120px; border-radius: 50%; border: 4px solid var(--accent);
            overflow: hidden; background: #f1f5f9; display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        }
        .avatar-preview img { width: 100%; height: 100%; object-fit: cover; display: none; }
        .avatar-preview i { font-size: 3rem; color: #cbd5e1; }
        
        .file-input-label {
            position: absolute; bottom: 0; right: 0; background: var(--accent); color: white;
            width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            cursor: pointer; border: 3px solid white; transition: 0.3s;
        }
        .file-input-label:hover { transform: scale(1.1); background: #4a7ab0; }

        /* FORM ELEMENTS */
        .input-group { margin-bottom: 15px; }
        label { display: block; font-weight: 700; font-size: 0.75rem; color: #64748b; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
        .form-control {
            width: 100%; padding: 12px; border-radius: 10px; border: 2px solid #e2e8f0;
            font-family: inherit; transition: 0.3s; box-sizing: border-box; font-size: 0.95rem;
        }
        .form-control:focus { border-color: var(--accent); outline: none; box-shadow: 0 0 0 4px rgba(94, 149, 204, 0.1); }

        .btn-reg {
            background: var(--accent); color: white; border: none; padding: 16px;
            border-radius: 12px; font-weight: 800; width: 100%; cursor: pointer; margin-top: 15px;
            transition: 0.3s; letter-spacing: 1px;
        }
        .btn-reg:hover { background: #4a7ab0; transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(94, 149, 204, 0.4); }

        .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.85rem; font-weight: 600; text-align: center; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        @media (max-width: 1000px) { 
            .auth-container { grid-template-columns: 1fr; } 
            .brand-side { display: none; } 
            .form-side { padding: 20px; }
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <aside class="brand-side">
            <h1 style="font-size: 3.5rem; font-weight: 800; margin: 0;">FootStats <span style="color:var(--accent)">Elite</span>.</h1>
            <p style="font-size: 1.2rem; color: #cbd5e1; margin-top: 20px; line-height: 1.6;">
                The world is waiting for your tactical analysis. Join our network of professional football writers.
            </p>
            <div style="margin-top: 40px; display: flex; gap: 30px;">
                <div><div style="font-size: 1.8rem; font-weight: 800;">200K+</div><div style="font-size: 0.85rem; opacity: 0.7;">Readers</div></div>
                <div style="border-left: 1px solid rgba(255,255,255,0.2); padding-left: 30px;">
                    <div style="font-size: 1.8rem; font-weight: 800;">Global</div><div style="font-size: 0.85rem; opacity: 0.7;">Coverage</div>
                </div>
            </div>
        </aside>

        <section class="form-side">
            <div class="form-box">
                <h2 style="font-weight: 800; font-size: 1.8rem; margin-bottom: 5px;">Join the Squad</h2>
                <p style="color: #64748b; margin-bottom: 30px;">Create your professional author profile.</p>

                <?php if($message): ?>
                    <div class="alert alert-<?= $message_type ?>"><?= $message ?></div>
                <?php endif; ?>

                <form action="createauthor.php" method="POST" enctype="multipart/form-data">
                    <div class="avatar-upload">
                        <div class="avatar-preview" id="imagePreview">
                            <i class="fas fa-user"></i>
                            <img src="" alt="Preview">
                        </div>
                        <label for="profile_pic" class="file-input-label">
                            <i class="fas fa-camera"></i>
                        </label>
                        <input type="file" name="profile_picture_file" id="profile_pic" hidden accept="image/*">
                    </div>

                    <div class="input-group">
                        <label>Display Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Zidane Kayitare" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="zidane@footstats.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="input-group">
                        <label>Professional Bio</label>
                        <textarea name="bio" class="form-control" rows="3" placeholder="Tactical analyst specializing in European leagues..."><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn-reg">CREATE ACCOUNT</button>
                    
                    <p style="text-align: center; margin-top: 25px; font-size: 0.9rem; color: #64748b;">
                        Already an author? <a href="authorslogin.php" style="color: var(--accent); font-weight: 700; text-decoration: none;">Sign In</a>
                    </p>
                </form>
            </div>
        </section>
    </div>

    <script>
        // Live Preview Logic
        document.getElementById('profile_pic').addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                const previewContainer = document.getElementById('imagePreview');
                const previewImg = previewContainer.querySelector('img');
                const previewIcon = previewContainer.querySelector('i');

                reader.addEventListener('load', function() {
                    previewImg.setAttribute('src', this.result);
                    previewImg.style.display = 'block';
                    previewIcon.style.display = 'none';
                });
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>