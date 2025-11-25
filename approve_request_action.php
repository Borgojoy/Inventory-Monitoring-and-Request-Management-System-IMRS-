<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$data = json_decode(file_get_contents("php://input"), true);
$requestId = intval($data['request_id']);

if ($requestId > 0) {
    // Update the request status to "Approved"
    $sql = "UPDATE request_ord SET status = 'Approved' WHERE request_id = $requestId";
    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update status.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request ID.']);
}
?>
