<?php
// authorslogin.php
require_once 'connect.php'; 
session_start();

// 1. If already logged in, skip the login page and go to the panel
if (isset($_SESSION['author_id'])) {
    header("Location: authorpage.php");
    exit();
}

$errorMessage = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT author_id, name, password FROM authors WHERE email = ?");
        $stmt->execute([$email]);
        $author = $stmt->fetch();

        if ($author && password_verify($password, $author['password'])) {
            // Success! Set session and go to the dashboard
            session_regenerate_id(true);
            $_SESSION['author_id'] = $author['author_id'];
            $_SESSION['author_name'] = $author['name'];
            
            header("Location: authorpage.php");
            exit();
        } else {
            $errorMessage = "Invalid email or password.";
        }
    } catch (PDOException $e) {
        $errorMessage = "System error. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Author Login | FootStats</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .login-box { background: #1e293b; padding: 40px; border-radius: 12px; width: 100%; max-width: 350px; border: 1px solid #334155; }
        h2 { color: white; text-align: center; margin-bottom: 25px; }
        label { color: #94a3b8; display: block; margin-bottom: 8px; font-size: 0.9rem; }
        input { width: 100%; padding: 12px; margin-bottom: 20px; border-radius: 6px; border: 1px solid #334155; background: #0f172a; color: white; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #20b2aa; border: none; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; }
        .error { color: #f87171; text-align: center; margin-bottom: 15px; font-size: 0.85rem; }
        .footer { text-align: center; margin-top: 20px; font-size: 0.8rem; color: #64748b; }
        .footer a { color: #20b2aa; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Author Login</h2>
        <?php if ($errorMessage): ?> <div class="error"><?= $errorMessage ?></div> <?php endif; ?>
        <form method="POST">
            <label>Email Address</label>
            <input type="email" name="email" required>
            <label>Password</label>
            <input type="password" name="password" required>
            <a href="forgot_password.php" style="font-size: 0.7rem; color: #94a3b8; text-decoration: none;">Forgot?</a>
            <button type="submit">Sign In</button>
        </form>
        <div class="footer">
            <a href="createauthor.php">Register</a> | <a href="index.php">Back to Site</a>
        </div>
    </div>
</body>
</html>