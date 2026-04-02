<?php
require_once 'config.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
if (empty($token)) {
    die("Invalid link.");
}

$stmt = $conn->prepare("SELECT m.*, u.full_name as organizer FROM meetings m JOIN users u ON m.user_id = u.id WHERE m.share_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();
$meeting = $result->fetch_assoc();
$stmt->close();

if (!$meeting) {
    die("Meeting not found or the share link has expired.");
}

$date = new DateTime($meeting['meeting_date']);
$start = new DateTime($meeting['start_time']);
$end = new DateTime($meeting['end_time']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($meeting['title']) ?> - Meeting Invitation</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body style="background-color: var(--bg-color);">
<div class="auth-wrapper">
    <div class="card card-auth" style="max-width: 500px; text-align: center;">
        <div style="display:inline-flex; align-items:center; justify-content:center; width:64px; height:64px; border-radius:16px; background:rgba(37,99,235,0.1); color:var(--primary-color); margin-bottom:24px;">
            <i data-lucide="calendar" style="width:32px; height:32px;"></i>
        </div>
        
        <h1 style="font-size: 1.75rem; font-weight: 700; margin-bottom: 8px;"><?= htmlspecialchars($meeting['title']) ?></h1>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Organized by <span style="font-weight: 500; color: var(--text-main);"><?= htmlspecialchars($meeting['organizer']) ?></span></p>
        
        <div style="background-color: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius); padding: 20px; text-align: left; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                <i data-lucide="calendar-days" style="color: var(--primary-color);"></i>
                <div>
                    <p style="font-weight: 600; font-size: 0.95rem;"><?= $date->format('l, F j, Y') ?></p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <i data-lucide="clock" style="color: var(--primary-color);"></i>
                <div>
                    <p style="font-weight: 600; font-size: 0.95rem;"><?= $start->format('g:i A') ?> - <?= $end->format('g:i A') ?></p>
                </div>
            </div>
        </div>
        
        <?php if (!empty($meeting['description'])): ?>
            <div style="text-align: left; margin-bottom: 24px;">
                <h3 style="font-size: 0.875rem; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;">Agenda & Details</h3>
                <p style="font-size: 0.95rem; color: var(--text-main); line-height: 1.6;"><?= nl2br(htmlspecialchars($meeting['description'])) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <div style="border-top: 1px solid var(--border-color); padding-top: 24px; margin-top: 24px;">
                <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 16px;">To RSVP and add this to your calendar, please log in or sign up below.</p>
                <div style="display: flex; gap: 12px;">
                    <a href="login.php" class="btn btn-outline" style="flex: 1;">Login</a>
                    <a href="register.php" class="btn btn-primary" style="flex: 1;">Sign Up</a>
                </div>
            </div>
        <?php else: ?>
            <div style="border-top: 1px solid var(--border-color); padding-top: 24px; margin-top: 24px;">
                <a href="calendar.php" class="btn btn-primary" style="width: 100%;">View My Calendar</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
    lucide.createIcons();
</script>
</body>
</html>
