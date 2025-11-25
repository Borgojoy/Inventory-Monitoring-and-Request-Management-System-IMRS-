<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get approved_id from URL for highlighting
$highlightId = isset($_GET['approved_id']) ? intval($_GET['approved_id']) : 0;

// Fetch approved requests
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT * FROM approve_requests WHERE status != 'Deleted'";

if (!empty($search)) {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $query .= " AND (sender LIKE '%$safeSearch%' OR title LIKE '%$safeSearch%')";
}

if (!empty($statusFilter)) {
    $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
    $query .= " AND status = '$safeStatus'";
}

$query .= " ORDER BY request_date DESC";

$result = $conn->query($query);

$requests = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>History | IMRS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
.email-item {
    border: 1px solid #ccc;
    padding: 10px;
    margin-bottom: 8px;
    border-radius: 6px;
    cursor: pointer;
}
.highlight {
    border: 2px solid #28a745;
    background-color: #e6f7e6;
}
</style>
</head>
<body>
<div class="container">
    <h2>History of Approved Requests</h2>

    <div id="requestList">
        <?php if (!empty($requests)): ?>
            <?php foreach ($requests as $req): ?>
                <div class="email-item <?php echo ($req['id'] === $highlightId) ? 'highlight' : ''; ?>"
                     data-id="<?php echo $req['id']; ?>"
                     data-title="<?php echo htmlspecialchars($req['title']); ?>"
                     data-sender="<?php echo htmlspecialchars($req['sender']); ?>"
                     data-date="<?php echo htmlspecialchars($req['request_date']); ?>"
                     data-status="<?php echo htmlspecialchars($req['status']); ?>"
                     data-item="<?php echo htmlspecialchars($req['item']); ?>"
                     data-total="<?php echo htmlspecialchars($req['total_amount']); ?>">
                    <strong><?php echo htmlspecialchars($req['title']); ?></strong><br>
                    <small>From: <?php echo htmlspecialchars($req['sender']); ?></small><br>
                    <span>Status: <?php echo htmlspecialchars($req['status']); ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No approved requests found.</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Scroll to highlighted request
window.addEventListener('DOMContentLoaded', () => {
    const highlighted = document.querySelector('.highlight');
    if (highlighted) {
        highlighted.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>
</body>
</html>
