<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';
require_once '../logic/variant_management.php';

// Auth Check
requireAdmin();

$message = null;
$error = null;

// Handle Actions (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = (int)$_POST['product_id'];
        try {
            $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
            if ($stmt->execute([$id])) {
                $message = "Product deleted successfully.";
            } else {
                $error = "Failed to delete product.";
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1451) {
                $error = "Cannot delete this product because it is associated with existing orders. Please keep it for order history.";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } elseif ($action === 'save') {
        // Collect Data
        $name = htmlspecialchars($_POST['name']);
        $description = htmlspecialchars($_POST['description']);
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id'];
        $gender = $_POST['gender'];
        $stock = (int)$_POST['stock_quantity'];
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : null;
        
        // Handle Image Upload
        $image_url = $_POST['current_image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $new_name = uniqid() . '.' . $ext;
                $dest = '../../assets/images/products/' . $new_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image_url = $new_name;
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Invalid file type. Allowed: jpg, jpeg, png, webp";
            }
        }

        if (!$error) {
            if ($product_id) {
                // Update
                $sql = "UPDATE products SET name=?, description=?, price=?, category_id=?, gender=?, stock_quantity=?, image_url=? WHERE product_id=?";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$name, $description, $price, $category_id, $gender, $stock, $image_url, $product_id])) {
                    $message = "Product updated successfully.";
                    
                    // Handle variants
                    $variants = $_POST['variants'] ?? [];
                    $variant_result = saveProductVariants($product_id, $variants);
                    if (!$variant_result['success']) {
                        $error = $variant_result['message'];
                    }
                }
            } else {
                // Insert
                $sql = "INSERT INTO products (name, description, price, category_id, gender, stock_quantity, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$name, $description, $price, $category_id, $gender, $stock, $image_url])) {
                    $product_id = $conn->insert_id;
                    $message = "Product added successfully.";
                    
                    // Handle variants
                    $variants = $_POST['variants'] ?? [];
                    $variant_result = saveProductVariants($product_id, $variants);
                    if (!$variant_result['success']) {
                        $error = $variant_result['message'];
                    }
                }
            }
            if (isset($stmt)) $stmt->close();
        }
    }
}

// Fetch Logic for Edit Mode
$edit_product = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $result = $stmt->get_result();
    $edit_product = $result->fetch_assoc();
    $stmt->close();
}

// Fetch Lists
$products_result = $conn->query("SELECT p.*, c.category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.created_at DESC");
$products = $products_result->fetch_all(MYSQLI_ASSOC);

$categories_result = $conn->query("SELECT * FROM categories");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Fetch all sizes and colors for variant selection
$all_sizes = getAllSizesForAdmin();
$all_colors = getAllColorsForAdmin();

// Fetch existing variants if editing
$existing_variants = [];
if ($edit_product) {
    $existing_variants = getProductVariantsForAdmin($edit_product['product_id']);
}

// START: Chart Data Preparation
$stock_low = 0;
$stock_healthy = 0;
$stock_high = 0;

foreach ($products as $p) {
    if ($p['stock_quantity'] < 10) {
        $stock_low++;
    } elseif ($p['stock_quantity'] < 50) {
        $stock_healthy++;
    } else {
        $stock_high++;
    }
}

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Product Management</h1>
        <p class="breadcrumb">Manage inventory, add new items, and track stock levels.</p>
    </div>
    <?php if (!isset($_GET['action'])): ?>
        <a href="?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Product
        </a>
    <?php endif; ?>
</div>

<?php if ($message): ?>
    <div style="background: rgba(46, 204, 113, 0.1); color: #27ae60; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(46, 204, 113, 0.2);">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="background: rgba(231, 76, 60, 0.1); color: #c0392b; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(231, 76, 60, 0.2);">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- SHOW CHART ONLY ON LIST VIEW -->
