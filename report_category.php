<?php
$conn = new mysqli("localhost", "root", "", "inventory_db2");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';


$validCategories = ['School Uniform', 'Departmental', 'PE uniforms', 'Items', 'all'];
if (!in_array($categoryFilter, $validCategories)) {
    $categoryFilter = 'all'; 
}


$filename = "category_items_report_" . date("Y-m-d_H-i-s") . ".csv";

header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment;filename=\"$filename\"");
header('Cache-Control: max-age=0');

$output = fopen('php://output', 'w');

fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

if ($categoryFilter === 'all') {
    fputcsv($output, ['Inventory Report - All Categories']);
} else {
    fputcsv($output, ['Inventory Report - ' . $categoryFilter]);
}
fputcsv($output, []); 

fputcsv($output, [
    'Item ID',
    'Item Name',
    'Category',
    'Quantity',
    'Unit',
    'Unit Cost (₱)',
    'Total Cost (₱)',
    'Date Added'
]);


if ($categoryFilter === 'all') {
    $stmt = $conn->prepare("SELECT item_id, item_name, category_name, item_qty, item_unit, unit_cost, total_cost, date 
                            FROM items ORDER BY category_name, item_name");
} else {
    $stmt = $conn->prepare("SELECT item_id, item_name, category_name, item_qty, item_unit, unit_cost, total_cost,  date 
                            FROM items WHERE category_name = ? ORDER BY item_name");
    $stmt->bind_param("s", $categoryFilter);
}

$stmt->execute();
$result = $stmt->get_result();


if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['item_id'],
            $row['item_name'],
            $row['category_name'],
            $row['item_qty'],
            $row['item_unit'],
            '₱' . number_format($row['unit_cost'], 2),
            '₱' . number_format($row['total_cost'], 2),
            $row['date']
        ]);
    }
} else {
    fputcsv($output, ['No items available for this category.']);
}

fclose($output);
$stmt->close();
$conn->close();
exit();
?>
