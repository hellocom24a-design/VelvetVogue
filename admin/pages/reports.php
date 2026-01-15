<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

// ============================================
// LOGIC SECTION: Handle Filters & Export
// ============================================

// Default date range: Last 30 days
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// CSV Export Logic
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=sales_report_' . $start_date . '_to_' . $end_date . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order ID', 'Customer', 'Date', 'Total Amount', 'Status', 'Payment Method']);
    
    $export_sql = "SELECT o.order_id, u.username, o.created_at, o.total_amount, o.status, o.payment_method 
                   FROM orders o 
                   JOIN users u ON o.user_id = u.user_id 
                   WHERE DATE(o.created_at) BETWEEN ? AND ?
                   ORDER BY o.created_at DESC";
    $export_stmt = $conn->prepare($export_sql);
    $export_stmt->bind_param("ss", $start_date, $end_date);
    $export_stmt->execute();
    $export_result = $export_stmt->get_result();
    
    while ($row = $export_result->fetch_assoc()) {
        fputcsv($output, [
            $row['order_id'],
            $row['username'],
            date('d M Y', strtotime($row['created_at'])),
            '$' . number_format($row['total_amount'], 2),
            ucfirst($row['status']),
            ucfirst($row['payment_method'])
        ]);
    }
    fclose($output);
    exit;
}

// 1. Monthly Revenue Data (Last 12 months - ignoring filters for trend)
try {
    $monthly_revenue_stmt = $conn->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_amount) as revenue 
        FROM orders 
        WHERE status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $monthly_revenue_stmt->execute();
    $monthly_revenue = $monthly_revenue_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $monthly_revenue_stmt->close();
} catch (Exception $e) { $monthly_revenue = []; }

$months = [];
$revenues = [];
foreach($monthly_revenue as $data) {
    $months[] = date('M Y', strtotime($data['month']));
    $revenues[] = (float)$data['revenue'];
}
if (empty($months)) {
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
    $revenues = [0, 0, 0, 0, 0, 0];
}

// 2. Sales by Category (Filtered)
try {
    $category_sales_stmt = $conn->prepare("
        SELECT c.category_name, COUNT(oi.item_id) as total_sales
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN categories c ON p.category_id = c.category_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
        GROUP BY c.category_id, c.category_name
    ");
    $category_sales_stmt->bind_param("ss", $start_date, $end_date);
    $category_sales_stmt->execute();
    $category_sales = $category_sales_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $category_sales_stmt->close();
} catch (Exception $e) { $category_sales = []; }

$category_names = [];
$category_counts = [];
foreach($category_sales as $data) {
    $category_names[] = $data['category_name'];
    $category_counts[] = (int)$data['total_sales'];
}

// 3. Order Status Distribution (Filtered)
try {
    $order_status_stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
    $order_status_stmt->bind_param("ss", $start_date, $end_date);
    $order_status_stmt->execute();
    $order_status = $order_status_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $order_status_stmt->close();
} catch(Exception $e) { $order_status = []; }

$statuses = [];
$status_counts = [];
foreach($order_status as $data) {
    $statuses[] = ucfirst($data['status']);
    $status_counts[] = (int)$data['count'];
}

// 4. Top Products by Sales (Filtered)
try {
    $top_products_stmt = $conn->prepare("
        SELECT p.name, COUNT(oi.item_id) as sales_count
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
        GROUP BY p.product_id, p.name
        ORDER BY sales_count DESC
        LIMIT 10
    ");
    $top_products_stmt->bind_param("ss", $start_date, $end_date);
    $top_products_stmt->execute();
    $top_products = $top_products_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $top_products_stmt->close();
} catch(Exception $e) { $top_products = []; }

$product_names = [];
$product_sales = [];
foreach($top_products as $data) {
    $product_names[] = $data['name'];
    $product_sales[] = (int)$data['sales_count'];
}

include '../includes/header.php';
?>

<div class="page-title-block" style="margin-bottom: 20px;">
    <div>
        <h1 class="page-title">Analytics & Reports</h1>
        <p class="breadcrumb">Deep dive into sales performance and trends.</p>
    </div>
    <div style="display: flex; gap: 15px; align-items: center;">
        <form method="GET" style="display: flex; gap: 10px; align-items: center; background: var(--surface); padding: 10px 15px; border-radius: 12px; border: 1px solid var(--border);">
            <div style="display: flex; flex-direction: column;">
                <label style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">From</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" style="border: none; background: none; font-size: 13px; color: var(--text-main); outline: none;">
            </div>
            <div style="width: 1px; height: 25px; background: var(--border);"></div>
            <div style="display: flex; flex-direction: column;">
                <label style="font-size: 10px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">To</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" style="border: none; background: none; font-size: 13px; color: var(--text-main); outline: none;">
            </div>
            <button type="submit" class="btn btn-primary" style="padding: 8px 15px; font-size: 12px; margin-left: 10px;">
                <i class="fas fa-filter"></i> Filter
            </button>
        </form>
        
        <a href="?export=csv&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-secondary" style="padding: 12px 20px; font-size: 13px; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-file-export"></i> Export CSV
        </a>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 30px;">
    <!-- Monthly Revenue Chart -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Monthly Revenue Trends</h3>
        <div style="height: 300px;">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
    
    <!-- Category Sales Chart -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Sales Distribution by Category</h3>
        <div style="height: 300px;">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 30px;">
    <!-- Top Products -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Top Performing Products</h3>
        <div style="height: 300px;">
            <canvas id="productsChart"></canvas>
        </div>
    </div>
    
    <!-- Order Status -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Order Status Breakdown</h3>
        <div style="height: 300px; position: relative;">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<script>
// Colors Palette
const colors = {
    primary: '#2c3e50',
    secondary: '#3498db',
    accent: '#d4af37',
    success: '#2ecc71',
    info: '#9b59b6',
    warning: '#f1c40f',
    danger: '#e74c3c'
};

// 1. Monthly Revenue
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'Revenue ($)',
            data: <?php echo json_encode($revenues); ?>,
            borderColor: colors.accent,
            backgroundColor: 'rgba(212, 175, 55, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true,
            pointRadius: 4,
            pointBackgroundColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { borderDash: [2, 4] },
                ticks: { callback: (val) => '$' + val }
            },
            x: { grid: { display: false } }
        }
    }
});

// 2. Category Sales
new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($category_names); ?>,
        datasets: [{
            label: 'Items Sold',
            data: <?php echo json_encode($category_counts); ?>,
            backgroundColor: [colors.primary, colors.secondary, colors.accent, colors.info],
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true },
            x: { grid: { display: false } }
        }
    }
});

// 3. Top Products (Horizontal Bar)
new Chart(document.getElementById('productsChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($product_names); ?>,
        datasets: [{
            label: 'Sales Count',
            data: <?php echo json_encode($product_sales); ?>,
            backgroundColor: colors.secondary,
            borderRadius: 4
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true }
        }
    }
});

// 4. Status (Doughnut)
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($statuses); ?>,
        datasets: [{
            data: <?php echo json_encode($status_counts); ?>,
            backgroundColor: [colors.warning, colors.success, colors.danger, colors.info],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8 } }
        },
        cutout: '75%'
    }
});
</script>

<?php include '../includes/footer.php'; ?>
