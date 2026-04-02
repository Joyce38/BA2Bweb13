<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Calculate number of unread notifications
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    if (isset($conn)) {
        $uid = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        if ($stmt) {
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $unread_count = $row['count'];
            }
            $stmt->close();
        }
    }
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Scheduler</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
<header>
    <div class="container navbar">
        <a href="calendar.php" class="brand">
            <i data-lucide="calendar-clock"></i>
            Scheduler
        </a>
        <nav class="nav-links">
            <a href="calendar.php" class="<?= $current_page == 'calendar.php' ? 'active' : '' ?>">
                <i data-lucide="calendar"></i>
                <span>Calendar</span>
            </a>
            <a href="create_meeting.php" class="<?= $current_page == 'create_meeting.php' ? 'active' : '' ?>">
                <i data-lucide="plus-circle"></i>
                <span>Create</span>
            </a>
            <a href="notifications.php" class="<?= $current_page == 'notifications.php' ? 'active' : '' ?>" style="position:relative;">
                <i data-lucide="bell"></i>
                <span>Notifications</span>
                <?php if ($unread_count > 0): ?>
                    <span style="position:absolute; top:-5px; right:-10px; background:var(--danger-color); color:white; font-size:10px; padding:2px 6px; border-radius:10px; font-weight:bold;"><?= $unread_count ?></span>
                <?php endif; ?>
            </a>
            <a href="profile.php" class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i data-lucide="user"></i>
                <span>Profile</span>
            </a>
            <a href="logout.php">
                <i data-lucide="log-out"></i>
                <span>Logout</span>
            </a>
        </nav>
    </div>
</header>
<?php endif; ?>

<main class="<?= !isset($no_container) ? 'container' : '' ?>">
