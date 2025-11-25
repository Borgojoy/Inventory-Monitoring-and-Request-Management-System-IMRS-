<?php
session_start();
header('Content-Type: application/json');

// Ensure it's a POST request and user is logged in
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(['success' => false]);
    exit;
}

$id = intval($_POST['id']);
$user_id = $_SESSION['user_id'];

// Update the notification as read
$sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>
