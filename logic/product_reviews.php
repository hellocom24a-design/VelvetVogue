<?php
require_once '../config/database.php';

function getAverageRating($product_id) {
    global $conn;
    
    $sql = "SELECT 
                COALESCE(AVG(rating), 0) as avg_rating,
                COUNT(*) as review_count
            FROM product_reviews 
            WHERE product_id = ? AND is_approved = 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get all approved reviews for a product
 */
function getProductReviews($product_id, $limit = null, $offset = 0) {
    global $conn;
    
    $sql = "SELECT pr.*, u.username, u.email
            FROM product_reviews pr
            INNER JOIN users u ON pr.user_id = u.user_id
            WHERE pr.product_id = ? AND pr.is_approved = 1
            ORDER BY pr.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$product_id, $limit, $offset]);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->execute([$product_id]);
    }
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Submit a new review
 */
function submitReview($product_id, $user_id, $rating, $review_title, $review_text) {
    global $conn;
    
    // Check if user already reviewed this product
    $check_sql = "SELECT review_id FROM product_reviews WHERE product_id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->execute([$product_id, $user_id]);
    
    if ($check_stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'You have already reviewed this product.'];
    }
    
    // Check if verified purchase
    $verified_sql = "SELECT oi.product_id 
                     FROM order_items oi
                     INNER JOIN orders o ON oi.order_id = o.order_id
                     WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'completed'
                     LIMIT 1";
    $verified_stmt = $conn->prepare($verified_sql);
    $verified_stmt->execute([$user_id, $product_id]);
    $is_verified = $verified_stmt->get_result()->num_rows > 0;
    
    // Insert review
    $sql = "INSERT INTO product_reviews 
            (product_id, user_id, rating, review_title, review_text, is_verified_purchase, is_approved) 
            VALUES (?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $conn->prepare($sql);
    $success = $stmt->execute([$product_id, $user_id, $rating, $review_title, $review_text, $is_verified]);
    
    if ($success) {
        return ['success' => true, 'message' => 'Thank you for your review!'];
    } else {
        return ['success' => false, 'message' => 'Failed to submit review. Please try again.'];
    }
}

/**
 * Check if user has reviewed a product
 */
function hasCustomerReviewed($product_id, $user_id) {
    global $conn;
    
    $sql = "SELECT review_id FROM product_reviews WHERE product_id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id, $user_id]);
    
    return $stmt->get_result()->num_rows > 0;
}

/**
 * Get review count for a product
 */
function getReviewCount($product_id) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as count FROM product_reviews WHERE product_id = ? AND is_approved = 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['count'];
}

/**
 * Generate star rating HTML
 */
function renderStarRating($rating, $max_stars = 5) {
    $full_stars = floor($rating);
    $half_star = ($rating - $full_stars) >= 0.5 ? 1 : 0;
    $empty_stars = $max_stars - $full_stars - $half_star;
    
    $html = '<span class="star-rating" style="color: #FFD700; font-size: 16px;">';
    
    // Full stars
    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<i class="ri-star-fill"></i>';
    }
    
    // Half star
    if ($half_star) {
        $html .= '<i class="ri-star-half-fill"></i>';
    }
    
    // Empty stars
    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<i class="ri-star-line" style="color: #DDD;"></i>';
    }
    
    $html .= '</span>';
    
    return $html;
}

/**
 * Get rating distribution for a product
 */
function getRatingDistribution($product_id) {
    global $conn;
    
    $sql = "SELECT rating, COUNT(*) as count 
            FROM product_reviews 
            WHERE product_id = ? AND is_approved = 1
            GROUP BY rating
            ORDER BY rating DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Initialize distribution array
    $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    
    foreach ($results as $row) {
        $distribution[$row['rating']] = $row['count'];
    }
    
    return $distribution;
}

// Handle AJAX review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Please login to submit a review.']);
        exit;
    }
    
    $product_id = (int)$_POST['product_id'];
    $user_id = $_SESSION['user_id'];
    $rating = (int)$_POST['rating'];
    $review_title = htmlspecialchars(trim($_POST['review_title']));
    $review_text = htmlspecialchars(trim($_POST['review_text']));
    
    // Validate
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating value.']);
        exit;
    }
    
    $result = submitReview($product_id, $user_id, $rating, $review_title, $review_text);
    echo json_encode($result);
    exit;
}
