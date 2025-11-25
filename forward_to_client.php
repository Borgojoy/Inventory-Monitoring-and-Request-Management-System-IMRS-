<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$data = json_decode(file_get_contents("php://input"), true);
$requestId = intval($data['request_id']);

if ($requestId > 0) {
    // Get the requestor's name based on the request_id
    $sql = "SELECT ro.requestor_id, u.first_name, u.last_name 
            FROM request_ord ro
            JOIN users u ON ro.requestor_id = u.id
            WHERE ro.request_id = $requestId";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $requestorName = $row['first_name'] . ' ' . $row['last_name'];

        // Update the request status to "Forwarded to Client"
        $updateSql = "UPDATE request_ord SET status = 'Forwarded to Client' WHERE request_id = $requestId";
        if (mysqli_query($conn, $updateSql)) {
            echo json_encode([
                'status' => 'success',
                'requestor_name' => $requestorName
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to forward to client.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Request not found or invalid request ID.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request ID.']);
}
?>
