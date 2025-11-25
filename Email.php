<?php
session_start();

// DB connection
$host = 'localhost';
$db   = 'inventory_db2';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed: ' . $conn->connect_error]);
    exit;
}

$action = $_GET['action'] ?? '';
if (in_array($action, ['list','detail','mark','delete','delete_all'])) {
    header('Content-Type: application/json; charset=utf-8');
}

// List notifications
if ($action === 'list') {
    $user_id = $_SESSION['user_id'] ?? 0;
    $q = $conn->prepare("SELECT id, request_id, subject, message, is_read FROM notifications WHERE user_id = ? ORDER BY id DESC");
    $q->bind_param('i', $user_id);
    $q->execute();
    $res = $q->get_result();
    $items = $res->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['items' => $items]);
    exit;
}

// Notification detail
if ($action === 'detail') {
    $id = intval($_GET['id'] ?? 0);
    $user_id = $_SESSION['user_id'] ?? 0;
    $q = $conn->prepare("SELECT id, request_id, subject, message, is_read FROM notifications WHERE id = ? AND user_id = ? LIMIT 1");
    $q->bind_param('ii', $id, $user_id);
    $q->execute();
    $item = $q->get_result()->fetch_assoc();
    if ($item) {
        echo json_encode(['item' => $item]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
    }
    exit;
}

// Mark read/unread
if ($action === 'mark') {
    $id = intval($_POST['id'] ?? 0);
    $mark = intval($_POST['mark'] ?? 1);
    $user_id = $_SESSION['user_id'] ?? 0;

    if ($id > 0) {
        $u = $conn->prepare("UPDATE notifications SET is_read = ? WHERE id = ? AND user_id = ?");
        $u->bind_param('iii', $mark, $id, $user_id);
        $u->execute();
    }

    echo json_encode(['ok' => true]);
    exit;
}

// Delete single notification
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $user_id = $_SESSION['user_id'] ?? 0;
    $d = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $d->bind_param('ii', $id, $user_id);
    $d->execute();
    echo json_encode(['ok' => true]);
    exit;
}

