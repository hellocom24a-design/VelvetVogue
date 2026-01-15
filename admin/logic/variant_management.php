<?php
require_once '../../config/database.php';

function saveProductVariants($product_id, $variant_data) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Get existing variants for this product
        $existing_variants = [];
        $stmt = $conn->prepare("SELECT variant_id, size_id, color_id FROM product_variants WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $key = $row['size_id'] . '_' . $row['color_id'];
            $existing_variants[$key] = $row['variant_id'];
        }
        
        $processed_variants = [];
        
        // Process each variant from the form
        foreach ($variant_data as $variant) {
            $size_id = (int)$variant['size_id'];
            $color_id = (int)$variant['color_id'];
            $stock = (int)$variant['stock'];
            $sku = isset($variant['sku']) ? trim($variant['sku']) : '';
            $price_adj = isset($variant['price_adjustment']) ? (float)$variant['price_adjustment'] : 0.00;
            
            $key = $size_id . '_' . $color_id;
            $processed_variants[$key] = true;
            
            if (isset($existing_variants[$key])) {
                // Update existing variant
                $variant_id = $existing_variants[$key];
                $sql = "UPDATE product_variants SET stock_quantity = ?, sku = ?, price_adjustment = ? WHERE variant_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$stock, $sku, $price_adj, $variant_id]);
            } else {
                // Insert new variant
                $sql = "INSERT INTO product_variants (product_id, size_id, color_id, stock_quantity, sku, price_adjustment) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$product_id, $size_id, $color_id, $stock, $sku, $price_adj]);
            }
        }
        
        // Delete variants that were removed
        foreach ($existing_variants as $key => $variant_id) {
            if (!isset($processed_variants[$key])) {
                $stmt = $conn->prepare("DELETE FROM product_variants WHERE variant_id = ?");
                $stmt->execute([$variant_id]);
            }
        }
        
        // Update product total stock only if variants exist
        if (!empty($variant_data)) {
            updateProductStockFromVariants($product_id);
        }
        
        $conn->commit();
        return ['success' => true, 'message' => 'Variants saved successfully'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => 'Error saving variants: ' . $e->getMessage()];
    }
}

function deleteProductVariant($variant_id) {
    global $conn;
    
    // Get product_id before deletion
    $stmt = $conn->prepare("SELECT product_id FROM product_variants WHERE variant_id = ?");
    $stmt->execute([$variant_id]);
    $result = $stmt->get_result()->fetch_assoc();
    
    if (!$result) {
        return false;
    }
    
    $product_id = $result['product_id'];
    
    // Delete variant
    $stmt = $conn->prepare("DELETE FROM product_variants WHERE variant_id = ?");
    $success = $stmt->execute([$variant_id]);
    
    if ($success) {
        // Update product total stock
        updateProductStockFromVariants($product_id);
    }
    
    return $success;
}

function getProductVariantsForAdmin($product_id) {
    global $conn;
    
    $sql = "SELECT pv.*, ps.size_name, ps.size_order, pc.color_name, pc.color_hex 
            FROM product_variants pv
            INNER JOIN product_sizes ps ON pv.size_id = ps.size_id
            INNER JOIN product_colors pc ON pv.color_id = pc.color_id
            WHERE pv.product_id = ?
            ORDER BY ps.size_order ASC, pc.color_name ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$product_id]);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function updateProductStockFromVariants($product_id) {
    global $conn;
    
    $sql = "UPDATE products SET stock_quantity = (
                SELECT COALESCE(SUM(stock_quantity), 0) 
                FROM product_variants 
                WHERE product_id = ?
            ) WHERE product_id = ?";
    
    $stmt = $conn->prepare($sql);
    return $stmt->execute([$product_id, $product_id]);
}

function getAllSizesForAdmin() {
    global $conn;
    return $conn->query("SELECT * FROM product_sizes ORDER BY size_order ASC")->fetch_all(MYSQLI_ASSOC);
}

function getAllColorsForAdmin() {
    global $conn;
    return $conn->query("SELECT * FROM product_colors ORDER BY color_name ASC")->fetch_all(MYSQLI_ASSOC);
}

function productHasVariants($product_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM product_variants WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['count'] > 0;
}
