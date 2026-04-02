<?php
require 'config.php';
$conn->query("ALTER TABLE meetings ADD COLUMN share_token VARCHAR(64) UNIQUE NULL AFTER end_time");

$result = $conn->query("SELECT id FROM meetings WHERE share_token IS NULL");
while ($row = $result->fetch_assoc()) {
    $token = bin2hex(random_bytes(16));
    $conn->query("UPDATE meetings SET share_token = '$token' WHERE id = " . $row['id']);
}
echo "Database updated with share_token column!\n";
?>
