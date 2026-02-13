<?php
// update_article.php
require_once 'connect.php';

// --- IMPORTANT: AUTHENTICATION AND AUTHORIZATION CHECK ---
// Ensure only authorized users can update articles.
/*
session_start();
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: login.php");
    exit();
}
*/

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize and Validate Input
    $article_id = (int)($_POST['article_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $author_id = (int)($_POST['author_id'] ?? 0);
    $content = $_POST['content'] ?? ''; // WYSIWYG content (HTML)
    $status = $_POST['status'] ?? 'draft'; // New: Get status
    $featured_image = trim($_POST['featured_image'] ?? ''); // New: Get featured image URL
    $selected_categories = $_POST['categories'] ?? []; // Array of category IDs

    if ($article_id === 0 || empty($title) || $author_id === 0 || empty($content)) {
        header("Location: edit_article.php?id=" . $article_id . "&error=" . urlencode("Title, Author, and Content are required."));
        exit();
    }

    // Generate a slug from the title (optional, but good for updates too)
    // Note: This variable is generated but not used in the final query below.
    // If you want to use it, you'll need to add a 'slug' column to your database.
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));

    try {
        $pdo->beginTransaction(); // Start a transaction for atomicity

        // 2. Update `articles` table
        $stmt_article = $pdo->prepare("
            UPDATE articles
            SET title = ?, content = ?, author_id = ?, status = ?, featured_image = ?
            WHERE article_id = ?
        ");
        
        // --- DEBUG FIX: The number of variables in the execute array must match the number of '?' placeholders.
        // The original code was passing an extra variable ($slug), which caused the database error.
        $stmt_article->execute([$title, $content, $author_id, $status, $featured_image, $article_id]);

        // 3. Update `article_categories` table
        // First, remove all existing categories for this article
        $stmt_delete_categories = $pdo->prepare("DELETE FROM article_categories WHERE article_id = ?");
        $stmt_delete_categories->execute([$article_id]);

        // Then, insert the newly selected categories
        if (!empty($selected_categories)) {
            $stmt_category_link = $pdo->prepare("INSERT INTO article_categories (article_id, category_id) VALUES (?, ?)");
            foreach ($selected_categories as $category_id) {
                $stmt_category_link->execute([$article_id, $category_id]);
            }
        }

        // 4. Update `article_images` table (by parsing content)
        // This logic is similar to process_article.php, but for updates you might
        // want to delete old images not present in new content, or mark them as unused.
        // For simplicity, we'll just re-insert based on current content.
        // A more robust solution would track images linked to an article and delete unlinked ones.
        // For now, let's keep the existing logic from process_article.php
        preg_match_all('/<img[^>]+src="([^">]+)"/', $content, $matches);
        $image_urls = $matches[1] ?? [];

        // Optional: Clear existing image links in article_images for this article and re-insert
        // This prevents orphaned entries if images are removed from content
        $stmt_clear_images = $pdo->prepare("DELETE FROM article_images WHERE article_id = ?");
        $stmt_clear_images->execute([$article_id]);

        if (!empty($image_urls)) {
            $stmt_image = $pdo->prepare("INSERT INTO article_images (article_id, image_url) VALUES (?, ?)");
            foreach ($image_urls as $url) {
                if (strpos($url, 'uploads/') !== false) { // Only track your own uploaded images
                    $stmt_image->execute([$article_id, $url]);
                }
            }
        }

        $pdo->commit(); // Commit the transaction if all operations succeed

        // Redirect to success page or view article page
        header("Location: managearticle.php?message=" . urlencode("Article updated successfully!"));
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack(); // Rollback on database error
        error_log("Database error updating article: " . $e->getMessage());
        header("Location: editarticle.php?id=" . $article_id . "&error=" . urlencode("Database error: " . $e->getMessage()));
        exit();
    } catch (Exception $e) {
        $pdo->rollBack(); // Rollback on other errors
        error_log("Application error updating article: " . $e->getMessage());
        header("Location: editarticle.php?id=" . $article_id . "&error=" . urlencode("An application error occurred: " . $e->getMessage()));
        exit();
    }

} else {
    // If accessed directly without POST request
    header("Location: managearticle.php");
    exit();
}
