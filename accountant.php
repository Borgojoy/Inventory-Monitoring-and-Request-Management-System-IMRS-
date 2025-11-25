<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE accounting_requests SET status='Approved' WHERE id=?");
        $stmt->bind_param("i", $id);
        echo $stmt->execute() ? "approved" : "error";
        exit();
    }

    if ($action === 'decline') {
        $stmt = $conn->prepare("UPDATE accounting_requests SET status='Declined' WHERE id=?");
        $stmt->bind_param("i", $id);
        echo $stmt->execute() ? "declined" : "error";
        exit();
    }

    if ($action === 'send_to_president') {
        $get = $conn->prepare("SELECT * FROM accounting_requests WHERE id=? AND status='Approved'");
        $get->bind_param("i", $id);
        $get->execute();
        $row = $get->get_result()->fetch_assoc();

        if (!$row) { echo "not_approved"; exit(); }

        $title = $row['title'];
        $sender = $row['sender'];
        $item = $row['item'];
        $quantity = $row['quantity'];
        $unit = $row['unit'];
        $unit_price = $row['unit_price'];
        $total_amount = $row['total_amount'];
        $request_date = $row['request_date'];
        $particulars = $row['particulars'];
        $category = $row['category'];
        $budget_status = !empty($row['budget_status']) ? $row['budget_status'] : 'Within Budget';

        $insert = $conn->prepare("INSERT INTO president_request
            (title, sender, item, quantity, unit, unit_price, total_amount, request_date, particulars, status, current_department, category, budget_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'President', ?, ?)");

        $insert->bind_param(
            "sssisdsssss",
            $title,
            $sender,
            $item,
            $quantity,
            $unit,
            $unit_price,
            $total_amount,
            $request_date,
            $particulars,
            $category,
            $budget_status
        );

        if ($insert->execute()) {
            echo "sent_president";
        } else {
            echo "insert_error";
        }
        exit();
    }
}

// Fetch requests
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT DISTINCT ar.id, ar.title, ar.sender, ar.item, ar.quantity, ar.unit, ar.unit_price, ar.total_amount, ar.request_date,
                 ar.status, ar.category, ar.budget_status, ar.particulars,
                 COALESCE(ui.department,'Unknown') AS department
          FROM accounting_requests ar
          LEFT JOIN users_info ui ON ar.sender = TRIM(CONCAT_WS(' ', ui.first_name, ui.middle_name, ui.last_name))";

$conditions = [];
if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(ar.title LIKE '%$safe%' OR ar.sender LIKE '%$safe%' OR ar.category LIKE '%$safe%')";
}
if (!empty($statusFilter)) {
    $safe = mysqli_real_escape_string($conn, $statusFilter);
    $conditions[] = "ar.status='$safe'";
}
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY ar.request_date DESC";
$result = $conn->query($query);

