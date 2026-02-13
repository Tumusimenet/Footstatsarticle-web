
<?php
require_once 'connect.php'; // Your PDO database connection


ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Set the response header to indicate JSON content
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate the inputs
    $name = trim($_POST['name'] ?? ''); // New: Get the name input
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $response['message'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email already exists
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM subscribers WHERE email = :email");
            $stmt_check->execute([':email' => $email]);
            
            if ($stmt_check->fetchColumn() > 0) {
                $response['message'] = 'You are already subscribed!';
                $response['status'] = 'success'; // Treat as success if already subscribed
            } else {
                // Insert new subscriber, now including the name
                // Ensure 'name' column is nullable in your database if you want it optional,
                // or add validation to make it required if needed.
                $stmt_insert = $pdo->prepare("INSERT INTO subscribers (name, email) VALUES (:name, :email)");
                if ($stmt_insert->execute([':name' => $name, ':email' => $email])) {
                    $response['status'] = 'success';
                    $response['message'] = 'Thank you for subscribing!';
                } else {
                    $response['message'] = 'Failed to subscribe. Please try again.';
                }
            }
        } catch (PDOException $e) {
            error_log("Database error during subscription: " . $e->getMessage());
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    }
} else {
    // If it's not a POST request, return an error.
    $response['message'] = 'Invalid request method.';
}

// Send the JSON response and terminate the script
echo json_encode($response);
exit();
?>
