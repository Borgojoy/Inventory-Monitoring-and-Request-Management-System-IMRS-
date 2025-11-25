<?php

$conn = new mysqli("localhost", "root", "", "inventory_db2");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment;filename=\"full_inventory_report.csv\"");
header('Cache-Control: max-age=0');


$output = fopen('php://output', 'w');

fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['Full Inventory Report']);
fputcsv($output, []); 

$result = $conn->query("SELECT item_id, item_name, item_code, category_name, item_unit, item_qty, unit_cost, total_cost, date
                        FROM items");

fputcsv($output, ['ID', 'Name', 'Code', 'Category', 'Unit', 'Quantity', 'Unit Cost', 'Total Cost', 'Date']);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['item_id'],
        $row['item_name'],
        $row['item_code'],
        $row['category_name'],
        $row['item_unit'],
        $row['item_qty'],
        '₱' . number_format($row['unit_cost'], 2),
        '₱' . number_format($row['total_cost'], 2),  
        $row['date']
    ]);
}

fclose($output);
exit();
?>
