<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

$message = null;
$error = null;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Category
    if (isset($_POST['add_category'])) {
        $name = htmlspecialchars(trim($_POST['category_name']));
        if (!empty($name)) {
            // Check if exists
            $check = $conn->prepare("SELECT category_id FROM categories WHERE category_name = ?");
            $check->execute([$name]);
            if ($check->get_result()->num_rows == 0) {
                $check->close();
                $stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
                if ($stmt->execute([$name])) {
                    $message = "Category added successfully.";
                } else {
                    $error = "Failed to add category.";
                }
                $stmt->close();
            } else {
                $check->close();
                $error = "Category already exists.";
            }
        } else {
            $error = "Category name cannot be empty.";
        }
    }
    
    // Delete Category
    if (isset($_POST['delete_category'])) {
        $id = (int)$_POST['category_id'];
        // Check if products exist
        $check = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $check->execute([$id]);
        $count = $check->get_result()->fetch_row()[0];
        $check->close();
        
        if ($count > 0) {
            $error = "Cannot delete category with existing products.";
        } else {
            $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
            if ($stmt->execute([$id])) {
                $message = "Category deleted successfully.";
            } else {
                $error = "Failed to delete category.";
            }
            $stmt->close();
        }
    }
}

// Fetch Categories & Product Counts for Chart
$sql = "SELECT c.category_id, c.category_name, COUNT(p.product_id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.category_id = p.category_id 
        GROUP BY c.category_id, c.category_name 
        ORDER BY c.category_name ASC";
$result = $conn->query($sql);
$categories = $result->fetch_all(MYSQLI_ASSOC);

$chart_labels = [];
$chart_data = [];
foreach($categories as $cat) {
    $chart_labels[] = $cat['category_name'];
    $chart_data[] = (int)$cat['product_count'];
}

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Category Management</h1>
        <p class="breadcrumb">Organize your products into categories.</p>
    </div>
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

<div class="grid-2" style="grid-template-columns: 1fr 2fr; align-items: start;">
    
    <div style="display: flex; flex-direction: column; gap: 30px;">
        <!-- Add Category Form -->
        <div class="card">
            <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Add New Category</h3>
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Category Name</label>
                    <input type="text" name="category_name" required placeholder="e.g. Summer Collection" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                </div>
                <button type="submit" name="add_category" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </form>
        </div>

        <!-- Chart -->
        <div class="card">
            <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Products Distribution</h3>
            <div style="height: 200px; position: relative;">
                <canvas id="categoryPieChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Categories List -->
    <div class="card table-container">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Existing Categories</h3>
        <table class="modern-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Products</th> <!-- Added column -->
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($categories)): ?>
                    <tr><td colspan="4" style="padding: 20px; text-align: center; color: var(--text-muted);">No categories found.</td></tr>
                <?php else: ?>
                    <?php foreach($categories as $cat): ?>
                        <tr>
                            <td style="color: var(--text-muted);">#<?php echo $cat['category_id']; ?></td>
                            <td style="font-weight: 500; color: var(--primary);"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                            <td>
                                <span class="badge badge-info"><?php echo $cat['product_count']; ?> items</span>
                            </td>
                            <td style="text-align: right;">
                                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this category?');" style="display: inline;">
                                    <input type="hidden" name="category_id" value="<?php echo $cat['category_id']; ?>">
                                    <button type="submit" name="delete_category" class="btn btn-secondary" style="background: #fee2e2; color: #e74c3c; padding: 6px 12px; font-size: 12px;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const ctx = document.getElementById('categoryPieChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: [
                    '#3498db', '#9b59b6', '#2ecc71', '#f1c40f', '#e74c3c', '#34495e'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 10, usePointStyle: true } }
            },
            cutout: '60%'
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
