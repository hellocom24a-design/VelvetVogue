<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

// Handle Add Offer
if (isset($_POST['add_offer'])) {
    $name = htmlspecialchars($_POST['offer_name']);
    $discount = (int)$_POST['discount_percentage'];
    $cat_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    
    $stmt = $conn->prepare("INSERT INTO offers (offer_name, discount_percentage, category_id, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$name, $discount, $cat_id, $start, $end]);
    $stmt->close();
}

// Handle Toggle Active
if (isset($_POST['toggle_active'])) {
    $id = $_POST['offer_id'];
    $current = $_POST['current_status'];
    $new = $current ? 0 : 1;
    $stmt = $conn->prepare("UPDATE offers SET is_active = ? WHERE offer_id = ?");
    $stmt->execute([$new, $id]);
    $stmt->close();
}

// Fetch Offers
$offers_result = $conn->query("SELECT o.*, c.category_name FROM offers o LEFT JOIN categories c ON o.category_id = c.category_id ORDER BY o.created_at DESC");
$offers = $offers_result->fetch_all(MYSQLI_ASSOC);

$categories_result = $conn->query("SELECT * FROM categories");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Chart Data
$active_count = 0;
$inactive_count = 0;
foreach($offers as $o) {
    if($o['is_active']) $active_count++;
    else $inactive_count++;
}

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Offers & Promotions</h1>
        <p class="breadcrumb">Manage discount campaigns and sales.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 2fr 1fr; gap: 30px; align-items: start;">
    
    <div style="display: flex; flex-direction: column; gap: 30px;">
        <!-- Chart for Mobile/Tablet or just visual interest -->
        <div class="card">
            <div class="flex-between mb-4">
                <h3 style="font-size: 16px; color: var(--primary);">Campaign Status</h3>
                <span class="badge badge-info"><?php echo $active_count + $inactive_count; ?> Total</span>
            </div>
            <div style="height: 150px; position: relative;">
                <canvas id="offersChart"></canvas>
            </div>
        </div>

        <!-- List -->
        <div class="card table-container">
            <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">All Offers</h3>
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Offer Name</th>
                        <th>Discount</th>
                        <th>Target</th>
                        <th>Validity</th>
                        <th style="text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($offers)): ?>
                        <tr><td colspan="5" style="padding: 20px; text-align: center; color: var(--text-muted);">No offers created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach($offers as $offer): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--primary);"><?php echo htmlspecialchars($offer['offer_name']); ?></td>
                                <td><span class="badge badge-warning"><?php echo $offer['discount_percentage']; ?>% OFF</span></td>
                                <td style="font-size: 13px;">
                                    <?php echo $offer['category_name'] ? $offer['category_name'] : 'Storewide'; ?>
                                </td>
                                <td style="font-size: 12px; color: var(--text-muted);">
                                    <?php echo date('d M', strtotime($offer['start_date'])) . ' - ' . date('d M', strtotime($offer['end_date'])); ?>
                                </td>
                                <td style="text-align: center;">
                                    <form method="POST">
                                        <input type="hidden" name="toggle_active" value="1">
                                        <input type="hidden" name="offer_id" value="<?php echo $offer['offer_id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $offer['is_active']; ?>">
                                        <button type="submit" class="badge" style="border: none; cursor: pointer; <?php echo $offer['is_active'] ? 'background: rgba(46, 204, 113, 0.1); color: #27ae60;' : 'background: rgba(231, 76, 60, 0.1); color: #c0392b;'; ?>">
                                            <?php echo $offer['is_active'] ? 'Active' : 'Inactive'; ?>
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
    
    <!-- Right: Add Form -->
    <div class="card">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Create New Offer</h3>
        <form method="POST">
            <input type="hidden" name="add_offer" value="1">
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Offer Name</label>
                <input type="text" name="offer_name" required placeholder="e.g. Summer Sale" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Discount (%)</label>
                <input type="number" name="discount_percentage" required placeholder="20" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
            </div>
            
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Category (Optional)</label>
                <select name="category_id" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    <option value="">Apply to All Products</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid-2" style="margin-bottom: 20px; gap: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 12px;">Start Date</label>
                    <input type="date" name="start_date" required style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 12px;">End Date</label>
                    <input type="date" name="end_date" required style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-plus-circle"></i> Create Offer
            </button>
        </form>
    </div>
</div>

<script>
    const ctx = document.getElementById('offersChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Active', 'Inactive'],
            datasets: [{
                label: 'Offers',
                data: [<?php echo $active_count; ?>, <?php echo $inactive_count; ?>],
                backgroundColor: ['#2ecc71', '#95a5a6'],
                borderRadius: 4,
                barThickness: 40
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { display: false }, y: { grid: { display: false } } }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
