<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['email'])) {
    echo json_encode(['requests'=>[], 'counts'=>[]]);
    exit();
}

$conn = mysqli_connect("localhost","root","","inventory_db2");
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }

$email = $_SESSION['email'];

// Recent requests
$sql = "SELECT id, title, item, quantity, unit, request_date, status, current_department
        FROM approve_requests
        WHERE sender = ?
        ORDER BY request_date DESC
        LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s",$email);
$stmt->execute();
$res = $stmt->get_result();
$requests = $res->fetch_all(MYSQLI_ASSOC);

// Counts
$statuses = ['Pending','Processing','Approved','Rejected'];
$counts = [];
foreach($statuses as $s){
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM approve_requests WHERE status=? AND sender=?");
    $stmt->bind_param("ss",$s,$email);
    $stmt->execute();
    $counts[$s] = $stmt->get_result()->fetch_assoc()['total'];
}

// Total
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM approve_requests WHERE sender=?");
$stmt->bind_param("s",$email);
$stmt->execute();
$counts['total'] = $stmt->get_result()->fetch_assoc()['total'];

echo json_encode(['requests'=>$requests,'counts'=>$counts]);
