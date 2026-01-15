<?php
require_once '../config/database.php';

/**
 * Get the best active offer for a product category or storewide
 * @param int|null $category_id
 * @return array|null
 */
function getActiveOffer($category_id = null) {
    global $conn;
    $today = date('Y-m-d');
    
    // Priority: Category-specific offer > Storewide offer
    $sql = "SELECT * FROM offers 
            WHERE is_active = 1 
            AND start_date <= ? 
            AND end_date >= ? 
            AND (category_id = ? OR category_id IS NULL)
            ORDER BY category_id DESC, discount_percentage DESC 
            LIMIT 1";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $today, $today, $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Calculate discounted price
 * @param float $original_price
 * @param int $discount_percentage
 * @return float
 */
function calculateDiscountedPrice($original_price, $discount_percentage) {
    return $original_price * (1 - ($discount_percentage / 100));
}

/**
 * Render product price HTML with discount if applicable
 * @param float $original_price
 * @param int|null $category_id
 * @return string
 */
function renderProductPrice($original_price, $category_id = null) {
    $offer = getActiveOffer($category_id);
    
    if ($offer) {
        $discounted_price = calculateDiscountedPrice($original_price, $offer['discount_percentage']);
        return '
            <div class="price-block">
                <span class="original-price" style="text-decoration: line-through; color: #9496a1; font-size: 13px; margin-right: 8px;">$' . number_format($original_price, 2) . '</span>
                <span class="discounted-price" style="font-weight: 700; color: #ff3f6c; font-size: 16px;">$' . number_format($discounted_price, 2) . '</span>
                <span class="discount-tag" style="font-size: 12px; color: #ff905a; margin-left: 5px;">(' . $offer['discount_percentage'] . '% OFF)</span>
            </div>';
    } else {
        return '<span style="font-weight: 700; font-size: 16px;">$' . number_format($original_price, 2) . '</span>';
    }
}

/**
 * Get the current price for a product (discounted if an offer exists)
 * @param float $original_price
 * @param int|null $category_id
 * @return float
 */
function getProductCurrentPrice($original_price, $category_id = null) {
    $offer = getActiveOffer($category_id);
    if ($offer) {
        return calculateDiscountedPrice($original_price, $offer['discount_percentage']);
    }
    return $original_price;
}
