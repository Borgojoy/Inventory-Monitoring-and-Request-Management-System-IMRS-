<?php
header("Content-Type: application/json");

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$user_id = intval($input['user_id'] ?? 0);
$date = $input['date'] ?? '';
$requests = $input['requests'] ?? [];

if (!$user_id || !$date || empty($requests)) {
    echo json_encode(["status" => "error", "message" => "Missing data."]);
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    foreach ($requests as $req) {
        $req_id = intval($req['request_id']);
        $unit_price = floatval($req['unit_price'] ?? 0);
        $total_amount = floatval($req['total_amount'] ?? 0);

        // Update request_ord WITHOUT changing status
        $stmt = $conn->prepare("UPDATE request_ord SET unit_price=?, total_amount=? WHERE request_id=? AND is_deleted_admin=0");
        $stmt->bind_param("ddi", $unit_price, $total_amount, $req_id);
        $stmt->execute();

        // Insert into request_finance if not exists yet
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM request_finance WHERE user_id=$user_id AND date='$date' AND req_title=(SELECT req_title FROM request_ord WHERE request_id=$req_id)");
        $row = $res->fetch_assoc();
        if ($row['cnt'] == 0) {
            $r = $conn->query("SELECT req_title, quantity, unit, particulars FROM request_ord WHERE request_id=$req_id")->fetch_assoc();
            $stmt2 = $conn->prepare("INSERT INTO request_finance 
                (user_id, req_title, quantity, unit_price, total_amount, unit, date, particulars, status, current_department, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Accounting', NOW())");
            $stmt2->bind_param(
                "isiddsss",
                $user_id,
                $r['req_title'],
                $r['quantity'],
                $unit_price,
                $total_amount,
                $r['unit'],
                $date,
                $r['particulars']
            );
            $stmt2->execute();
        }
    }

    $conn->commit();
    echo json_encode(["status" => "success", "message" => "✅ Requests saved and ready for Accounting."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => "❌ Error: " . $e->getMessage()]);
}
?>
