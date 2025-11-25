<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ✅ Handle "soft delete" (just update status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = intval($_POST['delete_id']);
    $updateQuery = "UPDATE finance_requests SET status = 'Deleted' WHERE id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "i", $deleteId);

    if (mysqli_stmt_execute($stmt)) {
        echo "success";
    } else {
        echo "error";
    }
    exit;
}

$emails = [];
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT * FROM finance_requests WHERE current_department = 'History' AND status != 'Deleted'";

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
.toast {
  visibility: hidden;
  min-width: 250px;
  background-color: #333;
  color: #fff;
  text-align: center;
  border-radius: 6px;
  padding: 14px;
  position: fixed;
  z-index: 9999;
  left: 50%;
  bottom: 30px;
  transform: translateX(-50%);
  font-size: 14px;
  opacity: 0;
  transition: opacity 0.5s ease, bottom 0.5s ease;
}
.toast.show {
  visibility: visible;
  opacity: 1;
  bottom: 50px;
}

.delete-btn {
  background-color: #e74c3c;
  border: none;
  color: white;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  transition: background 0.3s ease;
  margin-top: 20px;
}
.delete-btn:hover {
  background-color: #c0392b;
}
.request-card form {
  text-align: right;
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
        <li><a href="Finance.php"><i class="fas fa-file-invoice"></i><span>Accounting</span></a></li>
        <li><a href="History.php" class="active"><i class="fas fa-clock-rotate-left"></i><span>History</span></a></li>
        <li><a href="Profile3.php"><i class="fas fa-user"></i><span>Profile</span></a></li>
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

<!-- Toast -->
<div id="toast" class="toast">Record deleted successfully.</div>

<script>
const emailItems = document.querySelectorAll('.email-item');
const emailBody = document.getElementById('emailBody');
const toast = document.getElementById('toast');

function showToast(message) {
  toast.textContent = message;
  toast.className = "toast show";
  setTimeout(() => { toast.className = "toast"; }, 3000);
}

emailItems.forEach(item => {
  item.addEventListener('click', () => {
    const id = item.dataset.id;
    const title = item.dataset.title;
    const sender = item.dataset.sender;
    const requestDate = item.dataset.date || '—';
    const itemList = item.dataset.item || '';
    const total = item.dataset.total || '0.00';
    const status = item.dataset.status;

    const formattedItems = itemList.split(',').map(i => `<li>${i.trim()}</li>`).join('');

    emailBody.innerHTML = `
      <div class="request-card" data-id="${id}">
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
        <p class="status-text">Current Status: ${status}</p>
        <button class="delete-btn"><i class="fas fa-trash"></i> Delete Record</button>
      </div>
    `;

    const deleteBtn = document.querySelector('.delete-btn');
    deleteBtn.addEventListener('click', async () => {
      if (confirm('Are you sure you want to mark this record as deleted?')) {
        const formData = new FormData();
        formData.append('delete_id', id);

        const res = await fetch('History.php', {
          method: 'POST',
          body: formData
        });
        const result = await res.text();

        if (result.trim() === 'success') {
          showToast('Record marked as deleted.');
          setTimeout(() => {
            window.location.reload(); // refresh to show updated list
          }, 1200);
        } else {
          alert('Error updating record.');
        }
      }
    });
  });
});
</script>
</body>
</html>