$requests = [];
while ($row = $result->fetch_assoc()) {
    $row['status'] = trim($row['status'] ?? 'Pending');
    $row['particulars'] = $row['particulars'] ?? '';
    $row['budget_status'] = $row['budget_status'] ?? '';

    // Format numeric values
    $row['quantity'] = !empty($row['quantity']) ? $row['quantity'] : 0;
    $row['unit_price'] = !empty($row['unit_price']) ? number_format($row['unit_price'], 2) : '0.00';
    $row['total_amount'] = !empty($row['total_amount']) ? number_format($row['total_amount'], 2) : '0.00';

    $requests[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Accountant Panel | IMRS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="accountant.css?v=<?php echo time(); ?>">
<style>
.approve-btn { background:#28a745;color:#fff;border:none;padding:6px 12px;border-radius:5px;margin-right:6px;cursor:pointer; }
.approve-btn:hover { background:#218838; }
.decline-btn { background:#dc3545;color:#fff;border:none;padding:6px 12px;border-radius:5px;margin-right:6px;cursor:pointer; }
.decline-btn:hover { background:#c82333; }
.send-btn { background:#007bff;color:#fff;border:none;padding:6px 12px;border-radius:5px;margin-right:6px;cursor:pointer; }
.send-btn:hover { background:#0069d9; }
</style>
</head>
<body>
<div class="container">
  <header>
    <div class="header-left">
      <div class="logo"><div class="icon-container"><i class="fa-solid fa-layer-group"></i></div><span>IMRS</span></div>
    </div>
    <div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
  </header>

  <div class="content-area">
    <aside class="sidebar">
      <ul class="links">
        <li><a href="Accountant.php" class="active"><i class="fas fa-user-tie"></i><span>Accountant</span></a></li>
        <li><a href="Profile4.php"><i class="fas fa-user"></i><span>Profile</span></a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
      </ul>
    </aside>

    <main class="main-content">
      <div class="header-controls">
        <form method="GET" id="filterForm">
          <input type="text" name="search" placeholder="Search sender, title, category..." value="<?php echo htmlspecialchars($search); ?>">
          <select name="status" onchange="document.getElementById('filterForm').submit()">
            <option value="">All Status</option>
            <option value="Pending" <?php if($statusFilter==="Pending") echo 'selected'; ?>>Pending</option>
            <option value="Approved" <?php if($statusFilter==="Approved") echo 'selected'; ?>>Approved</option>
            <option value="Declined" <?php if($statusFilter==="Declined") echo 'selected'; ?>>Declined</option>
          </select>
          <button type="submit">Search</button>
        </form>
      </div>

      <div class="horizontal-layout" style="display:flex; gap:24px;">
        <div class="email-list" style="flex:1; max-width:380px;">
          <?php if (!empty($requests)): ?>
            <?php foreach ($requests as $req):
                $statusClass = strtolower($req['status']);
            ?>
            <div class="email-item request-card"
                 data-id="<?php echo (int)$req['id']; ?>"
                 data-title="<?php echo htmlspecialchars($req['title']); ?>"
                 data-item="<?php echo htmlspecialchars($req['item']); ?>"
                 data-sender="<?php echo htmlspecialchars($req['sender']); ?>"
                 data-quantity="<?php echo htmlspecialchars($req['quantity']); ?>"
                 data-unit="<?php echo htmlspecialchars($req['unit']); ?>"
                 data-unit-price="<?php echo htmlspecialchars($req['unit_price']); ?>"
                 data-total="<?php echo htmlspecialchars($req['total_amount']); ?>"
                 data-date="<?php echo htmlspecialchars($req['request_date']); ?>"
                 data-status="<?php echo htmlspecialchars($req['status']); ?>"
                 data-category="<?php echo htmlspecialchars($req['category']); ?>"
                 data-department="<?php echo htmlspecialchars($req['department']); ?>"
                 data-budget-status="<?php echo htmlspecialchars($req['budget_status']); ?>"
                 data-particulars="<?php echo htmlspecialchars($req['particulars']); ?>"
            >
              <div class="card-title"><strong>Purchase Request from <?php echo htmlspecialchars($req['department']); ?></strong></div>
              <div>From: <?php echo htmlspecialchars($req['sender']); ?></div>
              <div style="margin-top:8px;">
                <span class="card-status status-<?php echo $statusClass; ?>"><?php echo htmlspecialchars($req['status']); ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p style="padding:20px;">No requests found.</p>
          <?php endif; ?>
        </div>

        <div class="email-body" id="emailBody" style="flex:1;">
          <p>Select a request to view details.</p>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return String(unsafe).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function markActiveCard(clicked) {
    document.querySelectorAll('.email-item').forEach(el => el.classList.remove('active'));
    if (clicked) clicked.classList.add('active');
}

function attachListHandlers() {
    document.querySelectorAll('.email-item').forEach(item => {
        if (!item.hasEventListener) {
            item.addEventListener('click', handleItemClick);
            item.hasEventListener = true;
        }
    });
}

function handleItemClick() {
    const item = this;
    markActiveCard(item);
    const id = item.dataset.id;
    const title = escapeHtml(item.dataset.title);
    const sender = escapeHtml(item.dataset.sender);
    const department = escapeHtml(item.dataset.department);
    const itemName = escapeHtml(item.dataset.item);
    const quantity = escapeHtml(item.dataset.quantity || '0');
    const unit = escapeHtml(item.dataset.unit);
    const unitPrice = escapeHtml(item.dataset.unitPrice || '0.00');
    const total = escapeHtml(item.dataset.total || '0.00');
    const requestDate = escapeHtml(item.dataset.date);
    const status = escapeHtml(item.dataset.status);
    const category = escapeHtml(item.dataset.category);
    const budgetStatus = escapeHtml(item.dataset.budgetStatus);
    const particulars = escapeHtml(item.dataset.particulars || '');

    const bodyDiv = document.getElementById('emailBody');
    bodyDiv.innerHTML = `<div class="prf-container">
            <h2 class="prf-title">PURCHASE REQUISITION FORM</h2>
            <p class="prf-subtitle">Purchase Request from ${department || 'Unknown'}</p>
            <hr>
            <table class="prf-info-table" style="width:100%;margin-bottom:12px;">
                <tr><td><strong>Requestor:</strong> ${sender}</td><td><strong>Date:</strong> ${requestDate}</td></tr>
                <tr><td><strong>Category:</strong> ${category}</td><td><strong>Status:</strong> <span id="statusLabel">${status}</span></td></tr>
                <tr><td colspan="2"><strong>Budget Status:</strong> ${budgetStatus || '<small>Not set</small>'}</td></tr>
            </table>
            <h3 class="section-title">Requested Items</h3>
            <table class="prf-items-table" style="width:100%;">
                <thead><tr><th>Item</th><th>Quantity</th><th>Unit</th><th>Unit Price</th><th>Total</th></tr></thead>
                <tbody><tr><td>${title || itemName}</td><td>${quantity}</td><td>${unit}</td><td>${unitPrice}</td><td>${total}</td></tr></tbody>
            </table>
            <div class="total-amount-box"><strong>Total Amount:</strong> PHP ${total}</div>
            <h3 class="section-title">Particulars / Remarks</h3>
            <div class="prf-particulars">${particulars.replace(/\n/g, "<br>") || '<em>No remarks</em>'}</div>
            <div style="margin-top:12px;" class="prf-buttons" id="buttonContainer">
                ${status === 'Pending'
                    ? `<button class="approve-btn" onclick="updateStatus(${id}, 'Approved')">Approve</button>
                       <button class="decline-btn" onclick="updateStatus(${id}, 'Declined')">Decline</button>`
                    : `<button class="send-btn" id="sendToPresidentBtn" onclick="sendToPresident(${id})">Send to VP for Finance</button>`} 
            </div>
        </div>`;

    // Handle sent button persistence
    const sentKey = `sent_to_president_${id}`;
    const btn = document.getElementById("sendToPresidentBtn");
    if (btn && localStorage.getItem(sentKey) === "1") {
        btn.style.display = "none";
    }

    window.sendToPresident = function(id) {
        if (!id) return;
        if (!confirm("Send to VP of Finance?")) return;

        fetch('Accountant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=send_to_president&id=${encodeURIComponent(id)}`
        })
        .then(r => r.text())
        .then(res => {
            if (res === 'sent_president') {
                alert("Sent to VP of Finance!");
                localStorage.setItem(`sent_to_president_${id}`, "1");
                if (btn) btn.style.display = "none";
            } else alert("Error: " + res);
        }).catch(err => alert("Network error: " + err));
    };
}

function updateStatus(id, status) {
    if (!id) return;
    fetch('Accountant.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=${status === 'Approved' ? 'approve' : 'decline'}&id=${encodeURIComponent(id)}`
    })
    .then(r => r.text())
    .then(res => {
        if (res === 'approved' || res === 'declined') {
            const card = document.querySelector(`.email-item[data-id="${id}"]`);
            if (card) {
                card.dataset.status = status;
                const s = card.querySelector('.card-status');
                if (s) {
                    s.textContent = status;
                    s.classList.remove('status-pending', 'status-approved', 'status-declined');
                    s.classList.add(`status-${status.toLowerCase()}`);
                }
            }
            if (card) handleItemClick.call(card);
        } else alert('Error: ' + res);
    }).catch(err => alert('Network error: ' + err));
}

attachListHandlers();
</script>

</body>
</html>
