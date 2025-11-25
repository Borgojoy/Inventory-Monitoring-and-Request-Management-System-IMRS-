<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed"]));
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';

// Updated SQL to include in_stocks and out_stocks, remove item_id and date
$sql = "SELECT item_code, item_name, item_unit, item_qty, unit_cost, total_cost, category_name, in_stocks, out_stocks
        FROM items
        WHERE (item_name LIKE ? OR item_code LIKE ?)";

$params = [];
$types = "ss";
$searchTerm = "%$search%";
$params[] = &$searchTerm;
$params[] = &$searchTerm;

if ($category !== "all") {
    $sql .= " AND category_name = ?";
    $types .= "s";
    $params[] = &$category;
}

$sql .= " ORDER BY item_code ASC";

$stmt = $conn->prepare($sql);

// Bind parameters dynamically
$tmp = array_merge([$types], $params);
$refs = [];
foreach ($tmp as $key => $value) {
    $refs[$key] = &$tmp[$key];
}
call_user_func_array([$stmt, 'bind_param'], $refs);

$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

echo json_encode($items);
$conn->close();
?>
