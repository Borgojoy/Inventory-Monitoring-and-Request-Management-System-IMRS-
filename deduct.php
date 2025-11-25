<?php
session_start();
header("Content-Type: application/json");

// STOP PHP warnings from breaking JSON
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

// Connect to database
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents("php://input"), true);

$code = $input["code"] ?? "";
$deductQty = intval($input["quantity"] ?? 0);

if ($code === "" || $deductQty <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid item code or quantity"]);
    exit;
}

// Fetch item
$query = $conn->prepare("SELECT item_code, item_name, item_unit, unit_cost, in_stocks, out_stocks 
                         FROM items WHERE item_code = ?"); // ✅ Correct table name
$query->bind_param("s", $code);
$query->execute();
$result = $query->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "Item not found"]);
    exit;
}

$item = $result->fetch_assoc();

// Check stock
if ($item["in_stocks"] < $deductQty) {
    echo json_encode(["success" => false, 
                      "message" => "Not enough stock. Available: " . $item["in_stocks"]]);
    exit;
}

// Deduct stock
$newInStocks = $item["in_stocks"] - $deductQty;
$newOutStocks = $item["out_stocks"] + $deductQty;

// Update DB
$update = $conn->prepare("UPDATE items SET in_stocks=?, out_stocks=? WHERE item_code=?");
$update->bind_param("iis", $newInStocks, $newOutStocks, $code);
$update->execute();

// Return CLEAN JSON (no warnings)
echo json_encode([
    "success" => true,
    "message" => "Stock updated",
    "item" => [
        "code" => $item["item_code"],
        "name" => $item["item_name"],
        "unit" => $item["item_unit"],
        "unit_cost" => $item["unit_cost"],
        "in_stocks" => $newInStocks,
        "out_stocks" => $newOutStocks
    ]
]);
exit;
?>
