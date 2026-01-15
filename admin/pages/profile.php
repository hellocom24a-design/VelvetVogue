<?php
// START: Logic
include '../../includes/session.php';
include '../../config/database.php';

requireAdmin();

$message = "";
$error = "";

// Fetch current admin details
$stmt = $conn->prepare("SELECT username, email FROM admins WHERE admin_id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$admin_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $new_username = trim($_POST['username']);
        $new_email = trim($_POST['email']);
        
        // Basic validation
        if (empty($new_username) || empty($new_email)) {
            $error = "Username and email are required.";
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            // Check if username or email already exists for another admin
            $check = $conn->prepare("SELECT admin_id FROM admins WHERE (username = ? OR email = ?) AND admin_id != ?");
            $check->bind_param("ssi", $new_username, $new_email, $_SESSION['admin_id']);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = "Username or email already in use by another administrator.";
            } else {
                $update = $conn->prepare("UPDATE admins SET username = ?, email = ? WHERE admin_id = ?");
                $update->bind_param("ssi", $new_username, $new_email, $_SESSION['admin_id']);
                if ($update->execute()) {
                    $_SESSION['admin_username'] = $new_username;
                    $message = "Profile updated successfully.";
                    $admin_data['username'] = $new_username;
                    $admin_data['email'] = $new_email;
                } else {
                    $error = "Failed to update profile.";
                }
                $update->close();
            }
            $check->close();
        }
    } elseif (isset($_POST['update_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        // Fetch current password
        $stmt = $conn->prepare("SELECT password FROM admins WHERE admin_id = ?");
        $stmt->bind_param("i", $_SESSION['admin_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (password_verify($current, $user['password'])) {
            if ($new === $confirm) {
                if (strlen($new) >= 6) {
                    $hashed = password_hash($new, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE admins SET password = ? WHERE admin_id = ?");
                    $update->bind_param("si", $hashed, $_SESSION['admin_id']);
                    if ($update->execute()) {
                        $message = "Password updated successfully.";
                    } else {
                        $error = "Database error.";
                    }
                    $update->close();
                } else {
                    $error = "New password must be at least 6 characters.";
                }
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}
// END: Logic
include '../includes/header.php';
?>

<div class="dashboard-content">
    <div class="page-title-block" style="text-align: center; display: block;">
        <h1 class="page-title">Admin Profile</h1>
        <p class="breadcrumb">Manage your account details and security.</p>
    </div>
    
    <div style="max-width: 800px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px;">
        
        <!-- Left: Profile Info -->
        <div class="card" style="text-align: center; height: fit-content;">
            <div class="avatar-circle" style="width: 100px; height: 100px; font-size: 40px; margin: 0 auto 20px;">
                <?php echo strtoupper(substr($admin_data['username'] ?? 'A', 0, 1)); ?>
            </div>
            <h2 style="font-size: 20px; color: var(--primary); margin-bottom: 5px;"><?php echo htmlspecialchars($admin_data['username']); ?></h2>
            <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 20px;">Super Administrator</p>
            
            <div style="text-align: left; border-top: 1px solid var(--border); padding-top: 20px;">
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px;">Email Address</label>
                    <div style="font-size: 14px; font-weight: 500;"><?php echo htmlspecialchars($admin_data['email']); ?></div>
                </div>
                <div>
                    <label style="font-size: 12px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px;">Account Status</label>
                    <div style="font-size: 14px; font-weight: 500; color: #27ae60;"><i class="fas fa-check-circle"></i> Active</div>
                </div>
            </div>
        </div>

        <!-- Right: Forms -->
        <div style="display: flex; flex-direction: column; gap: 30px;">
            
            <?php if($message): ?>
                <div style="background: rgba(46, 204, 113, 0.1); color: #27ae60; padding: 15px; border-radius: 8px; border: 1px solid rgba(46, 204, 113, 0.2); text-align: center;">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div style="background: rgba(231, 76, 60, 0.1); color: #c0392b; padding: 15px; border-radius: 8px; border: 1px solid rgba(231, 76, 60, 0.2); text-align: center;">
                     <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Profile Details Form -->
            <div class="card">
                <h3 style="font-size: 16px; margin-bottom: 20px; color: var(--primary);"><i class="fas fa-user-edit"></i> Edit Profile Details</h3>
                <form method="POST">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($admin_data['username']); ?>" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin_data['email']); ?>" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%; padding: 12px;">
                        Save Changes
                    </button>
                </form>
            </div>

            <!-- Password Change Form -->
            <div class="card">
                <h3 style="font-size: 16px; margin-bottom: 20px; color: var(--primary);"><i class="fas fa-shield-alt"></i> Change Password</h3>
                <form method="POST">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Current Password</label>
                        <input type="password" name="current_password" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">New Password</label>
                        <input type="password" name="new_password" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px;">Confirm New Password</label>
                        <input type="password" name="confirm_password" required style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; background: #f8f9fa;">
                    </div>
                    <button type="submit" name="update_password" class="btn btn-secondary" style="width: 100%; padding: 12px;">
                        Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
