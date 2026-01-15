<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

// Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$status, $order_id]);
    $stmt->close();
}

// Fetch Orders
$sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.created_at DESC";
$result = $conn->query($sql);
$orders = $result->fetch_all(MYSQLI_ASSOC);

// Chart Data: Orders over last 7 days from list
$daily_orders = [];
$today = date('Y-m-d');
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $daily_orders[$date] = 0;
}

foreach($orders as $o) {
    // Only count completed/processing/pending for "volume", ignore cancelled if desired. Let's count all non-cancelled.
    if ($o['status'] !== 'cancelled') {
        $odate = date('Y-m-d', strtotime($o['created_at']));
        if (isset($daily_orders[$odate])) {
            $daily_orders[$odate]++;
        }
    }
}
$chart_dates = [];
$chart_counts = [];
foreach($daily_orders as $date => $count) {
    $chart_dates[] = date('M j', strtotime($date));
    $chart_counts[] = $count;
}

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Order Management</h1>
        <p class="breadcrumb">Track and manage customer orders.</p>
    </div>
</div>

<!-- ORDERS CHART -->
<div class="card mb-4">
    <div class="flex-between mb-4">
        <h3 style="font-size: 16px; color: var(--primary);">Order Volume (Last 7 Days)</h3>
        <span class="badge badge-info">Live Trends</span>
    </div>
    <div style="height: 250px; position: relative;">
        <canvas id="ordersChart"></canvas>
    </div>
</div>

<div class="card table-container">
    <table class="modern-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($orders as $order): ?>
                <tr>
                    <td style="font-weight: 600;">#<?php echo $order['order_id']; ?></td>
                    <td>
                        <div style="font-weight: 500; color: var(--primary);"><?php echo htmlspecialchars($order['username']); ?></div>
                        <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($order['email']); ?></div>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                    <td style="font-weight: 600;">$<?php echo number_format($order['total_amount'], 2); ?></td>
                    <td>
                        <form method="POST" class="status-form">
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                            <select name="status" onchange="this.form.submit()" 
                                style="padding: 6px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; text-transform: uppercase;
                                background: <?php 
                                    switch($order['status']) {
                                        case 'pending': echo '#fff3cd; color: #856404;'; break;
                                        case 'processing': echo '#cce5ff; color: #004085;'; break;
                                        case 'completed': echo '#d4edda; color: #155724;'; break;
                                        case 'cancelled': echo '#f8d7da; color: #721c24;'; break;
                                    }
                                ?>">
                                <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status']=='processing'?'selected':''; ?>>Processing</option>
                                <option value="completed" <?php echo $order['status']=='completed'?'selected':''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                            </select>
                        </form>
                    </td>
                    <td>
                         <!-- View Details Toggle -->
                        <details style="position: relative;">
                            <summary style="list-style: none; cursor: pointer;" class="btn btn-secondary" style="padding: 5px;">
                                <i class="fas fa-eye" style="color: var(--primary);"></i>
                            </summary>
                            <div style="position: absolute; right: 0; bottom: 100%; width: 250px; background: white; border: 1px solid var(--border); padding: 15px; border-radius: 8px; box-shadow: var(--shadow-lg); z-index: 10;">
                                <h4 style="font-size: 12px; font-weight: 700; margin-bottom: 5px; color: var(--text-muted);">SHIPPING ADDRESS</h4>
                                <p style="font-size: 13px; line-height: 1.4;"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                            </div>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if(empty($orders)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <i class="fas fa-shopping-basket" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
            <p>No orders received yet.</p>
        </div>
    <?php endif; ?>
</div>

<script>
    const ctx = document.getElementById('ordersChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_dates); ?>,
            datasets: [{
                label: 'Orders',
                data: <?php echo json_encode($chart_counts); ?>,
                borderColor: '#8e44ad',
                backgroundColor: 'rgba(142, 68, 173, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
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

<?php include '../includes/footer.php'; ?>
