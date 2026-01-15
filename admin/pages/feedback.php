<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

// Handle Admin Reply
if (isset($_POST['submit_reply'])) {
    $review_id = (int)$_POST['review_id'];
    $reply_text = trim($_POST['reply_text']);
    $now = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("UPDATE product_reviews SET admin_reply = ?, replied_at = ? WHERE review_id = ?");
    $stmt->bind_param("ssi", $reply_text, $now, $review_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch Feedback
$sql = "SELECT r.*, u.username, p.name as product_name, p.image_url 
        FROM product_reviews r 
        JOIN users u ON r.user_id = u.user_id 
        JOIN products p ON r.product_id = p.product_id 
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
$feedbacks = $result->fetch_all(MYSQLI_ASSOC);

// Chart Data: Ratings Distribution
$ratings = [1=>0, 2=>0, 3=>0, 4=>0, 5=>0];
$total_rating = 0;
$count = count($feedbacks);
foreach($feedbacks as $f) {
    if(isset($ratings[$f['rating']])) $ratings[$f['rating']]++;
    $total_rating += $f['rating'];
}
$average = $count > 0 ? round($total_rating / $count, 1) : 0;

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Customer Feedback</h1>
        <p class="breadcrumb">Reviews and ratings from your customers.</p>
    </div>
</div>

<div class="grid-2" style="grid-template-columns: 1fr 3fr; gap: 30px; align-items: start;">
    
    <!-- Left: Stats & Chart -->
    <div style="display: flex; flex-direction: column; gap: 30px;">
        <div class="card" style="text-align: center;">
            <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 10px;">Average Rating</h3>
            <div style="font-size: 48px; font-weight: 700; color: var(--accent);"><?php echo $average; ?></div>
            <div style="margin-bottom: 20px;">
                <?php for($i=1; $i<=5; $i++): ?>
                    <span style="font-size: 20px; color: <?php echo $i <= round($average) ? '#f1c40f' : '#ddd'; ?>;"><i class="ri-star-fill"></i></span>
                <?php endfor; ?>
            </div>
            <p style="font-size: 13px; color: var(--text-muted);">Based on <?php echo $count; ?> reviews</p>
        </div>

        <div class="card">
            <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Rating Distribution</h3>
            <div style="height: 200px; position: relative;">
                <canvas id="ratingChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Right: Feedback Grid -->
    <div>
         <h3 style="font-size: 16px; color: var(--primary); margin-bottom: 20px;">Recent Reviews</h3>
         <div class="grid-container" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($feedbacks as $feedback): ?>
                <div class="card" style="margin-bottom: 0; display: flex; flex-direction: column;">
                    <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                        <img src="../../assets/images/products/<?php echo htmlspecialchars($feedback['image_url']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                        <div>
                            <div style="font-weight: 600; font-size: 14px; color: var(--primary);"><?php echo htmlspecialchars($feedback['product_name']); ?></div>
                            <div style="font-size: 12px; color: var(--text-muted);">by <?php echo htmlspecialchars($feedback['username']); ?></div>
                        </div>
                    </div>

                    <div style="margin-bottom: 10px;">
                        <?php for($i=1; $i<=5; $i++): ?>
                            <span style="color: <?php echo $i <= $feedback['rating'] ? '#f1c40f' : '#ddd'; ?>;"><i class="ri-star-fill"></i></span>
                        <?php endfor; ?>
                    </div>

                    <p style="font-size: 14px; line-height: 1.5; color: var(--text-main); margin-bottom: 15px; flex: 1;">
                        "<?php echo htmlspecialchars($feedback['review_text']); ?>"
                    </p>

                    <?php if ($feedback['admin_reply']): ?>
                        <div style="background: #f8f9fa; border-left: 3px solid var(--accent); padding: 12px; border-radius: 4px; margin-bottom: 15px;">
                            <div style="font-size: 12px; font-weight: 600; color: var(--accent); margin-bottom: 5px;">Admin Reply:</div>
                            <p style="font-size: 13px; color: var(--text-main); margin: 0;">
                                <?php echo htmlspecialchars($feedback['admin_reply']); ?>
                            </p>
                            <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">
                                Replied on <?php echo date('d M Y', strtotime($feedback['replied_at'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border); padding-top: 15px; margin-top: auto;">
                        <span style="font-size: 12px; color: var(--text-muted);"><?php echo date('d M Y', strtotime($feedback['created_at'])); ?></span>
                        <button onclick="toggleReplyForm(<?php echo $feedback['review_id']; ?>)" style="background: none; border: none; color: var(--accent); cursor: pointer; font-size: 12px; font-weight: 500;">
                            <i class="fas fa-reply"></i> <?php echo $feedback['admin_reply'] ? 'Edit Reply' : 'Reply'; ?>
                        </button>
                    </div>

                    <!-- Reply Form (Hidden by default) -->
                    <div id="reply-form-<?php echo $feedback['review_id']; ?>" style="display: none; margin-top: 15px; padding-top: 15px; border-top: 1px dashed var(--border);">
                        <form method="POST">
                            <input type="hidden" name="review_id" value="<?php echo $feedback['review_id']; ?>">
                            <textarea name="reply_text" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 4px; font-size: 13px; min-height: 80px; margin-bottom: 10px;" placeholder="Type your reply here..."><?php echo htmlspecialchars($feedback['admin_reply'] ?? ''); ?></textarea>
                            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                                <button type="button" onclick="toggleReplyForm(<?php echo $feedback['review_id']; ?>)" class="btn-secondary" style="padding: 5px 12px; font-size: 12px;">Cancel</button>
                                <button type="submit" name="submit_reply" class="btn-primary" style="padding: 5px 12px; font-size: 12px;">Submit Reply</button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if(empty($feedbacks)): ?>
            <div style="padding: 40px; text-align: center; color: var(--text-muted); background: white; border-radius: 8px; border: 1px dashed var(--border);">
                No feedback received yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleReplyForm(id) {
        const form = document.getElementById('reply-form-' + id);
        if (form.style.display === 'none') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }

    const ctx = document.getElementById('ratingChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['5 Star', '4 Star', '3 Star', '2 Star', '1 Star'],
            datasets: [{
                label: 'Count',
                data: [<?php echo $ratings[5]; ?>, <?php echo $ratings[4]; ?>, <?php echo $ratings[3]; ?>, <?php echo $ratings[2]; ?>, <?php echo $ratings[1]; ?>],
                backgroundColor: ['#2ecc71', '#3498db', '#f1c40f', '#e67e22', '#e74c3c'],
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, grid: { display: false } } }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>
