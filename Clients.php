<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT first_name, middle_name, last_name, department, profile_pic 
        FROM users_info WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
if (empty($user['profile_pic'])) {
    $user['profile_pic'] = "default.png";
}

// Request stats
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM request_ord WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$totalRequests = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM request_ord WHERE status='Pending' AND user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['total'];

// ✅ Processing count
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM request_ord WHERE status='Processing' AND user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$processing = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM request_ord WHERE status='Approved' AND user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$approved = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM request_ord WHERE status='Rejected' AND user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$declined = $stmt->get_result()->fetch_assoc()['total'];

// Recent requests
$sqlRequests = "
    SELECT r.request_id, r.req_title, r.quantity, r.unit, r.date, r.status,
           u.first_name, u.middle_name, u.last_name, u.department
    FROM request_ord r
    JOIN users_info u ON r.user_id = u.id
    WHERE r.user_id = ?
    ORDER BY r.date DESC LIMIT 10
";
$stmtReq = $conn->prepare($sqlRequests);
$stmtReq->bind_param("i", $user_id);
$stmtReq->execute();
$requests = $stmtReq->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>IMRS - Client Dashboard</title>
<link rel="stylesheet" href="Clients.css?v=<?php echo time(); ?>" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" crossorigin="anonymous" />
<style>
/* Overlay for Sidebar */
.overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.4);
  z-index: 998;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.3s ease, visibility 0.3s ease;
}
.overlay.active {
  opacity: 1;
  visibility: visible;
}

