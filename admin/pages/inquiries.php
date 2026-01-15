<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

// Handle Update Status
if (isset($_POST['resolve_inquiry'])) {
    $id = (int)$_POST['inquiry_id'];
    $stmt = $conn->prepare("UPDATE inquiries SET status = 'resolved' WHERE inquiry_id = ?");
    $stmt->execute([$id]);
    $stmt->close();
}

// Fetch Inquiries
$sql = "SELECT i.*, u.username, u.email 
        FROM inquiries i 
        LEFT JOIN users u ON i.user_id = u.user_id 
        ORDER BY i.created_at DESC";
$result = $conn->query($sql);
$inquiries = $result->fetch_all(MYSQLI_ASSOC);

// Chart Data
$pending = 0;
$resolved = 0;
foreach($inquiries as $i) {
    if($i['status'] == 'pending') $pending++;
    else $resolved++;
}

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Customer Inquiries</h1>
        <p class="breadcrumb">Support tickets and customer messages.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 3fr 1fr; gap: 30px; align-items: start;">
    
    <div class="card table-container">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Inbox</h3>
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>From</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($inquiries)): ?>
                    <tr><td colspan="6" style="padding: 20px; text-align: center; color: var(--text-muted);">No inquiries found.</td></tr>
                <?php else: ?>
                    <?php foreach($inquiries as $inq): ?>
                        <tr>
                            <td style="font-weight: 600; color: var(--primary);"><?php echo htmlspecialchars($inq['subject']); ?></td>
                            <td>
                                <?php if($inq['username']): ?>
                                    <div style="font-weight: 500; font-size: 13px;"><?php echo htmlspecialchars($inq['username']); ?></div>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-style: italic;">Guest</span>
                                <?php endif; ?>
                            </td>
                            <td style="width: 35%; color: var(--text-main); font-size: 13px; line-height: 1.4;">
                                <?php echo htmlspecialchars($inq['message']); ?>
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);">
                                <?php echo date('M j, Y', strtotime($inq['created_at'])); ?>
                            </td>
                            <td>
                                <?php if($inq['status'] == 'resolved'): ?>
                                    <span class="badge badge-success">Resolved</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if($inq['status'] == 'pending'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="inquiry_id" value="<?php echo $inq['inquiry_id']; ?>">
                                        <button type="submit" name="resolve_inquiry" class="btn btn-primary" style="padding: 5px 10px; font-size: 11px;">
                                            <i class="fas fa-check"></i> Solve
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color: #2ecc71; font-size: 12px;"><i class="fas fa-check-double"></i> Done</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Chart -->
    <div class="card">
        <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Resolution Status</h3>
        <div style="height: 200px; position: relative;">
            <canvas id="inquiryChart"></canvas>
        </div>
        <div style="margin-top: 20px; font-size: 13px; color: var(--text-muted); text-align: center;">
            You have <?php echo $pending; ?> pending inquiries.
        </div>
    </div>

</div>

<script>
    const ctx = document.getElementById('inquiryChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Resolved', 'Pending'],
            datasets: [{
                data: [<?php echo $resolved; ?>, <?php echo $pending; ?>],
                backgroundColor: ['#2ecc71', '#f1c40f'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true } }
            },
            cutout: '70%'
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
