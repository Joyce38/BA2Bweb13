<?php
require_once 'config.php';
if (isLoggedIn()) {
    header("Location: calendar.php");
} else {
    header("Location: login.php");
}
exit();
?>
