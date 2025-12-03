<?php
// mark_notification_read.php
include 'db.php';
session_start();
$user_id = $_SESSION['user_id'] ?? null;
$un_id = isset($_POST['user_notification_id']) ? (int)$_POST['user_notification_id'] : 0;

if (!$user_id || !$un_id) {
    http_response_code(400);
    echo "BAD";
    exit;
}

// Update only if belongs to this user
$stmt = $conn->prepare("UPDATE user_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $un_id, $user_id);
$stmt->execute();

if ($stmt->affected_rows >= 0) {
    echo "OK";
} else {
    http_response_code(500);
    echo "ERR";
}
$stmt->close();
