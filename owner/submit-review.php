<?php
/**
 * SUBMIT REVIEW HANDLER
 * Saves customer reviews to database
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Set header to return JSON
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a review']);
    exit;
}

// Get POST data
$mechanic_id = isset($_POST['mechanic_id']) ? (int)$_POST['mechanic_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = isset($_POST['comment']) ? sanitize($_POST['comment']) : '';

// Validate input
if ($mechanic_id === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid mechanic ID']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
    exit;
}

if (empty($comment)) {
    echo json_encode(['success' => false, 'message' => 'Review comment cannot be empty']);
    exit;
}

try {
    // Check if user already reviewed this mechanic
    $stmt = $pdo->prepare("
        SELECT testimonial_id 
        FROM testimonials 
        WHERE user_id = ? AND mechanic_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $mechanic_id]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this mechanic']);
        exit;
    }
    
    // Insert the review
    $stmt = $pdo->prepare("
        INSERT INTO testimonials (user_id, mechanic_id, rating, comment) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$_SESSION['user_id'], $mechanic_id, $rating, $comment]);
    
    // Update mechanic's average rating
    $stmt = $pdo->prepare("
        UPDATE mechanics m
        SET rating_avg = (
            SELECT AVG(rating) 
            FROM testimonials 
            WHERE mechanic_id = ?
        )
        WHERE mechanic_id = ?
    ");
    $stmt->execute([$mechanic_id, $mechanic_id]);
    
    echo json_encode(['success' => true, 'message' => 'Review submitted successfully']);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>