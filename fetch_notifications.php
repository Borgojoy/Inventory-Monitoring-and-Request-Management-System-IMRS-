<?php
session_start();
$conn = new mysqli("localhost","root","","inventory_db2");


if($conn->connect_error){
    die("Connection failed: " . $conn->connect_error);
}


$sql = "
    SELECT r.request_id, r.quantity, r.date,
           CONCAT(u.first_name, ' ', u.last_name) AS requester_name
    FROM request_ord r
    JOIN users_info u ON r.user_id = u.id
    WHERE r.is_notified = 0
    ORDER BY r.date DESC
    LIMIT 5
";

$result = $conn->query($sql);
$notifications = [];

while($row = $result->fetch_assoc()){
    $notifications[] = [
        "id" => $row['request_id'],
        "message" => "New request from {$row['requester_name']}",
        "created_at" => date("M d, Y", strtotime($row['date']))
    ];
}

$conn->query("UPDATE request_ord SET is_notified = 1 WHERE is_notified = 0");

echo json_encode($notifications);
?>
