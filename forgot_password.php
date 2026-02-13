<?php
session_start();
require_once 'connect.php'; 

$message = '';
$messageClass = '';
$emailFound = false;
$targetEmail = '';

// STEP 1: Check if email exists
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['check_email'])) {
    $email = trim($_POST['email'] ?? '');

    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT author_id FROM authors WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetch()) {
            $emailFound = true;
            $targetEmail = $email;
            $message = "Account verified. Please enter your new password below.";
            $messageClass = "success";
        } else {
            $message = "No account found with that email address.";
            $messageClass = "error";
        }
    } else {
        $message = "Please enter a valid email address.";
        $messageClass = "error";
    }
}

// STEP 2: Update the password
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reset_password'])) {
    $new_pass = $_POST['new_password'] ?? '';
    $email = $_POST['confirmed_email'] ?? '';

    if (strlen($new_pass) < 6) {
        $message = "Password must be at least 6 characters long.";
        $messageClass = "error";
        $emailFound = true; // Keep the password field visible
        $targetEmail = $email;
    } else {
        // Hash the password for security
        $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);
        
        $updateStmt = $pdo->prepare("UPDATE authors SET password = :pass WHERE email = :email");
        if ($updateStmt->execute([':pass' => $hashed_password, ':email' => $email])) {
            $message = "Password updated successfully! You can now login.";
            $messageClass = "success";
            // Optional: redirect to login after 2 seconds
            header("refresh:2;url=authorslogin.php");
        } else {
            $message = "Something went wrong. Please try again.";
            $messageClass = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery | FootStats Elite</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --accent: #5e95cc; 
            --bg: #0f172a; 
            --card-bg: #1e293b;
            --text-muted: #94a3b8;
        }
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: var(--bg); 
            height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0;
            color: white;
        }

        .card { 
            background: var(--card-bg); 
            padding: 40px; border-radius: 24px; 
            border: 1px solid rgba(255,255,255,0.05);
            width: 100%; max-width: 400px; text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .icon-circle {
            width: 70px; height: 70px; background: rgba(94, 149, 204, 0.1);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px; color: var(--accent); font-size: 1.8rem;
        }

        h2 { font-weight: 800; margin-bottom: 10px; font-size: 1.5rem; }
        p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px; }

        .message { padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: 0.85rem; font-weight: 600; }
        .error { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid #ef4444; }
        .success { background: rgba(94, 149, 204, 0.15); color: #93c5fd; border: 1px solid var(--accent); }

        .input-group { margin-bottom: 20px; text-align: left; }
        label { display: block; margin-bottom: 8px; font-size: 0.8rem; font-weight: 600; color: var(--text-muted); }

        input { 
            width: 100%; padding: 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); 
            background: #0f172a; color: white; box-sizing: border-box; font-size: 1rem;
        }
        input:focus { border-color: var(--accent); outline: none; }

        button { 
            width: 100%; background: var(--accent); color: white; border: none; padding: 15px; 
            border-radius: 12px; font-weight: 800; cursor: pointer; transition: 0.3s;
            text-transform: uppercase; letter-spacing: 1px;
        }
        button:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(94, 149, 204, 0.3); }

        .back-link { margin-top: 25px; display: block; color: var(--text-muted); text-decoration: none; font-size: 0.85rem; font-weight: 600; }
        .back-link:hover { color: white; }
    </style>
</head>
<body>

<div class="card">
    <div class="icon-circle">
        <i class="fas <?= $emailFound ? 'fa-key' : 'fa-user-shield' ?>"></i>
    </div>
    
    <h2><?= $emailFound ? 'Reset Password' : 'Find Account' ?></h2>
    <p><?= $emailFound ? 'Set a secure new password for your account.' : 'Enter the email associated with your author profile.' ?></p>

    <?php if ($message): ?>
        <div class="message <?= $messageClass ?>"><?= $message ?></div>
    <?php endif; ?>

    <?php if (!$emailFound): ?>
        <form method="POST">
            <div class="input-group">
                <label>Registered Email</label>
                <input type="email" name="email" placeholder="name@example.com" required>
            </div>
            <button type="submit" name="check_email">Verify Account</button>
        </form>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="confirmed_email" value="<?= htmlspecialchars($targetEmail) ?>">
            <div class="input-group">
                <label>New Password</label>
                <input type="password" name="new_password" placeholder="••••••••" required autofocus>
            </div>
            <button type="submit" name="reset_password">Update Password</button>
        </form>
    <?php endif; ?>
    
    <a href="authorslogin.php" class="back-link"><i class="fas fa-arrow-left"></i> Return to Login</a>
</div>

</body>
</html>