/* Notification Styles */
.notification-wrapper { position: relative; display: inline-block; }
.notification-count {
  background: #007bff; color: #fff; font-size: 10px; padding: 2px 6px;
  border-radius: 50%; position: absolute; top: -5px; right: -5px;
  font-weight: bold; display: none;
}
.notification-dropdown {
  position: absolute; right: 0; top: 40px; background: #fff; width: 320px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.15); border-radius: 10px; max-height: 300px;
  overflow-y: auto; display: none; opacity: 0; transform: translateY(-10px);
  transition: all 0.6s ease; z-index: 9999;
}
.notification-dropdown.show { display: block; opacity: 1; transform: translateY(0); }
.notification-dropdown ul { list-style: none; padding: 0; margin: 0; }
.notification-dropdown li {
  padding: 12px 16px; border-bottom: 1px solid #eee; font-size: 14px;
  color: #333; cursor: pointer; transition: background 0.3s;
}
.notification-dropdown li:hover { background: #f7f9fc; }
.notification-dropdown li:last-child { border-bottom: none; }
.notification-time { display: block; font-size: 12px; color: #888; margin-top: 4px; }

</style>
</head>
<body>
<div class="container">
    <header> 
      <div class="header-left">
          <div class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
      </div>
        <div class="logo">
          <div class="icon-container">
            <i class="fa-solid fa-layer-group"></i>
          </div> 
          <span>IMRS</span>
        </div>
      </div>

    <div class="header-right">
      <div class="notification-wrapper">
        <a href="#" id="notificationBell" class="icon-container">
          <i class="fas fa-bell"></i>
          <span id="notificationCount" class="notification-count">0</span>
        </a>
        <div class="notification-dropdown" id="notificationDropdown">
          <ul id="notificationList"><li>No notifications...</li></ul>
        </div>
      </div>
      <img src="images/image.png">
    </div>
  </header>

  <aside class="sidebar">
    <div class="profile">
      <a href="profile.php"><img src="/FINALS/<?php echo htmlspecialchars($user['profile_pic']); ?>" class="profile-pic"></a>
      <h3><?php echo htmlspecialchars($user['first_name'].' '.$user['middle_name'].' '.$user['last_name']); ?></h3>
      <p><?php echo htmlspecialchars($user['department']); ?></p>
    </div>
    <ul class="links">
      <li><a href="newrqs.php"><i class="fas fa-plus-circle"></i><span>New Request</span></a></li>
      <li><a href="Clients.php" class="first-link"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
      <li><a href="Profile.php"><i class="fas fa-user"></i><span>User Profile</span></a></li>
      <li><a href="myreq.php"><i class="fas fa-file-invoice"></i><span>My Requests</span></a></li>
      <li><a href="Email.php"><i class="fas fa-mail-bulk"></i><span>Emails</span></a></li>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
    </ul>
  </aside>

  <main class="main-content">
    <div class="dashboard-header">
      <div class="left">
        <h1>Request Management Dashboard</h1>
        <p>Welcome back! Here's what's happening with your requests.</p>
      </div>
      <div class="right">
        <a href="newrqs.php" class="btn-new"><i class="fas fa-plus-circle"></i> New Request</a>
      </div>
    </div>

    <div class="stats-container">
      <div class="stat-card total-card"><h3>Total Requests <i class="fas fa-chart-line"></i></h3><h2><?php echo $totalRequests; ?></h2></div>
      <div class="stat-card pending-card"><h3>Pending <i class="fas fa-hourglass-half"></i></h3><h2><?php echo $pending; ?></h2></div>
      <div class="stat-card processing-card"><h3>Processing <i class="fas fa-spinner"></i></h3><h2><?php echo $processing; ?></h2></div>
      <div class="stat-card approved-card"><h3>Approved <i class="fas fa-check-circle"></i></h3><h2><?php echo $approved; ?></h2></div>
      <div class="stat-card declined-card"><h3>Declined <i class="fas fa-times-circle"></i></h3><h2><?php echo $declined; ?></h2></div>
    </div>

    <div class="stats-separator">
      <div class="dashboard-header"><h2>Recent Requests</h2></div>
      <div class="table-container">
        <table class="table">
          <thead><tr><th>Request ID</th><th>Department</th><th>Item</th><th>Quantity</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
            <?php if ($requests->num_rows > 0): ?>
              <?php while ($row = $requests->fetch_assoc()): ?> 
                <tr data-id="<?php echo $row['request_id']; ?>">
                  <td>REQ-<?php echo $row['request_id']; ?></td>
                  <td><?php echo htmlspecialchars($row['department']); ?></td>
                  <td><?php echo htmlspecialchars($row['req_title']); ?></td>
                  <td><?php echo htmlspecialchars($row['quantity'].' '.$row['unit']); ?></td>
                  <td><?php echo date("m/d/Y", strtotime($row['date'])); ?></td>
                  <td><span class="status-pill <?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="8" style="text-align:center; padding:20px; color:#888;">
                <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br><span>No requests found</span>
              </td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script>
// =======================
// Sidebar Toggle
// =======================
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector(".sidebar");
menuToggle.addEventListener("click", () => sidebar.classList.toggle("sidebar-open"));

// =======================
// Notifications
// =======================
const bell = document.getElementById('notificationBell');
const dropdown = document.getElementById('notificationDropdown');
const list = document.getElementById('notificationList');
const countBadge = document.getElementById('notificationCount');

bell.addEventListener('click', e => {
  e.preventDefault();
  dropdown.classList.toggle('show');
});

document.addEventListener('click', e => {
  if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
    dropdown.classList.remove('show');
  }
});

async function loadNotifications() {
  try {
    const res = await fetch('fetch.notification.php');
    if (!res.ok) return;
    const data = await res.json();

    list.innerHTML = '';
    countBadge.textContent = data.length;
    countBadge.style.display = data.length > 0 ? 'inline-block' : 'none';

    if (data.length === 0) {
      list.innerHTML = '<li>No notifications</li>';
    } else {
      data.forEach(item => {
        const li = document.createElement('li');
        li.innerHTML = `<span>${item.subject}: ${item.message}</span>
                        <span class="notification-time">${new Date(item.created_at).toLocaleString()}</span>`;
        li.addEventListener('click', () => markAsRead(item.id, li));
        list.appendChild(li);
      });
    }
  } catch (err) {
    console.error(err);
  }
}

async function markAsRead(id, element) {
  try {
    const res = await fetch('mark.notification.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: 'id=' + encodeURIComponent(id)
    });
    const data = await res.json();
    if (data.success) {
      element.remove();
      let newCount = parseInt(countBadge.textContent) - 1;
      countBadge.textContent = newCount < 0 ? 0 : newCount;
      if (list.children.length === 0) list.innerHTML = '<li>No notifications</li>';
      window.location.href = 'Email.php';
    }
  } catch (err) { console.error(err); }
}

