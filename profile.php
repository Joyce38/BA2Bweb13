<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    
    // Check if email belongs to someone else
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "Email address is already in use by another account.";
    } else {
        $stmt2 = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $stmt2->bind_param("ssi", $full_name, $email, $user_id);
        if ($stmt2->execute()) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully.";
        } else {
            $error = "Failed to update profile.";
        }
        $stmt2->close();
    }
    $stmt->close();
}

// Fetch current user details
$stmt = $conn->prepare("SELECT username, email, full_name, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$joined = new DateTime($user['created_at']);

include 'header.php';
?>
<div class="page-header">
    <h1 class="page-title"><i data-lucide="user"></i> My Profile</h1>
</div>

<div class="grid grid-cols-2">
    <div>
        <div class="card">
            <h2 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 24px;">Profile Details</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><i data-lucide="alert-circle"></i> <span><?= htmlspecialchars($error) ?></span></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success auto-dismiss"><i data-lucide="check-circle"></i> <span><?= htmlspecialchars($success) ?></span></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="background-color: var(--bg-color); cursor: not-allowed; color: var(--text-muted);">
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 6px;"><i data-lucide="info" style="width: 12px; height: 12px; vertical-align: -2px;"></i> Usernames cannot be changed.</p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= htmlspecialchars($user['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($user['email']) ?>">
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary" style="margin-top: 8px;">
                    <i data-lucide="save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
    
    <div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; min-height: 350px;">
            <div class="avatar" style="width: 120px; height: 120px; font-size: 3rem; margin-bottom: 20px; box-shadow: var(--shadow-sm);">
                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
            </div>
            <h2 style="font-size: 1.75rem; font-weight: 700; margin-bottom: 4px;"><?= htmlspecialchars($user['full_name']) ?></h2>
            <p style="color: var(--text-muted); margin-bottom: 32px; font-size: 1.125rem;">@<?= htmlspecialchars($user['username']) ?></p>
            
            <div style="background-color: var(--bg-color); border-radius: var(--radius); padding: 16px 32px; display: inline-block; border: 1px solid var(--border-color);">
                <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 4px; display:flex; align-items:center; justify-content:center; gap:6px;">
                    <i data-lucide="calendar-days" style="width:14px; height:14px;"></i> Member Since
                </p>
                <p style="font-weight: 600; font-size: 1.125rem; color: var(--text-main);"><?= $joined->format('F j, Y') ?></p>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
