<?php
// Product Variants Logic
// Handles operations related to product variants (size/color combinations)

require_once '../config/database.php';

/**
 * Get all available sizes for a specific product
 */
function getProductSizes($product_id) {
    global $conn;
    
    $sql = "SELECT DISTINCT ps.* 
            FROM product_sizes ps
            INNER JOIN product_variants pv ON ps.size_id = pv.size_id
            WHERE pv.product_id = ?
            ORDER BY ps.size_order ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get all available colors for a specific product
 */
function getProductColors($product_id) {
    global $conn;
    
    $sql = "SELECT DISTINCT pc.* 
            FROM product_colors pc
            INNER JOIN product_variants pv ON pc.color_id = pv.color_id
            WHERE pv.product_id = ?
            ORDER BY pc.color_name ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get all variants for a specific product
 */
function getProductVariants($product_id) {
    global $conn;
    
    $sql = "SELECT pv.*, ps.size_name, pc.color_name, pc.color_hex 
            FROM product_variants pv
            INNER JOIN product_sizes ps ON pv.size_id = ps.size_id
            INNER JOIN product_colors pc ON pv.color_id = pc.color_id
            WHERE pv.product_id = ?
            ORDER BY ps.size_order ASC, pc.color_name ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get specific variant by product, size, and color
 */
function getVariant($product_id, $size_id, $color_id) {
    global $conn;
    
    $sql = "SELECT pv.*, ps.size_name, pc.color_name, pc.color_hex 
            FROM product_variants pv
            INNER JOIN product_sizes ps ON pv.size_id = ps.size_id
            INNER JOIN product_colors pc ON pv.color_id = pc.color_id
            WHERE pv.product_id = ? AND pv.size_id = ? AND pv.color_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id, $size_id, $color_id]);
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get variant by variant_id
 */
function getVariantById($variant_id) {
    global $conn;
    
    $sql = "SELECT pv.*, ps.size_name, pc.color_name, pc.color_hex, p.name as product_name, p.price
            FROM product_variants pv
            INNER JOIN product_sizes ps ON pv.size_id = ps.size_id
            INNER JOIN product_colors pc ON pv.color_id = pc.color_id
            INNER JOIN products p ON pv.product_id = p.product_id
            WHERE pv.variant_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$variant_id]);
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Check if a variant is in stock
 */
function isVariantInStock($variant_id, $quantity = 1) {
    global $conn;
    
    $sql = "SELECT stock_quantity FROM product_variants WHERE variant_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$variant_id]);
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result && $result['stock_quantity'] >= $quantity;
}

/**
 * Get total stock for a product (sum of all variants)
 */
function getTotalProductStock($product_id) {
    global $conn;
    
    $sql = "SELECT COALESCE(SUM(stock_quantity), 0) as total_stock 
            FROM product_variants 
            WHERE product_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['total_stock'];
}

/**
 * Get all colors (for admin/filters)
 */
function getAllColors() {
    global $conn;
    return $conn->query("SELECT * FROM product_colors ORDER BY color_name ASC")->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get all sizes (for admin/filters)
 */
function getAllSizes() {
    global $conn;
    return $conn->query("SELECT * FROM product_sizes ORDER BY size_order ASC")->fetch_all(MYSQLI_ASSOC);
}

/**
 * Update variant stock
 */
function updateVariantStock($variant_id, $new_quantity) {
    global $conn;
    
    $sql = "UPDATE product_variants SET stock_quantity = ? WHERE variant_id = ?";
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$new_quantity, $variant_id]);
}


/**
 * Decrease variant stock (for orders)
 */
function decreaseVariantStock($variant_id, $quantity) {
    global $conn;
    
    $sql = "UPDATE product_variants 
            SET stock_quantity = stock_quantity - ? 
            WHERE variant_id = ? AND stock_quantity >= ?";
    
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$quantity, $variant_id, $quantity]);
}

/**
 * Check if a product has any variants
 */
function productHasVariants($product_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM product_variants WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $result = $stmt->get_result()->fetch_assoc();
    return $result && $result['count'] > 0;
}
