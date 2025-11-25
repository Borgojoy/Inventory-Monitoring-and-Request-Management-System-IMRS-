<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed"]));
}

$sql = "SELECT 
            item_id, 
            item_code, 
            item_name, 
            item_unit, 
            item_qty, 
            unit_cost, 
            total_cost, 
            COALESCE(in_stocks, item_qty) AS in_stocks, 
            COALESCE(out_stocks, 0) AS out_stocks, 
            category_name 
        FROM items 
        ORDER BY item_code ASC";

$result = $conn->query($sql);
$items = [];

while ($row = $result->fetch_assoc()) {
    // ✅ Ensure proper numeric formatting
    $row['unit_cost'] = (float)$row['unit_cost'];
    $row['total_cost'] = (float)$row['total_cost'];
    $row['item_qty'] = (int)$row['item_qty'];
    $row['in_stocks'] = (int)$row['in_stocks'];
    $row['out_stocks'] = (int)$row['out_stocks'];
    $items[] = $row;
}

echo json_encode($items);
$conn->close();
?>
