<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$search = $_GET['search'] ?? "";
$statusFilter = $_GET['status'] ?? "";

// Handle POST actions for updating or deleting individual requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update_multiple' && isset($_POST['request_id'])) {
        foreach ($_POST['request_id'] as $index => $reqId) {
            $reqId = intval($_POST['request_id'][$index]);
            $unitPrice = floatval($_POST['unit_price'][$index]);
            $totalAmount = floatval($_POST['total_amount'][$index]);
            $update = "UPDATE request_ord 
                       SET unit_price = $unitPrice, total_amount = $totalAmount 
                       WHERE request_id = $reqId AND status = 'Processing'";
            mysqli_query($conn, $update);
        }
    }

    if ($action === 'delete' && isset($_POST['request_id'])) {
        $requestId = intval($_POST['request_id']);
        $update = "UPDATE request_ord SET is_deleted_admin = 1 WHERE request_id = $requestId";
        mysqli_query($conn, $update);
    }
}

// Fetch requests from DB
$sql = "
    SELECT 
        r.request_id, r.user_id, u.first_name, u.middle_name, u.last_name, 
        u.department, r.req_title, r.quantity, r.unit, r.date, 
        r.particulars, r.status, r.unit_price, r.total_amount
    FROM request_ord r
    JOIN users_info u ON r.user_id = u.id
    WHERE r.is_deleted_admin = 0
";

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $sql .= "
        AND (
            u.first_name LIKE '%$search%' OR 
            u.middle_name LIKE '%$search%' OR 
            u.last_name LIKE '%$search%' OR 
            u.department LIKE '%$search%' OR 
            r.req_title LIKE '%$search%' OR 
            r.particulars LIKE '%$search%' OR 
            r.status LIKE '%$search%'
        )
    ";
}

if (!empty($statusFilter)) {
    $statusFilter = mysqli_real_escape_string($conn, $statusFilter);
    $sql .= " AND r.status = '$statusFilter'";
}

