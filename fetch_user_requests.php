<?php
header('Content-Type: application/json');

// ==============================
// DATABASE CONNECTION
// ==============================
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(["error" => "Connection failed."]);
    exit;
}

// ==============================
// PARAMETERS
// ==============================
$user_id = intval($_GET['user_id'] ?? 0);
$date = mysqli_real_escape_string($conn, $_GET['date'] ?? "");

if ($user_id === 0 || empty($date)) {
    echo json_encode(["error" => "Missing parameters."]);
    exit;
}

// ==============================
// FETCH REQUEST DETAILS
// ==============================
$query = "
    SELECT 
        r.request_id, r.req_title, r.quantity, r.unit, 
        r.unit_price, r.total_amount, r.particulars, r.date,
        u.first_name, u.middle_name, u.last_name, u.department
    FROM request_ord r
    JOIN users_info u ON r.user_id = u.id
    WHERE r.user_id = $user_id 
      AND r.date = '$date' 
      AND r.is_deleted_admin = 0
";

$result = mysqli_query($conn, $query);

// ==============================
// BUILD RESPONSE
// ==============================
$data = [
    "requests" => []
];

while ($row = mysqli_fetch_assoc($result)) {
    $data["requests"][] = [
        "request_id" => $row['request_id'],
        "user_name" => trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']),
        "department" => $row['department'],
        "date" => $row['date'],
        "req_title" => $row['req_title'],
        "quantity" => $row['quantity'],
        "unit" => $row['unit'],
        "unit_price" => $row['unit_price'],
        "total_amount" => $row['total_amount'],
        "particulars" => $row['particulars']
    ];
}

echo json_encode($data);
?>
