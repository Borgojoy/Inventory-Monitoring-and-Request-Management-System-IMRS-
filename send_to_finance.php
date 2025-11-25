<?php
header("Content-Type: application/json");

// Connect to DB
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);
$user_id = intval($input['user_id'] ?? 0);
$date = $input['date'] ?? '';

if (!$user_id || !$date) {
    echo json_encode(["status" => "error", "message" => "Missing user ID or date."]);
    exit;
}

// Fetch all saved requests for this user/date that are not deleted
$result = $conn->query("SELECT * FROM request_ord WHERE user_id=$user_id AND date='$date' AND is_deleted_admin=0");

if ($result->num_rows === 0) {
    echo json_encode(["status" => "error", "message" => "No saved requests found to send."]);
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    while ($row = $result->fetch_assoc()) {
        // Check if already in request_finance to avoid duplicates
        $check = $conn->query("SELECT COUNT(*) AS cnt FROM request_finance WHERE user_id=$user_id AND date='{$row['date']}' AND req_title='{$row['req_title']}'");
        $checkRow = $check->fetch_assoc();
        if ($checkRow['cnt'] == 0) {
            $stmt = $conn->prepare("INSERT INTO request_finance 
                (user_id, req_title, quantity, unit_price, total_amount, unit, date, particulars, status, current_department, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Accounting', NOW())");
            $stmt->bind_param(
                "isiddsss",
                $row['user_id'],
                $row['req_title'],
                $row['quantity'],
                $row['unit_price'],
                $row['total_amount'],
                $row['unit'],
                $row['date'],
                $row['particulars']
            );
            $stmt->execute();
        }
    }

    // ✅ Update status of all requests in request_ord to "Processing"
    $stmtUpdate = $conn->prepare("UPDATE request_ord SET status='Processing' WHERE user_id=? AND date=? AND is_deleted_admin=0");
    $stmtUpdate->bind_param("is", $user_id, $date);
    $stmtUpdate->execute();

    $conn->commit();
    echo json_encode(["status" => "success", "message" => " Requests sent to Accounting and status updated successfully."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "❌ Error: " . $e->getMessage()]);
}
?>
