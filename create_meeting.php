<?php
require_once 'config.php';
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_meeting'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $meeting_date = $_POST['meeting_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $user_id = $_SESSION['user_id'];

    if (empty($title) || empty($meeting_date) || empty($start_time) || empty($end_time)) {
        $error = "Please fill in all required fields.";
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $error = "End time must be after start time.";
    } else {
        $share_token = bin2hex(random_bytes(16));
        $stmt = $conn->prepare("INSERT INTO meetings (user_id, title, description, meeting_date, start_time, end_time, share_token) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssss", $user_id, $title, $description, $meeting_date, $start_time, $end_time, $share_token);

        if ($stmt->execute()) {
            $success = "Meeting created successfully! You can now invite participants.";
        } else {
            $error = "An error occurred while creating the meeting.";
        }
        $stmt->close();
    }
}
include 'header.php';
?>
<div class="page-header">
    <h1 class="page-title"><i data-lucide="plus-circle"></i> Create Meeting</h1>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto; margin-bottom: 40px;">
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success auto-dismiss" style="margin-bottom: 24px;">
            <i data-lucide="check-circle"></i>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label class="form-label" for="title">Meeting Title</label>
            <input type="text" id="title" name="title" class="form-control" required placeholder="Ex: Project Kickoff">
        </div>
        
        <div class="form-group">
            <label class="form-label" for="description">Description (Optional)</label>
            <textarea id="description" name="description" class="form-control" placeholder="Context or agenda for the meeting..."></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="meeting_date">Date</label>
            <input type="date" id="meeting_date" name="meeting_date" class="form-control" required min="<?= date('Y-m-d') ?>">
        </div>
        
        <div class="grid grid-cols-2">
            <div class="form-group">
                <label class="form-label" for="start_time">Start Time</label>
                <input type="time" id="start_time" name="start_time" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="end_time">End Time</label>
                <input type="time" id="end_time" name="end_time" class="form-control" required>
            </div>
        </div>
        
        <button type="submit" name="create_meeting" class="btn btn-primary" style="margin-top: 10px;">
            <i data-lucide="calendar-plus"></i>
            Schedule Meeting
        </button>
    </form>
</div>
<?php include 'footer.php'; ?>