$sql .= " ORDER BY r.date DESC, r.request_id DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Department Requests | IMRS</title>
<link rel="stylesheet" href="department.css?v=<?php echo time(); ?>" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
/* Modal styles */
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; z-index: 2000; }
.modal.show { display: flex; }
.modal-content { background: #fff; border-radius: 12px; padding: 25px 30px; width: 100%; max-width: 65%; max-height: 90vh; overflow-y: auto; position: relative; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
.close { position: absolute; top: 15px; right: 25px; font-size: 24px; cursor: pointer; color: #333; }
.close:hover { color: red; }
.form-header { text-align: center; border-bottom: 2px solid #000; margin-bottom: 10px; padding-bottom: 10px; }
.form-header img { width: 70px; vertical-align: middle; }
.form-header h2 { font-size: 20px; margin: 0; font-weight: 700; }
.form-info { display: grid; grid-template-columns: 1fr 1fr; margin-bottom: 15px; font-size: 14px; }
.form-info div { padding: 8px; }
.form-table { width: 100%; border-collapse: collapse; }
.form-table th, .form-table td { padding: 6px; font-size: 13px; text-align: center; }

</style>
</head>

<body>
<div class="container">
<header> 
  <div class="header-left">
    <div class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></div>
    <div class="logo">
      <div class="icon-container"><i class="fa-solid fa-layer-group"></i></div> 
      <span>IMRS</span>
    </div>
  </div>
  <div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
</header>

<div class="content-area">
  <aside class="sidebar">
    <ul class="links">
      <li><a href="inventory.php"><i class="fas fa-plus-circle"></i><span>Inventory</span></a></li>
      <li><a href="order-slip.php"><i class="fas fa-shopping-cart"></i><span>Customer Order</span></a></li>
      <li><a href="Admin.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
      <li><a href="Profile2.php"><i class="fas fa-user-shield"></i><span>Admin</span></a></li>
      <li><a href="Department.php" class="active"><i class="fas fa-file"></i><span>Department Requests</span></a></li>
      <li><a href="Reports.php"><i class="fas fa-file-invoice"></i><span>Reports</span></a></li>
      <li><a href="Users.php"><i class="fas fa-user"></i><span>Users</span></a></li>
      <a href="Approve_Request.php"><i class="fas fa-archive"></i><span>Approved Request</span></a>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
    </ul>
  </aside>

  <main class="main-content">
    <div class="title-header">
      <div class="title-left">
        <h1>Request Management Dashboard</h1>
        <p class="sub-title">Manage and monitor user requests across all departments</p>
      </div>
    </div>

    <div class="search-container">
      <form method="get" action="">
        <input type="text" id="liveSearch" name="search" placeholder="🔍 Search requests..." value="<?php echo htmlspecialchars($search); ?>">
        <select id="statusFilter" name="status">
          <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All Status</option>
          <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value="Processing" <?= $statusFilter === 'Processing' ? 'selected' : '' ?>>Processing</option>
          <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
          <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
      </form>
    </div>

    <div class="table-container" id="requestsContainer">
      <?php
      $groupedRequests = [];
      while ($row = mysqli_fetch_assoc($result)) {
          $key = $row['user_id'] . '_' . $row['date'];
          if (!isset($groupedRequests[$key])) {
              $groupedRequests[$key] = [
                  'user_id' => $row['user_id'],
                  'user_name' => $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'],
                  'department' => $row['department'],
                  'items' => [],
                  'particulars' => [],
                  'date' => $row['date'],
                  'status' => $row['status']
              ];
          }
          $groupedRequests[$key]['items'][] = $row['req_title'];
          $groupedRequests[$key]['particulars'][] = $row['particulars'];
      }

      echo "<table class='group-table'>
      <thead>
          <tr>
              <th>Name</th>
              <th>Department</th>
              <th>Request Titles</th>
              <th>Particulars</th>
              <th>Date</th>
              <th>Status</th>
              <th>Actions</th>
          </tr>
      </thead>
      <tbody>";

      if (!empty($groupedRequests)) {
          foreach ($groupedRequests as $group) {
              $items = htmlspecialchars(implode(', ', $group['items']));
              $particulars = htmlspecialchars(implode(', ', array_unique($group['particulars'])));
              $userName = htmlspecialchars($group['user_name']);
              $dept = htmlspecialchars($group['department']);
              $date = htmlspecialchars($group['date']);
              $status = htmlspecialchars($group['status']);

              echo "<tr>
                      <td>$userName</td>
                      <td>$dept</td>
                      <td>$items</td>
                      <td>$particulars</td>
                      <td>$date</td>
                      <td><span class='status ".strtolower($status)."'>$status</span></td>
                      <td class='actions'>
                        <div class='dropdown'>
                          <button class='dropdown-toggle'>⋮</button>
                          <div class='dropdown-menu'>
                            <button class='dropdown-item' onclick='openMergedModal(".$group['user_id'].", \"$date\")'>Edit Request</button>
                            <button class='dropdown-item' onclick='sendToFinance(".$group['user_id'].", \"$date\")'>Send to Accounting</button>
                          </div>
                        </div>
                      </td>
                    </tr>";
          }
      } else {
          echo "<tr class='no-request-row'>
                  <td colspan='7' style='text-align:center; padding:20px; color:#555;'>
                      <i class='fas fa-inbox' style='font-size:24px; color:#888;'></i><br>No Request Found
                  </td>
                </tr>";
      }

      echo "</tbody></table>";
      ?>
    </div>
  </main>
</div>
</div>

<!-- EDIT MODAL -->
<div id="mergedModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeMergedModal()">&times;</span>

    <div class="form-header">
      <img src="images/image.png" alt="Logo">
      <h2>PURCHASE REQUISITION FORM</h2>
      <p style="margin:2px 0; font-size:14px;">Aklan Catholic College - Business Center</p>
    </div>

    <div class="form-info">
      <div><strong>Requestor:</strong> <span id="requestorName">—</span></div>
      <div><strong>Department:</strong> <span id="requestorDept">—</span></div>
      <div><strong>Date:</strong> <span id="requestDate">—</span></div>
    </div>

    <div id="modal-body-content"><p style="text-align:center;">Loading data...</p></div>
  </div>
</div>

<script>
// Dropdown toggle
document.addEventListener('click', function(e) {
    document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
        if (!menu.parentElement.contains(e.target)) menu.classList.remove('show');
    });

    const toggle = e.target.closest('.dropdown-toggle');
    if (toggle) {
        const menu = toggle.nextElementSibling;
        menu.classList.toggle('show');
    }
});

// Open modal for editing
function openMergedModal(userId, date) {
    const modal = document.getElementById('mergedModal');
    const modalBody = document.getElementById('modal-body-content');

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    modalBody.innerHTML = "<p>Loading...</p>";

    // Disable all Send buttons while modal is open
    document.querySelectorAll('.send-forward-btn, .dropdown-item').forEach(btn => btn.disabled = true);

    fetch(`fetch_user_requests.php?user_id=${userId}&date=${date}`)
    .then(res => res.json())
    .then(data => {
        if (!data.requests || data.requests.length === 0) {
            modalBody.innerHTML = "<p>No requests found.</p>";
            return;
        }

        const firstReq = data.requests[0];
        document.getElementById('requestorName').textContent = firstReq.user_name || "—";
        document.getElementById('requestorDept').textContent = firstReq.department || "—";
        document.getElementById('requestDate').textContent = firstReq.date || "—";

        let html = `<table class="form-table">
            <thead>
              <tr>
                <th>No.</th>
                <th>Item Description</th>
                <th>Particulars</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Unit Price</th>
                <th>Total</th>
              </tr>
            </thead><tbody>`;

        data.requests.forEach((r, i) => {
            html += `<tr>
                <td>${i+1}</td>
                <td>${r.req_title}</td>
                <td>${r.particulars}</td>
                <td>${r.quantity}</td>
                <td>${r.unit}</td>
                <td><input type="number" class="unit-price" data-id="${r.request_id}" data-qty="${r.quantity}" value="${r.unit_price || ''}"></td>
                <td><input type="number" class="total-amount" value="${r.total_amount || ''}" readonly></td>
            </tr>`;
        });

        html += `</tbody></table>
        <div class="save-container">
            <button onclick="saveRequests(${userId}, '${date}')" class="save-forward-btn">💾 Save</button>
        </div>`;

        modalBody.innerHTML = html;

        document.querySelectorAll('.unit-price').forEach(input => {
            input.addEventListener('input', function() {
                const qty = this.getAttribute('data-qty');
                const totalField = this.closest('tr').querySelector('.total-amount');
                totalField.value = (this.value * qty).toFixed(2);
            });
        });
    });
}

function closeMergedModal() {
    document.getElementById('mergedModal').style.display = 'none';
    document.body.style.overflow = 'auto';

    // Re-enable Send buttons
    document.querySelectorAll('.send-forward-btn, .dropdown-item').forEach(btn => btn.disabled = false);
}

// Save edited requests
function saveRequests(userId, date) {
    const saveBtn = document.querySelector('.save-forward-btn');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';

    const rows = document.querySelectorAll('.unit-price');
    const updatedData = [];

    rows.forEach(row => {
        const qty = parseFloat(row.getAttribute('data-qty')) || 0;
        const unitPrice = parseFloat(row.value) || 0;
        const total = (unitPrice * qty).toFixed(2);

        row.closest('tr').querySelector('.total-amount').value = total;

        updatedData.push({
            request_id: parseInt(row.getAttribute('data-id')),
            unit_price: unitPrice,
            total_amount: parseFloat(total)
        });
    });

    if (updatedData.length === 0) {
        alert("No data to save.");
        saveBtn.disabled = false;
        saveBtn.textContent = '💾 Save';
        return;
    }

    fetch('save_merged_request.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: userId, date: date, requests: updatedData })
    })
    .then(res => res.json())
    .then(response => {
        saveBtn.disabled = false;
        saveBtn.textContent = '💾 Save';
        if(response.status === "success"){
            alert('✅ Data saved successfully!');
            closeMergedModal();
            location.reload();
        } else {
            alert('❌ Error saving: ' + (response.message || 'Try again.'));
        }
    })
    .catch(err => {
        console.error(err);
        saveBtn.disabled = false;
        saveBtn.textContent = '💾 Save';
        alert('⚠️ Network/server error while saving.');
    });
}

// Send to Accounting
function sendToFinance(userId, date) {
    if (!confirm("Send all requests for this date to Accounting?")) return;

    fetch("send_to_finance.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ user_id: userId, date: date })
    })
    .then(res => res.json())
    .then(json => {
        if(json.status === "success") {
            alert("✅ " + json.message);
            location.reload();
        } else {
            alert("❌ " + json.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert("⚠️ Network/server error");
    });
}

// Live search & filter
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('liveSearch');
    const statusFilter = document.getElementById('statusFilter');
    const requestsContainer = document.getElementById('requestsContainer');

    function fetchFilteredData() {
        const search = searchInput.value;
        const status = statusFilter.value;

        fetch(`Department.php?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`)
        .then(res => res.text())
        .then(html => {
            const newContent = new DOMParser().parseFromString(html, 'text/html').getElementById('requestsContainer').innerHTML;
            requestsContainer.innerHTML = newContent;
        });
    }

    searchInput.addEventListener('input', fetchFilteredData);
    statusFilter.addEventListener('change', fetchFilteredData);
});
</script>
</body>
</html>
