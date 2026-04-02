<?php
require_once 'config.php';
requireLogin();

$meeting_id = isset($_GET['meeting_id']) ? intval($_GET['meeting_id']) : 0;
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Verify meeting exists and belongs to current user
$stmt = $conn->prepare("SELECT title, meeting_date, start_time, end_time FROM meetings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $meeting_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$meeting = $result->fetch_assoc();
$stmt->close();

if (!$meeting) {
    header("Location: calendar.php");
    exit();
}

// Handle invite action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['invite_user'])) {
    $invitee_id = intval($_POST['invitee_id']);
    
    // Check if already invited
    $stmt = $conn->prepare("SELECT id FROM invitations WHERE meeting_id = ? AND invitee_id = ?");
    $stmt->bind_param("ii", $meeting_id, $invitee_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $error = "User already invited back to this meeting.";
    } else {
        // Insert invitation
        $stmt2 = $conn->prepare("INSERT INTO invitations (meeting_id, inviter_id, invitee_id) VALUES (?, ?, ?)");
        $stmt2->bind_param("iii", $meeting_id, $user_id, $invitee_id);
        if ($stmt2->execute()) {
            // Create notification for the invitee
            $msg = $_SESSION['full_name'] . " invited you to: " . $meeting['title'];
            $link = "notifications.php";
            $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
            $stmt3->bind_param("iss", $invitee_id, $msg, $link);
            $stmt3->execute();
            $stmt3->close();
            
            $success = "Invitation sent successfully!";
        } else {
            $error = "Failed to send invitation.";
        }
        $stmt2->close();
    }
    $stmt->close();
}

// Get search query if any
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$users_result = [];

if ($search !== '') {
    $search_param = '%' . $search . '%';
    // Find users except current user and those already invited
    $query = "
        SELECT u.id, u.username, u.full_name, u.email 
        FROM users u 
        WHERE u.id != ? 
        AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)
        AND u.id NOT IN (SELECT invitee_id FROM invitations WHERE meeting_id = ?)
        LIMIT 20
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("isssi", $user_id, $search_param, $search_param, $search_param, $meeting_id);
    $stmt->execute();
    $users_result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // Just get some recent users not invited to this meeting
    $query = "
        SELECT u.id, u.username, u.full_name, u.email 
        FROM users u 
        WHERE u.id != ? 
        AND u.id NOT IN (SELECT invitee_id FROM invitations WHERE meeting_id = ?)
        ORDER BY u.created_at DESC LIMIT 10
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $user_id, $meeting_id);
    $stmt->execute();
    $users_result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Get currently invited users
$invited_query = "
    SELECT u.full_name, u.email, i.status 
    FROM invitations i 
    JOIN users u ON i.invitee_id = u.id 
    WHERE i.meeting_id = ?
    ORDER BY CASE i.status WHEN 'accepted' THEN 1 WHEN 'pending' THEN 2 ELSE 3 END
";
$stmt = $conn->prepare($invited_query);
$stmt->bind_param("i", $meeting_id);
$stmt->execute();
$invited_users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$date = new DateTime($meeting['meeting_date']);
$start = new DateTime($meeting['start_time']);

include 'header.php';
?>
<div class="page-header">
    <div style="display: flex; align-items: center; gap: 16px;">
        <a href="calendar.php" class="btn btn-outline" style="padding: 8px;"><i data-lucide="arrow-left"></i></a>
        <h1 class="page-title">Invite to "<?= htmlspecialchars($meeting['title']) ?>"</h1>
    </div>
</div>

<div class="grid grid-cols-2">
    <div>
        <div class="card" style="margin-bottom: 24px;">
            <h2 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 16px;">Search Users</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i data-lucide="alert-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success auto-dismiss">
                    <i data-lucide="check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="GET" action="" style="display: flex; gap: 8px; margin-bottom: 24px;">
                <input type="hidden" name="meeting_id" value="<?= $meeting_id ?>">
                <input type="text" name="search" class="form-control" placeholder="Search by name, username, or email..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary" style="padding: 0 16px;"><i data-lucide="search"></i></button>
            </form>

            <?php if (empty($users_result)): ?>
                <p style="color: var(--text-muted); font-size: 0.875rem; text-align: center; padding: 24px 0;">No available users found matching your search.</p>
            <?php else: ?>
                <div class="list-card">
                    <?php foreach ($users_result as $u): ?>
                        <div class="list-item">
                            <div class="list-item-content">
                                <h3><?= htmlspecialchars($u['full_name']) ?> <span style="font-weight:normal; color:var(--text-muted); font-size:0.875rem;">(@<?= htmlspecialchars($u['username']) ?>)</span></h3>
                                <p><?= htmlspecialchars($u['email']) ?></p>
                            </div>
                            <form method="POST" action="">
                                <input type="hidden" name="invitee_id" value="<?= $u['id'] ?>">
                                <button type="submit" name="invite_user" class="btn btn-primary btn-sm" style="padding: 6px 12px; font-size:0.875rem;">
                                    <i data-lucide="user-plus" style="width: 14px; height: 14px; margin-right: 4px;"></i> Invite
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div>
        <div class="card">
            <h2 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 16px;">Invited Participants (<?= count($invited_users) ?>)</h2>
            <?php if (empty($invited_users)): ?>
                <p style="color: var(--text-muted); font-size: 0.875rem;">You haven't invited anyone to this meeting yet.</p>
            <?php else: ?>
                <div class="list-card">
                    <?php foreach ($invited_users as $iu): ?>
                        <div class="list-item">
                            <div class="list-item-content">
                                <h3 style="font-size:0.95rem; margin-bottom:0;"><?= htmlspecialchars($iu['full_name']) ?></h3>
                                <p style="font-size:0.75rem; margin-top:2px;"><?= htmlspecialchars($iu['email']) ?></p>
                            </div>
                            <?php if ($iu['status'] == 'accepted'): ?>
                                <span class="badge badge-accepted">Accepted</span>
                            <?php elseif ($iu['status'] == 'declined'): ?>
                                <span class="badge badge-declined">Declined</span>
                            <?php else: ?>
                                <span class="badge badge-pending">Pending</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>
