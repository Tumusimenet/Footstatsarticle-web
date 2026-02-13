<?php
// process_article.php
// This file handles the form submission for a new article,
// validating the data and saving it to the database.

// Your database connection file
require_once 'connect.php'; 

// Basic error reporting for development (remove/adjust for production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize and Validate Input
    $title = trim($_POST['title'] ?? '');
    $author_id = (int)($_POST['author_id'] ?? 0);
    $content = $_POST['content'] ?? ''; // WYSIWYG content (HTML)
    $selected_categories = $_POST['categories'] ?? []; // Array of category IDs
    
    // Get the new image attribution data from the form
    $image_source_url = trim($_POST['image_source_url'] ?? '');
    $image_source_name = trim($_POST['image_source_name'] ?? '');
    $image_author = trim($_POST['image_author'] ?? '');

    // The featured_image field from the form (if you added one to create_article.php)
    $form_featured_image_url = trim($_POST['featured_image'] ?? ''); // This comes from a dedicated input field if present

    // New: Get status and is_featured from form if they are present (e.g., from an admin form)
    // If not present, they will use default values from the table schema.
    $status = $_POST['status'] ?? 'published'; // Default to 'published' if not provided
    $is_featured = isset($_POST['is_featured']) ? 1 : 0; // Assuming a checkbox for is_featured

    if (empty($title) || $author_id === 0 || empty($content)) {
        header("Location: article.php?error=" . urlencode("Title, Author, and Content are required."));
        exit();
    }

    // Generate a slug from the title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));

    // --- Determine the final featured image URL ---
    $final_featured_image = $form_featured_image_url; // Start with URL from dedicated input

    // If no dedicated featured image URL was provided, try to extract the first image from content
    if (empty($final_featured_image)) {
        preg_match('/<img[^>]+src="([^">]+)"/', $content, $matches); // Find the first image src
        if (isset($matches[1]) && strpos($matches[1], 'uploads/') !== false) {
            $final_featured_image = $matches[1]; // Use the first uploaded image from content as featured
        }
    }

    try {
        $pdo->beginTransaction(); // Start a transaction for atomicity

        // 2. Insert into `articles` table - UPDATED INSERT STATEMENT
        // We are now explicitly listing all columns, including the new image attribution fields.
        $stmt_article = $pdo->prepare("
            INSERT INTO `articles` (
                `title`,
                `content`,
                `published_date`, 
                `featured_image`,
                `author_id`,
                `image_source_url`,
                `image_source_name`,
                `image_author`,
                `status`,
                `is_featured`
            ) VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)"); 

        // Execute the statement with all the new values
        $stmt_article->execute([
            $title,
            $content,
            $final_featured_image, // This is for `featured_image`
            $author_id,             // This is for `author_id`
            $image_source_url,      // NEW: for `image_source_url`
            $image_source_name,     // NEW: for `image_source_name`
            $image_author,           // NEW: for `image_author`
            $status,                // This is for `status`
            $is_featured            // This is for `is_featured`
        ]);
        $article_id = $pdo->lastInsertId();

        if (!$article_id) {
            throw new Exception("Failed to insert article into database.");
        }

        // 3. Insert into `article_images` table (by parsing content)
        // This table tracks all images embedded in the content.
        preg_match_all('/<img[^>]+src="([^">]+)"/', $content, $matches);
        $image_urls_in_content = $matches[1] ?? [];

        if (!empty($image_urls_in_content)) {
            $stmt_image = $pdo->prepare("INSERT INTO article_images (article_id, image_url) VALUES (?, ?)"); 
            foreach ($image_urls_in_content as $url) {
                // IMPORTANT: Filter out external images if you only want to track your own uploaded ones
                if (strpos($url, 'uploads/') !== false) {
                    $stmt_image->execute([$article_id, $url]);
                }
            }
        }

        // 4. Insert into `article_categories` table
        if (!empty($selected_categories)) {
            $stmt_category_link = $pdo->prepare("INSERT INTO article_categories (article_id, category_id) VALUES (?, ?)");
            foreach ($selected_categories as $category_id) {
                $stmt_category_link->execute([$article_id, $category_id]);
            }
        }

        // Commit the transaction if all operations succeed
        $pdo->commit(); 

        // Redirect to success page or view article page
        header("Location: view_articles.php?id=" . $article_id);
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack(); // Rollback on database error
        error_log("Database error creating article: " . $e->getMessage());
        header("Location: article.php?error=" . urlencode("Database error: " . $e->getMessage()));
        exit();
    } catch (Exception $e) {
        $pdo->rollBack(); // Rollback on other errors
        error_log("Application error creating article: " . $e->getMessage());
        header("Location: article.php?error=" . urlencode("An application error occurred: " . $e->getMessage()));
        exit();
    }

} else {
    // If accessed directly without POST request
    header("Location: article.php");
    exit();
}
