<?php

session_start();
// delete_article.php
require_once 'connect.php';

// --- IMPORTANT: AUTHENTICATION AND AUTHORIZATION CHECK ---
// Ensure only authorized users can delete articles.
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
    $article_id = (int)($_POST['article_id'] ?? 0);

    if ($article_id === 0) {
        header("Location: managearticle.php?error=" . urlencode("No article ID provided for deletion."));
        exit();
    }

    try {
        $pdo->beginTransaction(); // Start transaction

        // Delete associated categories first
        $stmt_delete_categories = $pdo->prepare("DELETE FROM article_categories WHERE article_id = ?");
        $stmt_delete_categories->execute([$article_id]);

        // Delete associated images (from tracking table, not actual files)
        $stmt_delete_images = $pdo->prepare("DELETE FROM article_images WHERE article_id = ?");
        $stmt_delete_images->execute([$article_id]);

        // Delete the article itself
        $stmt_delete_article = $pdo->prepare("DELETE FROM articles WHERE article_id = ?");
        $stmt_delete_article->execute([$article_id]);

        $pdo->commit(); // Commit transaction

        header("Location: managearticle.php?message=" . urlencode("Article deleted successfully!"));
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack(); // Rollback on error
        error_log("Database error deleting article: " . $e->getMessage());
        header("Location: managearticle.php?error=" . urlencode("Database error deleting article: " . $e->getMessage()));
        exit();
    } catch (Exception $e) {
        $pdo->rollBack(); // Rollback on other errors
        error_log("Application error deleting article: " . $e->getMessage());
        header("Location: managearticle.php?error=" . urlencode("An application error occurred during deletion: " . $e->getMessage()));
        exit();
    }

} else {
    header("Location: managearticle.php"); // Redirect if not a POST request
    exit();
}
