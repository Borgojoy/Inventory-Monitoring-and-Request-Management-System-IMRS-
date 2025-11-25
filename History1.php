<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ✅ Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = intval($_POST['delete_id']);
    $deleteQuery = "DELETE FROM finance_requests WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $deleteId);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Record deleted successfully.'); window.location.href='History.php';</script>";
        exit();
    } else {
        echo "<script>alert('Error deleting record.');</script>";
    }
    mysqli_stmt_close($stmt);
}

// ✅ Initialize array to avoid undefined variable error
$emails = [];

// ✅ Handle search and filter
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT * FROM accounting_requests WHERE current_department = 'History'";

if (!empty($search)) {
    $safeSearch = mysqli_real_escape_string($conn, $search);
    $query .= " AND (sender LIKE '%$safeSearch%' OR title LIKE '%$safeSearch%')";
}

if (!empty($statusFilter)) {
    $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
    $query .= " AND status = '$safeStatus'";
}

$query .= " ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $emails[] = $row;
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
<link rel="stylesheet" href="History.css?v=<?php echo time(); ?>">
<style>
.delete-btn {
  background-color: #e74c3c;
  border: none;
  color: white;
  padding: 5px 10px;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  transition: background 0.3s ease;
}
.delete-btn:hover {
  background-color: #c0392b;
}
.email-item {
  position: relative;
  padding-right: 70px; /* space for delete button */
}
.email-item form {
  position: absolute;
  right: 10px;
  top: 10px;
}
</style>
</head>
<body>
<div class="container">
  <header>
    <div class="header-left">
      <div class="logo">
        <div class="icon-container"><i class="fa-solid fa-layer-group"></i></div>
        <span>IMRS</span>
      </div>
    </div>
    <div class="header-right">
      <img src="images/image.png" alt="profile-pic">
    </div>
  </header>

  <div class="content-area">
    <aside class="sidebar">
      <ul class="links">
        <li><a href="Budget_Monitoring.php"><i class="fas fa-coins"></i><span>Budget Monitoring</span></a></li>
        <li><a href="History1.php" class="active"><i class="fas fa-clock-rotate-left"></i><span>History</span></a></li>
        <li><a href="Profile4.php"><i class="fas fa-user"></i><span>Profile</span></a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
      </ul>
    </aside>

    <main class="main-content">
      <div class="header-controls">
        <form method="GET" id="filterForm">
          <input type="text" name="search" placeholder="Search sender or title..." value="<?php echo htmlspecialchars($search); ?>">
          <select name="status" onchange="document.getElementById('filterForm').submit()">
            <option value="">All Status</option>
            <option value="Approved" <?php if($statusFilter=="Approved") echo 'selected'; ?>>Approved</option>
            <option value="Declined" <?php if($statusFilter=="Declined") echo 'selected'; ?>>Declined</option>
          </select>
          <button type="submit">Search</button>
        </form>
      </div>

      <div class="horizontal-layout">
        <div class="email-list" id="emailList">
          <?php if (count($emails) > 0): ?>
            <?php foreach ($emails as $email): ?>
              <div class="email-item" 
                data-id="<?php echo $email['id']; ?>"
                data-item="<?php echo htmlspecialchars($email['item']); ?>"
                data-total="<?php echo htmlspecialchars($email['total_amount']); ?>"
                data-date="<?php echo htmlspecialchars($email['request_date']); ?>"
                data-sender="<?php echo htmlspecialchars($email['sender']); ?>"
                data-title="<?php echo htmlspecialchars($email['title']); ?>"
                data-status="<?php echo htmlspecialchars($email['status']); ?>">

                <form method="POST" onsubmit="return confirmDelete();">
                  <input type="hidden" name="delete_id" value="<?php echo $email['id']; ?>">
                  <button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button>
                </form>

                <strong><?php echo htmlspecialchars($email['title']); ?></strong><br>
                <small>From: <?php echo htmlspecialchars($email['sender']); ?></small><br>
                <?php if ($email['status'] == 'Approved'): ?>
                  <span class="status-approved">Approved</span>
                <?php elseif ($email['status'] == 'Declined'): ?>
                  <span class="status-declined">Declined</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p style="padding: 20px;">No records found in history.</p>
          <?php endif; ?>
        </div>

        <div class="email-body" id="emailBody">
          <p>Select a request to view details.</p>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
function confirmDelete() {
  return confirm('Are you sure you want to delete this record? This action cannot be undone.');
}

document.querySelectorAll('.email-item').forEach(item => {
  item.addEventListener('click', (e) => {
    if (e.target.closest('form')) return; // Prevent click when pressing delete button

    const bodyDiv = document.getElementById('emailBody');
    const title = item.dataset.title;
    const sender = item.dataset.sender;
    const requestDate = item.dataset.date || '—';
    const itemList = item.dataset.item || '';
    const total = item.dataset.total || '0.00';
    const status = item.dataset.status;

    const formattedItems = itemList.split(',').map(i => `<li>${i.trim()}</li>`).join('');

    bodyDiv.innerHTML = `
      <div class="request-card">
        <h2>${title}</h2>
        <hr>
        <div class="request-info">
          <div class="request-header">
            <div class="info-left">
              <p><strong>Requestor:</strong> ${sender}</p>
              <p><strong>Department:</strong> Information Technology</p>
            </div>
            <div class="info-right">
              <p><strong>Date:</strong> ${requestDate}</p>
            </div>
          </div>

          <div class="request-items">
            <h4>Items:</h4>
            <ul class="item-list">${formattedItems}</ul>
          </div>

          <div class="request-total">
            <p><strong>Total Estimated Amount:</strong> ₱${parseFloat(total).toLocaleString()}</p>
          </div>
        </div>

        <p id="statusMessage" class="status-text">Current Status: ${status}</p>
      </div>
    `;
  });
});
</script>
</body>
</html>