<?php if (!isset($_GET['action'])): ?>
    <div class="card mb-4">
        <div class="flex-between mb-4">
            <h3 style="font-size: 16px; color: var(--primary);">Inventory Health Overview</h3>
            <i class="fas fa-boxes" style="color: var(--text-muted);"></i>
        </div>
        <div style="height: 250px; position: relative; width: 100%;">
            <canvas id="productStockChart"></canvas>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($_GET['action']) && ($_GET['action'] == 'add' || $_GET['action'] == 'edit')): ?>
    <!-- Add/Edit Form -->
    <div class="card" style="max-width: 900px; margin: 0 auto;">
        <div class="flex-between mb-4" style="border-bottom: 1px solid var(--border); padding-bottom: 15px;">
            <h2 style="font-size: 18px; color: var(--primary);">
                <?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?>
            </h2>
            <a href="products.php" class="btn btn-secondary" style="background: #f1f5f9; color: var(--text-muted); padding: 8px 15px;">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save">
            <?php if($edit_product): ?>
                <input type="hidden" name="product_id" value="<?php echo $edit_product['product_id']; ?>">
                <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($edit_product['image_url']); ?>">
            <?php endif; ?>
            
            <div class="grid-2">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Product Name</label>
                    <input type="text" name="name" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Category</label>
                    <select name="category_id" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo ($edit_product && $edit_product['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Price ($)</label>
                    <input type="number" step="0.01" name="price" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;" value="<?php echo $edit_product ? htmlspecialchars($edit_product['price']) : ''; ?>">
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Stock Quantity</label>
                    <input type="number" name="stock_quantity" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;" value="<?php echo $edit_product ? htmlspecialchars($edit_product['stock_quantity']) : ''; ?>">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Gender</label>
                    <select name="gender" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                        <option value="male" <?php echo ($edit_product && $edit_product['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo ($edit_product && $edit_product['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
                        <option value="unisex" <?php echo ($edit_product && $edit_product['gender'] == 'unisex') ? 'selected' : ''; ?>>Unisex</option>
                    </select>
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Description</label>
                <textarea name="description" rows="5" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa; font-family: inherit;"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
            </div>
            
            <div style="margin-bottom: 30px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Product Image</label>
                <?php if($edit_product && $edit_product['image_url']): ?>
                    <div style="margin-bottom: 10px; padding: 10px; border: 1px solid var(--border); border-radius: 8px; display: inline-block;">
                        <img src="../../assets/images/products/<?php echo htmlspecialchars($edit_product['image_url']); ?>" alt="Current" style="height: 100px; border-radius: 4px;">
                        <p style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">Current Image</p>
                    </div>
                <?php endif; ?>
                <input type="file" name="image" accept="image/*" style="width: 100%; padding: 10px; border: 1px dashed var(--border); border-radius: 8px; background: #fafafa;">
            </div>
            
            <!-- VARIANT MANAGEMENT SECTION -->
            <div style="margin-bottom: 30px; padding: 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);">
                <h3 style="margin-bottom: 20px; font-size: 16px; color: white; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-palette"></i> Product Variants (Size & Color)
                </h3>
                
                <div style="background: white; border-radius: 8px; padding: 20px;">
                    <!-- Size Selection -->
                    <div style="margin-bottom: 25px;">
                        <label style="display: block; margin-bottom: 12px; font-weight: 600; font-size: 14px; color: #333;">
                            <i class="fas fa-ruler"></i> Available Sizes
                        </label>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                            <?php foreach($all_sizes as $size): ?>
                                <label style="display: inline-flex; align-items: center; cursor: pointer; padding: 10px 16px; background: #f8f9fa; border: 2px solid #e9ecef; border-radius: 8px; transition: all 0.3s;">
                                    <input type="checkbox" name="selected_sizes[]" value="<?php echo $size['size_id']; ?>" 
                                           class="size-checkbox" 
                                           style="margin-right: 8px; cursor: pointer;"
                                           <?php 
                                           // Check if this size exists in any variant
                                           foreach($existing_variants as $v) {
                                               if($v['size_id'] == $size['size_id']) {
                                                   echo 'checked';
                                                   break;
                                               }
                                           }
                                           ?>>
                                    <span style="font-weight: 600; font-size: 13px;"><?php echo htmlspecialchars($size['size_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Color Selection -->
                    <div style="margin-bottom: 25px;">
                        <label style="display: block; margin-bottom: 12px; font-weight: 600; font-size: 14px; color: #333;">
                            <i class="fas fa-palette"></i> Available Colors
                        </label>
                        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                            <?php foreach($all_colors as $color): ?>
                                <label style="display: inline-flex; align-items: center; cursor: pointer; padding: 8px 14px; background: #f8f9fa; border: 2px solid #e9ecef; border-radius: 8px; transition: all 0.3s;">
                                    <input type="checkbox" name="selected_colors[]" value="<?php echo $color['color_id']; ?>" 
                                           class="color-checkbox" 
                                           style="margin-right: 8px; cursor: pointer;"
                                           <?php 
                                           // Check if this color exists in any variant
                                           foreach($existing_variants as $v) {
                                               if($v['color_id'] == $color['color_id']) {
                                                   echo 'checked';
                                                   break;
                                               }
                                           }
                                           ?>>
                                    <span style="display: inline-block; width: 16px; height: 16px; background: <?php echo htmlspecialchars($color['color_hex']); ?>; border-radius: 50%; border: 1px solid #ccc; margin-right: 6px;"></span>
                                    <span style="font-weight: 500; font-size: 13px;"><?php echo htmlspecialchars($color['color_name']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Variants Table -->
                    <div id="variants-container" style="margin-top: 25px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h4 style="font-size: 14px; font-weight: 600; color: #333;">
                                <i class="fas fa-list"></i> Generated Variants
                            </h4>
                            <span id="variant-count" style="background: #667eea; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">0 variants</span>
                        </div>
                        
                        <div id="variants-table-wrapper" style="max-height: 400px; overflow-y: auto; border: 1px solid #e9ecef; border-radius: 8px;">
                            <table id="variants-table" style="width: 100%; border-collapse: collapse;">
                                <thead style="background: #f8f9fa; position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="padding: 12px; text-align: left; font-size: 12px; font-weight: 600; color: #666; border-bottom: 2px solid #dee2e6;">Size</th>
                                        <th style="padding: 12px; text-align: left; font-size: 12px; font-weight: 600; color: #666; border-bottom: 2px solid #dee2e6;">Color</th>
                                        <th style="padding: 12px; text-align: left; font-size: 12px; font-weight: 600; color: #666; border-bottom: 2px solid #dee2e6;">Stock Qty*</th>
                                        <th style="padding: 12px; text-align: left; font-size: 12px; font-weight: 600; color: #666; border-bottom: 2px solid #dee2e6;">SKU</th>
                                        <th style="padding: 12px; text-align: left; font-size: 12px; font-weight: 600; color: #666; border-bottom: 2px solid #dee2e6;">Price Adj ($)</th>
                                    </tr>
                                </thead>
                                <tbody id="variants-tbody">
                                    <!-- Variants will be generated here by JavaScript -->
                                </tbody>
                            </table>
                        </div>
                        
                        <p style="margin-top: 10px; font-size: 12px; color: #666; font-style: italic;">
                            <i class="fas fa-info-circle"></i> Select sizes and colors above to generate variants. Stock quantity is required for each variant.
                        </p>
                    </div>
                </div>
            </div>
            

            <div style="text-align: right; border-top: 1px solid var(--border); padding-top: 20px;">
                <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">
                    <i class="fas fa-save"></i> Save Product
                </button>
            </div>
        </form>
        
        <!-- Variant Management Styles & Scripts -->
        <style>
            .size-checkbox:checked + span,
            .color-checkbox:checked + span {
                color: #667eea;
            }
            
            label:has(.size-checkbox:checked),
            label:has(.color-checkbox:checked) {
                background: #eef2ff !important;
                border-color: #667eea !important;
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            }
            
            label:has(.size-checkbox),
            label:has(.color-checkbox) {
                transition: all 0.3s ease;
            }
            
            label:has(.size-checkbox):hover,
            label:has(.color-checkbox):hover {
                background: #f1f5f9 !important;
                border-color: #cbd5e1 !important;
                transform: translateY(-1px);
            }
            
            #variants-tbody tr {
                transition: background-color 0.2s;
            }
            
            #variants-tbody tr:hover {
                background-color: #f8f9fa;
            }
            
            #variants-tbody input {
                width: 100%;
                padding: 8px;
                border: 1px solid #e9ecef;
                border-radius: 6px;
                font-size: 13px;
                transition: border-color 0.2s;
            }
            
            #variants-tbody input:focus {
                outline: none;
                border-color: #667eea;
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            }
        </style>
        
        <script>
            // Store all sizes and colors data
            const allSizes = <?php echo json_encode($all_sizes); ?>;
            const allColors = <?php echo json_encode($all_colors); ?>;
            const existingVariants = <?php echo json_encode($existing_variants); ?>;
            
            // Function to generate variants table
            function generateVariantsTable() {
                const selectedSizes = Array.from(document.querySelectorAll('.size-checkbox:checked')).map(cb => cb.value);
                const selectedColors = Array.from(document.querySelectorAll('.color-checkbox:checked')).map(cb => cb.value);
                
                const tbody = document.getElementById('variants-tbody');
                tbody.innerHTML = '';
                
                let variantCount = 0;
                
                // Generate all combinations
                selectedSizes.forEach(sizeId => {
                    selectedColors.forEach(colorId => {
                        const size = allSizes.find(s => s.size_id == sizeId);
                        const color = allColors.find(c => c.color_id == colorId);
                        
                        if (!size || !color) return;
                        
                        // Check if this variant exists
                        const existingVariant = existingVariants.find(v => 
                            v.size_id == sizeId && v.color_id == colorId
                        );
                        
                        const stock = existingVariant ? existingVariant.stock_quantity : '';
                        const sku = existingVariant ? (existingVariant.sku || '') : '';
                        const priceAdj = existingVariant ? existingVariant.price_adjustment : '0.00';
                        
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td style="padding: 12px; border-bottom: 1px solid #f1f5f9;">
                                <span style="background: #f8f9fa; padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: 13px;">
                                    ${size.size_name}
                                </span>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #f1f5f9;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="display: inline-block; width: 20px; height: 20px; background: ${color.color_hex}; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></span>
                                    <span style="font-weight: 500; font-size: 13px;">${color.color_name}</span>
                                </div>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #f1f5f9;">
                                <input type="number" name="variants[${variantCount}][stock]" value="${stock}" required min="0" />
                                <input type="hidden" name="variants[${variantCount}][size_id]" value="${sizeId}" />
                                <input type="hidden" name="variants[${variantCount}][color_id]" value="${colorId}" />
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #f1f5f9;">
                                <input type="text" name="variants[${variantCount}][sku]" value="${sku}" placeholder="Optional" />
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #f1f5f9;">
                                <input type="number" name="variants[${variantCount}][price_adjustment]" value="${priceAdj}" step="0.01" />
                            </td>
                        `;
                        
                        tbody.appendChild(row);
                        variantCount++;
                    });
                });
                
                // Update count
                document.getElementById('variant-count').textContent = variantCount + ' variant' + (variantCount !== 1 ? 's' : '');
                
                // Show message if no variants
                if (variantCount === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" style="padding: 30px; text-align: center; color: #999; font-style: italic;">
                                <i class="fas fa-info-circle"></i> Select sizes and colors above to create variants
                            </td>
                        </tr>
                    `;
                }
            }
            
            // Add event listeners
            document.addEventListener('DOMContentLoaded', function() {
                // Generate initial table
                generateVariantsTable();
                
                // Listen to checkbox changes
                document.querySelectorAll('.size-checkbox, .color-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', generateVariantsTable);
                });
            });
        </script>
    </div>
<?php else: ?>
    <!-- List View -->
    <div class="card table-container">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Variants</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $prod): ?>
                    <tr>
                        <td>
                            <?php if($prod['image_url']): ?>
                                <img src="../../assets/images/products/<?php echo htmlspecialchars($prod['image_url']); ?>" alt="Product" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px; box-shadow: var(--shadow-sm);">
                            <?php else: ?>
                                <div style="width: 48px; height: 48px; background: #eee; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #999;">No Img</div>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight: 600; color: var(--primary);"><?php echo htmlspecialchars($prod['name']); ?></td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($prod['category_name']); ?></span></td>
                        <td style="font-weight: 600;">$<?php echo number_format($prod['price'], 2); ?></td>
                        <td>
                            <?php 
                                $stockClass = 'badge-success';
                                if($prod['stock_quantity'] < 10) $stockClass = 'badge-danger';
                                elseif($prod['stock_quantity'] < 30) $stockClass = 'badge-warning';
                            ?>
                            <span class="badge <?php echo $stockClass; ?>">
                                <?php echo $prod['stock_quantity']; ?> Units
                            </span>
                        </td>
                        <td>
                            <?php 
                                // Get variant count for this product
                                $variant_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM product_variants WHERE product_id = ?");
                                $variant_count_stmt->execute([$prod['product_id']]);
                                $variant_count_result = $variant_count_stmt->get_result()->fetch_assoc();
                                $variant_count = $variant_count_result['count'];
                            ?>
                            <?php if ($variant_count > 0): ?>
                                <span class="badge" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                    <i class="fas fa-layer-group"></i> <?php echo $variant_count; ?> variant<?php echo $variant_count > 1 ? 's' : ''; ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #999; font-size: 12px; font-style: italic;">
                                    <i class="fas fa-minus-circle"></i> None
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <a href="?action=edit&id=<?php echo $prod['product_id']; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 12px; margin-right: 5px; display: inline-flex;">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?php echo $prod['product_id']; ?>">
                                <button type="submit" class="btn btn-secondary" style="background: #fee2e2; color: #e74c3c; padding: 6px 12px; font-size: 12px;">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if(empty($products)): ?>
            <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fas fa-box-open" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
                <p>No products found in inventory.</p>
                <a href="?action=add" style="color: var(--secondary); font-weight: 500; margin-top: 10px; display: inline-block;">Add your first product</a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!isset($_GET['action'])): ?>
<script>
    // Product Stock Chart
    const stockCtx = document.getElementById('productStockChart').getContext('2d');
    new Chart(stockCtx, {
        type: 'bar',
        data: {
            labels: ['Low Stock (<10)', 'Healthy Stock', 'High Supply (>50)'],
            datasets: [{
                label: 'Product Count',
                data: [<?php echo $stock_low; ?>, <?php echo $stock_healthy; ?>, <?php echo $stock_high; ?>],
                backgroundColor: ['#e74c3c', '#2ecc71', '#3498db'],
                borderRadius: 4,
                barPercentage: 0.5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
</script>
<?php endif; ?>

<?php 
include '../includes/footer.php'; 
?>
