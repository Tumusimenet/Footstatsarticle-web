<?php
// upload_editor_image.php
require_once 'connect.php'; // Your database connection

// IMPORTANT: Implement proper authentication and authorization here
// Only allow logged-in and authorized users to upload images.
// For now, it's open for testing, but secure this!
// Example: if (!isset($_SESSION['user_id']) || !is_author($_SESSION['user_id'])) { die("Unauthorized"); }

$uploadDir = 'uploads/'; // Directory where images will be stored (relative to this script's location)
// Removed $baseDomain as we want relative paths

// Ensure upload directory exists and is writable
if (!is_dir($uploadDir)) {
    // Attempt to create the directory with appropriate permissions
    if (!mkdir($uploadDir, 0755, true)) { // Use 0755 for better security than 0777
        echo json_encode(['error' => 'Failed to create uploads directory. Check permissions.']);
        exit();
    }
} else {
    // Check if the directory is writable if it already exists
    if (!is_writable($uploadDir)) {
        echo json_encode(['error' => 'Uploads directory is not writable. Check permissions.']);
        exit();
    }
}


$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$maxFileSize = 5 * 1024 * 1024; // 5MB max file size

// Set appropriate headers for JSON response
header('Content-Type: application/json');

if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['file'];
    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // 1. Validate file type and size
    if (!in_array($fileExt, $allowedExtensions)) {
        echo json_encode(['error' => 'Invalid file type. Only JPG, JPEG, PNG, GIF, WEBP allowed.']);
        exit();
    }
    if ($fileSize > $maxFileSize) {
        echo json_encode(['error' => 'File size exceeds ' . ($maxFileSize / (1024 * 1024)) . 'MB limit.']);
        exit();
    }

    // 2. Generate a unique filename
    $newFileName = uniqid('article_img_', true) . '.' . $fileExt;
    $targetFilePath = $uploadDir . $newFileName;

    // --- IMPORTANT CHANGE HERE: Return a relative URL ---
    // This URL is relative to your project's root (e.g., http://localhost/articleproject/)
    // So, if upload_editor_image.php is in articleproject/, and uploads/ is in articleproject/,
    // then 'uploads/new_filename.jpg' is the correct relative path.
    $publicImageUrl = $uploadDir . $newFileName;

    // 3. Move the uploaded file
    if (move_uploaded_file($fileTmpName, $targetFilePath)) {
        // TinyMCE expects a JSON response with 'location' key
        echo json_encode(['location' => $publicImageUrl]);

    } else {
        echo json_encode(['error' => 'Failed to move uploaded file. Check directory permissions.']);
    }
} else {
    $error_message = 'No file uploaded or an upload error occurred.';
    if (isset($_FILES['file'])) {
        switch ($_FILES['file']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $error_message = 'Uploaded file exceeds max size.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $error_message = 'File upload was interrupted.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $error_message = 'No file was uploaded.';
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $error_message = 'Missing a temporary folder for uploads.';
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $error_message = 'Failed to write file to disk.';
                break;
            case UPLOAD_ERR_EXTENSION:
                $error_message = 'A PHP extension stopped the file upload.';
                break;
        }
    }
    echo json_encode(['error' => $error_message]);
}
?>
