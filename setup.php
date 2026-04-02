<?php
$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . "\n");
}
echo "Connected successfully to MariaDB.\n";

$sql = file_get_contents(__DIR__ . '/init.sql');
if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "Database schema initialized successfully.\n";
} else {
    echo "Error executing SQL: " . $conn->error . "\n";
}
$conn->close();
?>
