<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $requestId = intval($_POST['request_id']);
    $update = "UPDATE request_ord SET is_deleted_admin = 0 WHERE request_id=$requestId";
    mysqli_query($conn, $update);
}

header("Location: recent_deleted.php");
exit();
