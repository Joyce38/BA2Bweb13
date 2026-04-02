<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle marking notifications as read
if (isset($_POST['mark_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: notifications.php");
    exit();
}

// Handle accept/decline
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['invitation_id'])) {
    $action = $_POST['action'] === 'accept' ? 'accepted' : 'declined';
    $inv_id = intval($_POST['invitation_id']);
    
    // Verify it belongs to user
    $stmt = $conn->prepare("UPDATE invitations SET status = ? WHERE id = ? AND invitee_id = ?");
    $stmt->bind_param("sii", $action, $inv_id, $user_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $success = "Invitation " . $action . " successfully.";
        
        // Optionally notify inviter
        $stmt2 = $conn->prepare("SELECT i.inviter_id, m.title FROM invitations i JOIN meetings m ON i.meeting_id = m.id WHERE i.id = ?");
        $stmt2->bind_param("i", $inv_id);
        $stmt2->execute();
        $res = $stmt2->get_result();
        if ($inv = $res->fetch_assoc()) {
            $msg = $_SESSION['full_name'] . " " . $action . " your invitation to: " . $inv['title'];
            $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
            $stmt3->bind_param("is", $inv['inviter_id'], $msg);
            $stmt3->execute();
            $stmt3->close();
        }
        $stmt2->close();
    } else {
        $error = "Failed to update invitation status.";
    }
    $stmt->close();
}

// Get pending invitations
$query = "
    SELECT i.id as invitation_id, m.title, m.meeting_date, m.start_time, m.end_time, u.full_name as inviter_name
    FROM invitations i
    JOIN meetings m ON i.meeting_id = m.id
    JOIN users u ON m.user_id = u.id
    WHERE i.invitee_id = ? AND i.status = 'pending'
    ORDER BY m.meeting_date ASC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$invitations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get recent notifications
$query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Mark notifications as read once viewed
if (count($notifications) > 0) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

include 'header.php';
?>
<div class="page-header">
    <h1 class="page-title"><i data-lucide="bell"></i> Notifications</h1>
    <?php if (!empty($notifications) || !empty($invitations)): ?>
        <form method="POST" style="display:inline;">
            <button type="submit" name="mark_read" class="btn btn-outline" style="padding: 6px 16px; font-size: 0.875rem;">
                <i data-lucide="check-check" style="width: 16px; height: 16px;"></i> Mark all as read
            </button>
        </form>
    <?php endif; ?>
</div>

<div class="grid grid-cols-2">
    <div>
        <h2 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 24px; display:flex; align-items:center; gap:8px;">
            <i data-lucide="mail-plus" style="color:var(--primary-color)"></i> Action Required
        </h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><i data-lucide="alert-circle"></i> <span><?= htmlspecialchars($error) ?></span></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success auto-dismiss"><i data-lucide="check-circle"></i> <span><?= htmlspecialchars($success) ?></span></div>
        <?php endif; ?>

        <?php if (empty($invitations)): ?>
            <div class="card empty-state">
                <i data-lucide="mail-open" class="empty-state-icon"></i>
                <h3 style="font-size: 1rem; color: var(--text-main); font-weight: 600;">No pending invitations</h3>
                <p>You're all caught up!</p>
            </div>
        <?php else: ?>
            <div class="list-card">
                <?php foreach ($invitations as $inv): 
                    $date = new DateTime($inv['meeting_date']);
                    $start = new DateTime($inv['start_time']);
                    $end = new DateTime($inv['end_time']);
                ?>
                    <div class="list-item" style="flex-direction: column; align-items: flex-start; gap: 16px;">
                        <div>
                            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 6px;"><?= htmlspecialchars($inv['title']) ?></h3>
                            <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 6px; display:flex; align-items:center; gap:6px;">
                                <i data-lucide="user" style="width: 14px; height: 14px;"></i> Invited by <?= htmlspecialchars($inv['inviter_name']) ?>
                            </p>
                            <p style="font-size: 0.875rem; color: var(--text-muted); display:flex; align-items:center; gap:6px;">
                                <i data-lucide="calendar" style="width: 14px; height: 14px;"></i> <?= $date->format('M d, Y') ?> &bull; <?= $start->format('g:i A') ?> - <?= $end->format('g:i A') ?>
                            </p>
                        </div>
                        <div style="display: flex; gap: 12px; width: 100%;">
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="invitation_id" value="<?= $inv['invitation_id'] ?>">
                                <button type="submit" name="action" value="accept" class="btn btn-primary" style="width:100%;">
                                    <i data-lucide="check" style="width: 16px; height: 16px;"></i> Accept
                                </button>
                            </form>
                            <form method="POST" style="flex:1;">
                                <input type="hidden" name="invitation_id" value="<?= $inv['invitation_id'] ?>">
                                <button type="submit" name="action" value="decline" class="btn btn-outline" style="width:100%; border-color:#fee2e2; color:var(--danger-color);">
                                    <i data-lucide="x" style="width: 16px; height: 16px;"></i> Decline
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <h2 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 24px; display:flex; align-items:center; gap:8px;">
            <i data-lucide="activity" style="color:var(--text-muted)"></i> Recent Activity
        </h2>
        
        <?php if (empty($notifications)): ?>
            <div class="card empty-state">
                <i data-lucide="bell-off" class="empty-state-icon"></i>
                <h3 style="font-size: 1rem; color: var(--text-main); font-weight: 600;">No recent activity</h3>
            </div>
        <?php else: ?>
            <div class="list-card">
                <?php foreach ($notifications as $notif): 
                    $time = new DateTime($notif['created_at']);
                ?>
                    <div class="list-item" style="background-color: <?= $notif['is_read'] ? 'transparent' : '#f0f9ff' ?>; border-left: <?= $notif['is_read'] ? '0' : '3px solid var(--primary-color)' ?>">
                        <div class="list-item-content" style="width: 100%;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 4px;">
                                <p style="font-size: 0.95rem; color: var(--text-main); font-weight: <?= $notif['is_read'] ? '400' : '600' ?>; line-height: 1.4;">
                                    <?= htmlspecialchars($notif['message']) ?>
                                </p>
                            </div>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">
                                <?= $time->format('M d, g:i A') ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include 'footer.php'; ?>