loadNotifications();


function updateCounts() {
  const totalCard = document.querySelector(".total-card h2");
  const pendingCard = document.querySelector(".pending-card h2");
  const processingCard = document.querySelector(".processing-card h2");
  const approvedCard = document.querySelector(".approved-card h2");
  const declinedCard = document.querySelector(".declined-card h2");

  const tableBody = document.querySelector("table.table tbody");
  const visibleRows = Array.from(tableBody.querySelectorAll("tr")).filter(r => r.style.display !== "none");

  let counts = { total: 0, Pending: 0, Processing: 0, Approved: 0, Rejected: 0 };
  visibleRows.forEach(row => {
    const status = row.querySelector(".status-pill")?.textContent.trim();
    if (!status) return;
    counts.total++;
    if (status === "Pending") counts.Pending++;
    else if (status === "Processing") counts.Processing++;
    else if (status === "Approved") counts.Approved++;
    else if (status === "Rejected") counts.Rejected++;
  });

  totalCard.textContent = counts.total;
  pendingCard.textContent = counts.Pending;
  processingCard.textContent = counts.Processing;
  approvedCard.textContent = counts.Approved;
  declinedCard.textContent = counts.Rejected;
}

// Hide deleted requests from localStorage
function hideDeletedRequests() {
  const userKey = "<?php echo $_SESSION['email']; ?>_deletedRequests";
  const deletedRequests = JSON.parse(localStorage.getItem(userKey) || "[]");
  const tableBody = document.querySelector("table.table tbody");

  deletedRequests.forEach(id => {
    const row = tableBody.querySelector(`tr[data-id="${id}"]`);
    if (row) row.style.display = "none";
  });

  // Show "No requests" row if table empty
  const visibleRows = Array.from(tableBody.querySelectorAll("tr")).filter(r => r.style.display !== "none");
  if (visibleRows.length === 0) {
    const noRow = document.createElement("tr");
    noRow.id = "noRequestsRow";
    noRow.innerHTML = `<td colspan="8" style="text-align:center; padding:20px; color:#888;">
      <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br>
      <span>No requests found</span>
    </td>`;
    tableBody.appendChild(noRow);
  }
  updateCounts();
}

document.addEventListener("DOMContentLoaded", () => {
  hideDeletedRequests();
});

// Listen for updates (other tabs)
window.addEventListener('storage', event => {
  if(event.key === 'requestsUpdated') updateRequests();
});
function updateRequests() {
  fetch('fetch.approve_requests.php')
    .then(res => res.json())
    .then(data => {
      const tbody = document.querySelector("table.table tbody");
      tbody.innerHTML = '';

      if(data.requests.length === 0){
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:20px; color:#888;">
            <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br><span>No requests found</span>
        </td></tr>`;
      } else {
        data.requests.forEach(r => {
          const tr = document.createElement('tr');
          tr.dataset.id = r.id;
          tr.innerHTML = `<td>REQ-${r.id}</td>
                          <td>${r.current_department}</td>
                          <td>${r.item}</td>
                          <td>${r.quantity} ${r.unit}</td>
                          <td>${new Date(r.request_date).toLocaleDateString()}</td>
                          <td><span class="status-pill ${r.status.toLowerCase()}">${r.status}</span></td>`;
          tbody.appendChild(tr);
        });
      }

      // Update the cards
      document.querySelector(".total-card h2").textContent = data.counts.total;
      document.querySelector(".pending-card h2").textContent = data.counts.Pending;
      document.querySelector(".processing-card h2").textContent = data.counts.Processing;
      document.querySelector(".approved-card h2").textContent = data.counts.Approved;
      document.querySelector(".declined-card h2").textContent = data.counts.Rejected;
    })
    .catch(err => console.error(err));
}


</script>


</body>
</html>
