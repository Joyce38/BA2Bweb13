<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get meetings created by user OR where user is an accepted invitee
$query = "
    SELECT DISTINCT m.*, u.full_name as creator_name 
    FROM meetings m
    JOIN users u ON m.user_id = u.id
    LEFT JOIN invitations i ON m.id = i.meeting_id AND i.invitee_id = ? AND i.status = 'accepted'
    WHERE m.user_id = ? OR (i.invitee_id = ? AND i.status = 'accepted')
    ORDER BY m.meeting_date ASC, m.start_time ASC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$meetings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include 'header.php';
?>
<div class="page-header">
    <h1 class="page-title">
        <div style="display:flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:12px; background:rgba(37,99,235,0.1); color:var(--primary-color); margin-right:16px;">
            <i data-lucide="calendar" style="width:24px; height:24px;"></i>
        </div>
        My Calendar
    </h1>
    <a href="create_meeting.php" class="btn btn-primary">
        <i data-lucide="plus"></i> New Meeting
    </a>
</div>

<?php if (empty($meetings)): ?>
    <div class="empty-state">
        <i data-lucide="calendar-x" class="empty-state-icon" style="width: 48px; height: 48px;"></i>
        <h2>No Upcoming Meetings</h2>
        <p style="margin-top: 8px;">You don't have any meetings scheduled yet.</p>
        <a href="create_meeting.php" class="btn btn-primary" style="margin-top: 24px;">Create One Now</a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-2">
        <?php foreach ($meetings as $meeting): ?>
            <?php
            $date = new DateTime($meeting['meeting_date']);
            $start = new DateTime($meeting['start_time']);
            $end = new DateTime($meeting['end_time']);
            $is_creator = ($meeting['user_id'] == $user_id);
            ?>
            <div class="list-card meeting-card">
                <div class="meeting-header">
                    <div class="meeting-date">
                        <span class="meeting-date-month"><?= $date->format('M') ?></span>
                        <span class="meeting-date-day"><?= $date->format('d') ?></span>
                    </div>
                    <div class="meeting-info">
                        <h3 class="meeting-title"><?= htmlspecialchars($meeting['title']) ?></h3>
                        <div class="meeting-time">
                            <i data-lucide="clock" style="width: 14px; height: 14px;"></i>
                            <?= $start->format('g:i A') ?> - <?= $end->format('g:i A') ?>
                        </div>
                    </div>
                    <?php if ($is_creator): ?>
                        <span class="badge badge-accepted" style="align-self: flex-start; margin-left: auto;">Organizer</span>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($meeting['description'])): ?>
                    <p style="font-size: 0.875rem; color: var(--text-muted); padding-top: 12px;"><?= nl2br(htmlspecialchars($meeting['description'])) ?></p>
                <?php endif; ?>
                
                <div class="meeting-footer">
                    <div style="font-size: 0.875rem; color: var(--text-muted); display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="user" style="width: 16px; height: 16px;"></i>
                        Hosted by <?= $is_creator ? 'You' : htmlspecialchars($meeting['creator_name']) ?>
                    </div>
                    <?php if ($is_creator): ?>
                        <div style="display: flex; gap: 8px;">
                            <button onclick="copyLink('<?= htmlspecialchars($meeting['share_token']) ?>')" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.875rem;" title="Copy public share link">
                                <i data-lucide="link" style="width: 14px; height: 14px;"></i> Share
                            </button>
                            <a href="invite_users.php?meeting_id=<?= $meeting['id'] ?>" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.875rem;">
                                <i data-lucide="users" style="width: 14px; height: 14px;"></i> Invite
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
function copyLink(token) {
    const url = window.location.href.split('/').slice(0, -1).join('/') + '/view_meeting.php?token=' + token;
    navigator.clipboard.writeText(url).then(() => {
        alert('Public share link copied to clipboard!');
    }).catch(err => {
        // Fallback for older browsers
        const fallbackInput = document.createElement("input");
        fallbackInput.value = url;
        document.body.appendChild(fallbackInput);
        fallbackInput.select();
        document.execCommand("copy");
        document.body.removeChild(fallbackInput);
        alert('Public share link copied to clipboard!');
    });
}
</script>

<?php include 'footer.php'; ?>
