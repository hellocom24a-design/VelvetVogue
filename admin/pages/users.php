<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

$message = null;

// Handle Delete (optional, usually we disable instead of delete, but for this admin we'll offer delete)
if (isset($_POST['delete_user'])) {
    $id = (int)$_POST['user_id'];
    // Simple delete for now, might have FK constraints.
    // Ideally we should soft-delete or check orders. 
    // For now try delete, if fails shows error implicitly or handled by try-catch
    try {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        $message = "User deleted successfully.";
        $stmt->close();
    } catch (Exception $e) {
        $message = "Cannot delete user with existing orders.";
    }
}

// Fetch Customers
$users_result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $users_result->fetch_all(MYSQLI_ASSOC);

// Chart Data: Registration Trend (Simple)
$count = count($users);

// END: Logic
include '../includes/header.php';
?>

<div class="page-title-block">
    <div>
        <h1 class="page-title">Customer Management</h1>
        <p class="breadcrumb">View and manage registered customers.</p>
    </div>
</div>

<?php if($message): ?>
    <div style="background: rgba(52, 152, 219, 0.1); color: #2980b9; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(52, 152, 219, 0.2);">
        <i class="fas fa-info-circle"></i> <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="card table-container">
    <div class="flex-between mb-4">
        <h3 style="font-size: 16px; color: var(--primary);">Registered Customers (<?php echo $count; ?>)</h3>
        <button class="btn btn-secondary" onclick="window.print()" style="font-size: 12px; padding: 6px 12px;">
            <i class="fas fa-print"></i> Print List
        </button>
    </div>
    
    <table class="modern-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Joined Date</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($users as $user): ?>
                <tr>
                    <td style="color: var(--text-muted);">#<?php echo $user['user_id']; ?></td>
                    <td style="font-weight: 600; color: var(--primary);">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div class="avatar-circle" style="width: 32px; height: 32px; font-size: 12px; background: #e0e6ed; color: #7f8c8d;">
                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                            </div>
                            <?php echo htmlspecialchars($user['username']); ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td style="font-size: 13px; color: var(--text-muted);"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                    <td style="text-align: right;">
                        <form method="POST" onsubmit="return confirm('Delete this user? This action cannot be undone.');">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <button type="submit" name="delete_user" class="btn btn-secondary" style="background: #fee2e2; color: #e74c3c; padding: 6px 12px; font-size: 12px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if(empty($users)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            No customers registered yet.
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