// Delete all notifications
if ($action === 'delete_all') {
    $user_id = $_SESSION['user_id'] ?? 0;
    $d = $conn->prepare("DELETE FROM notifications WHERE user_id = ?");
    $d->bind_param('i', $user_id);
    $d->execute();
    echo json_encode(['ok' => true]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>IMRS - Notifications</title>
  <link rel="stylesheet" href="Email.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" />
  <style>
    /* Formal letter modal style */
    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.6);
      justify-content: center;
      align-items: center;
      z-index: 999;
    }
    .modal-content {
      background:#fff;
      padding:50px 50px 60px 50px;
      border-radius:12px;
      width:850px;
      max-width:95%;
      max-height:85%;
      overflow-y:auto;
      box-shadow:0 8px 25px rgba(0,0,0,0.3);
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      color:#333;
    }
    .close-btn {
      cursor: pointer;
      float: right;
      font-size: 28px;
      color: #888;
      transition: 0.2s;
    }
    .close-btn:hover { color: #000; }
    .letter-header h2 {
      text-align:center;
      font-size:24px;
      margin-bottom:15px;
    }
    .letter-header p {
      margin:4px 0;
      font-size:16px;
    }
    .letter-header hr {
      margin:12px 0;
      border:0;
      border-top:1px solid #ccc;
    }
    .letter-body {
      font-size:17px;
      line-height:1.8;
      margin:20px 0;
      white-space:pre-line;
    }
    .letter-footer {
      margin-top:30px;
      font-size:17px;
    }
    .list-item.unread { background: #eef; }
    .list-item.read { background: #fff; color: #888; }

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
    <div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
  </header>

  <div class="content-area">
    <aside class="sidebar">
      <ul class="links">
        <li><a href="newrqs.php"><i class="fas fa-plus-circle"></i><span>New Request</span></a></li>
        <li><a href="Clients.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li> 
        <li><a href="Profile.php"><i class="fas fa-user"></i><span>User Profile</span></a></li>
        <li><a href="myreq.php"><i class="fas fa-file-invoice"></i><span>My Requests</span></a></li>
        <li><a href="Email.php" class="first-link"><i class="fas fa-mail-bulk"></i><span>Emails</span></a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
      </ul>
    </aside>

    <main class="gmail-wrapper">
      <div class="app">
        <main class="card" style="display:flex; flex-direction:column">
          <div class="list-header">
            <div style="display:flex; gap:8px; align-items:center">
              <input type="checkbox" id="selectAll" title="Select all">
              <button class="btn" id="refreshBtn">Refresh</button>
            </div>
            <div class="search"><input id="q" placeholder="Search notifications..."></div>
            <div style="display:flex; gap:8px">
              <button class="btn" id="markReadBtn">Mark Read</button>
              <button class="btn" id="deleteBtn">Delete</button>
              <button class="btn danger" id="deleteAllBtn">Delete All</button>
            </div>
          </div>
          <div class="list" id="list"></div>
        </main>

        <aside class="card reader" id="reader">
          <div style="padding:12px">
            <div class="title" id="r_subject">Select a notification</div>
            <div class="actions">
              <button class="btn" id="r_view">View Message</button>
              <button class="btn primary" id="r_mark_unread">Mark Unread</button>
            </div>
          </div>
        </aside>
      </div>
    </main>
  </div>
</div>

<!-- Formal letter modal -->
<div id="messageModal" class="modal">
  <div class="modal-content">
    <span class="close-btn">&times;</span>
    <div class="letter-header">
      <h2>Official Notification</h2>
      <p>From: <strong>Admin</strong></p>
      <p>Date: <span id="modalDate"></span></p>
      <p>To: <strong id="modalReceiver">[Receiver Name]</strong></p>
      <p>Subject: <strong id="modalTitle">Notification Subject</strong></p>
      <hr>
    </div>
    <div class="letter-body"><p id="modalBody"></p></div>
    <div class="letter-footer">
      <p>Sincerely,</p>
      <p><strong>IMRS Team</strong></p>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="modal">
  <div class="modal-content delete-modal">
    <span class="close-btn" id="closeDeleteModal">&times;</span>
    <h3>Confirm Delete</h3>
    <p>Are you sure you want to delete <strong>ALL</strong> notifications?</p>
    <div class="modal-actions">
      <button class="btn danger" id="confirmDeleteAll">Yes, Delete</button>
      <button class="btn cancel" id="cancelDeleteAll">Cancel</button>
    </div>
  </div>
</div>

<script>
let currentNotificationId = null;
let notifications = [];

// Load notifications
async function loadNotifications() {
  try {
    const res = await fetch("<?php echo basename(__FILE__); ?>?action=list");
    const data = await res.json();
    notifications = data.items || [];
    renderList(notifications);
    document.getElementById("messageModal").style.display = "none";
  } catch (err) { console.error(err); }
}

// Render list
function renderList(items) {
  const list = document.getElementById("list");
  list.innerHTML = "";
  currentNotificationId = null;
  document.getElementById("r_subject").innerText = "Select a notification";
  const btn = document.getElementById("r_view");
  btn.dataset.subject = "";
  btn.dataset.message = "";

  if (!items.length) {
    list.innerHTML = `<div class="empty-row"><i class="fas fa-inbox"></i><br><span>No Notifications Found</span></div>`;
    return;
  }

  items.forEach(item => {
    const div = document.createElement("div");
    div.className = "list-item " + (item.is_read ? "read" : "unread");
    div.dataset.id = item.id;
    div.innerHTML = `
      <input type="checkbox" class="select" data-id="${item.id}" style="margin-right:8px;">
      <div style="display:inline-block; vertical-align:middle;">
        <div class="subject">${item.subject}</div>
      </div>`;
    div.addEventListener("click", e => {
      if (e.target.type !== 'checkbox') openNotification(item.id);
    });
    list.appendChild(div);
  });
}

// Open notification
async function openNotification(id) {
  const res = await fetch("<?php echo basename(__FILE__); ?>?action=detail&id=" + id);
  const data = await res.json();
  if (data.item) {
    currentNotificationId = id;
    document.getElementById("r_subject").innerText = data.item.subject;
    const btn = document.getElementById("r_view");
    btn.dataset.subject = data.item.subject;
    btn.dataset.message = data.item.message;
  }
}

// Modal view
document.getElementById("r_view").addEventListener("click", () => {
  const btn = document.getElementById("r_view");
  if (!btn.dataset.subject) return;
  document.getElementById("modalTitle").innerText = btn.dataset.subject;
  document.getElementById("modalBody").innerText = btn.dataset.message;
  document.getElementById("modalDate").innerText = new Date().toLocaleDateString();
  document.getElementById("modalReceiver").innerText = "Dear <?php echo $_SESSION['username'] ?? 'User'; ?>";
  document.getElementById("messageModal").style.display = "flex";
});
document.querySelector(".close-btn").addEventListener("click", () => {
  document.getElementById("messageModal").style.display = "none";
});
window.addEventListener("click", e => {
  if (e.target.id === "messageModal") document.getElementById("messageModal").style.display = "none";
});

// Buttons
document.getElementById("refreshBtn").addEventListener("click", loadNotifications);

// Mark Read
document.getElementById("markReadBtn").addEventListener("click", async () => {
  const selected = document.querySelectorAll(".select:checked");
  await Promise.all(Array.from(selected).map(s =>
    fetch("<?php echo basename(__FILE__); ?>?action=mark", {
      method: "POST",
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `id=${encodeURIComponent(s.dataset.id)}&mark=1`
    })
  ));
  loadNotifications();
});

// Mark Unread
document.getElementById("r_mark_unread").addEventListener("click", async () => {
  if (!currentNotificationId) return;
  await fetch("<?php echo basename(__FILE__); ?>?action=mark", {
    method: "POST",
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: `id=${encodeURIComponent(currentNotificationId)}&mark=0`
  });
  loadNotifications();
});

// Delete
document.getElementById("deleteBtn").addEventListener("click", async () => {
  const selected = document.querySelectorAll(".select:checked");
  await Promise.all(Array.from(selected).map(s =>
    fetch("<?php echo basename(__FILE__); ?>?action=delete", {
      method: "POST",
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `id=${encodeURIComponent(s.dataset.id)}`
    })
  ));
  loadNotifications();
});

// Delete All modal
document.getElementById("deleteAllBtn").addEventListener("click", () => {
  document.getElementById("deleteConfirmModal").style.display = "flex";
});
document.getElementById("cancelDeleteAll").addEventListener("click", () => {
  document.getElementById("deleteConfirmModal").style.display = "none";
});
document.getElementById("closeDeleteModal").addEventListener("click", () => {
  document.getElementById("deleteConfirmModal").style.display = "none";
});
document.getElementById("confirmDeleteAll").addEventListener("click", async () => {
  await fetch("<?php echo basename(__FILE__); ?>?action=delete_all", { method: "POST" });
  document.getElementById("deleteConfirmModal").style.display = "none";
  loadNotifications();
});

// Select All
document.getElementById("selectAll").addEventListener("change", function() {
  document.querySelectorAll(".select").forEach(cb => cb.checked = this.checked);
});

// Search
document.getElementById("q").addEventListener("input", function() {
  const query = this.value.toLowerCase();
  renderList(notifications.filter(n => n.subject.toLowerCase().includes(query)));
});

const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.querySelector(".sidebar");

  menuToggle.addEventListener("click", () => {
    sidebar.classList.toggle("sidebar-open");
  });

window.addEventListener("DOMContentLoaded", loadNotifications);
</script>
</body>
</html>
