<?php
// set_featured.php
require_once 'connect.php';

// --- IMPORTANT: AUTHENTICATION AND AUTHORIZATION CHECK ---
// Ensure only authorized users can set featured articles.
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

// Define the maximum number of featured articles allowed
const MAX_FEATURED_ARTICLES = 6;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $article_id = (int)($_POST['article_id'] ?? 0);

    if ($article_id === 0) {
        header("Location: managearticle.php?error=" . urlencode("No article ID provided for featured status change."));
        exit();
    }

    try {
        $pdo->beginTransaction(); // Start transaction for atomicity

        // 1. Get current 'is_featured' status of the article
        $stmt_get_status = $pdo->prepare("SELECT is_featured FROM articles WHERE article_id = ?");
        $stmt_get_status->execute([$article_id]);
        $current_status = $stmt_get_status->fetchColumn();

        if ($current_status === false) {
            header("Location: managearticle.php?error=" . urlencode("Article not found."));
            exit();
        }

        $new_status = ($current_status == 1) ? 0 : 1; // Toggle status (1 to 0, 0 to 1)
        $message_text = "";

        if ($new_status == 1) {
            // Attempting to set as featured
            // 2. Count current featured articles
            $stmt_count_featured = $pdo->query("SELECT COUNT(*) FROM articles WHERE is_featured = 1");
            $current_featured_count = $stmt_count_featured->fetchColumn();

            if ($current_featured_count >= MAX_FEATURED_ARTICLES) {
                $pdo->rollBack(); // Don't proceed if limit reached
                header("Location: managearticle.php?error=" . urlencode("Cannot feature more than " . MAX_FEATURED_ARTICLES . " articles. Please unfeature an existing one first."));
                exit();
            }

            // Set the article as featured
            $stmt_update = $pdo->prepare("UPDATE articles SET is_featured = 1 WHERE article_id = ?");
            $stmt_update->execute([$article_id]);
            $message_text = "Article ID " . $article_id . " set as featured!";

        } else {
            // Attempting to unfeature
            $stmt_update = $pdo->prepare("UPDATE articles SET is_featured = 0 WHERE article_id = ?");
            $stmt_update->execute([$article_id]);
            $message_text = "Article ID " . $article_id . " unfeatured.";
        }

        $pdo->commit(); // Commit transaction

        header("Location: managearticle.php?message=" . urlencode($message_text));
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack(); // Rollback on error
        error_log("Database error toggling featured article: " . $e->getMessage());
        header("Location: managearticle.php?error=" . urlencode("Database error toggling featured article: " . $e->getMessage()));
        exit();
    } catch (Exception $e) {
        $pdo->rollBack(); // Rollback on other errors
        error_log("Application error toggling featured article: " . $e->getMessage());
        header("Location: managearticle.php?error=" . urlencode("An application error occurred: " . $e->getMessage()));
        exit();
    }

} else {
    header("Location: managearticle.php"); // Redirect if not a POST request
    exit();
}