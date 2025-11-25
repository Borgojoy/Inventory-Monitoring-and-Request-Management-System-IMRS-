<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "inventory_db2");

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

$item_id = $_POST['item_id'];
$in_stocks = $_POST['in_stocks'];
$out_stocks = $_POST['out_stocks'];

$sql = "UPDATE items SET in_stocks=?, out_stocks=? WHERE item_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $in_stocks, $out_stocks, $item_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}

$stmt->close();
$conn->close();
?>
