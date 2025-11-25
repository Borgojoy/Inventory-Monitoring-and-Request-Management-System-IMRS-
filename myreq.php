<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$user_email = $_SESSION['email'];

// Fetch user ID
$sql_user_id = "SELECT id FROM users_info WHERE email = ?";
$stmt_user_id = $conn->prepare($sql_user_id);
$stmt_user_id->bind_param("s", $user_email);
$stmt_user_id->execute();
$user_id_result = $stmt_user_id->get_result();
$user_id_row = $user_id_result->fetch_assoc();
$user_id = $user_id_row['id'];
$stmt_user_id->close();

// ✅ Search and status filter handling
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';

// ✅ Build query dynamically
$sql = "SELECT request_id, req_title, particulars, quantity, unit, status, date 
        FROM request_ord 
        WHERE user_id = ?";

$params = [$user_id];
$types = 'i';

if (!empty($search)) {
    $sql .= " AND (req_title LIKE ? OR particulars LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
}

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

$sql .= " ORDER BY date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
  <link rel="stylesheet" href="my_req.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <style>
    .delete-btn {
      background: #e74c3c;
      color: white;
      border: none;
      padding: 6px 10px;
      border-radius: 5px;
      cursor: pointer;
      transition: 0.2s;
    }
    .delete-btn:hover {
      background: #c0392b;
    }
    .toast {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: #333;
      color: #fff;
      padding: 12px 18px;
      border-radius: 6px;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.4s, transform 0.4s;
    }
    .toast.show {
      opacity: 1;
      pointer-events: auto;
      transform: translateY(-10px);
    }
    .btn {
      padding: 8px 14px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    .cancel-btn {
      background: #7f8c8d;
      color: white;
    }
    .cancel-btn:hover {
      background: #636e72;
    }
    .modal {
      display: none;
      position: fixed;
      z-index: 999;
      left: 0; top: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.4);
      justify-content: center;
      align-items: center;
    }
    .modal-content {
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      width: 320px;
      text-align: center;
    }

    /* ✅ Status pills */
    .status {
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
      text-transform: capitalize;
      display: inline-block;
    }
    .status.pending {
      background: #f4b40033;
      color: #f4b400;
      border: 1px solid #f4b400;
    }
    .status.approved {
      background: #34a85333;
      color: #34a853;
      border: 1px solid #34a853;
    }
    .status.rejected {
      background: #ea433533;
      color: #ea4335;
      border: 1px solid #ea4335;
    }
    .status.processing {
      background: #007bff33;
      color: #007bff;
      border: 1px solid #007bff;
    }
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
    </header>

    <div class="content-area">
      <aside class="sidebar">
        <ul class="links">
          <li><a href="newrqs.php"><i class="fas fa-plus-circle"></i><span>New Request</span></a></li>
          <li><a href="Clients.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
          <li><a href="Profile.php"><i class="fas fa-user"></i><span>User Profile</span></a></li>
          <li><a href="myreq.php" class="first-link"><i class="fas fa-file-invoice"></i><span>My Requests</span></a></li>
          <li><a href="Email.php"><i class="fas fa-mail-bulk"></i><span>Emails</span></a></li>
          <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
        </ul>
      </aside>

      <main class="main-content">
        <div class="title-header">
          <div class="title-left">
            <h1>My Recent Requests</h1>
            <p class="sub-title">A list of all the requests you have submitted.</p>
          </div>
          <div class="search-container">
            <form method="get" action="">
              <input type="text" id="liveSearch" name="search" placeholder="🔍 Search requests..." 
                     value="<?php echo htmlspecialchars($search); ?>">
              <select id="statusFilter" name="status">
                <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>All Status</option>
                <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
                <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                <option value="Processing" <?= $statusFilter === 'Processing' ? 'selected' : '' ?>>Processing</option>
              </select>
            </form>
          </div>
        </div>

        <div class="table-sections">
          <div class="table-container">
            <table class="table">
              <thead>
                <tr>
                  <th>Request ID</th>
                  <th>Title</th>
                  <th>Quantity</th>
                  <th>Unit</th>
                  <th>Date</th>
                  <th>Particulars</th>
                  <th>Status</th>              
                </tr>
              </thead>
              <tbody id="requestsBody">
                <?php if (mysqli_num_rows($result) > 0): ?>
                  <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr data-id="<?php echo $row['request_id']; ?>">
                      <td><?php echo "REQ-" . str_pad($row['request_id'], 3, "0", STR_PAD_LEFT); ?></td>
                      <td><?php echo htmlspecialchars($row['req_title']); ?></td>
                      <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                      <td><?php echo htmlspecialchars($row['unit']); ?></td>
                      <td><?php echo date("m/d/Y", strtotime($row['date'])); ?></td>
                      <td><?php echo htmlspecialchars($row['particulars']); ?></td>
                      <td>
                        <span class="status 
                          <?php 
                            if ($row['status'] == 'Approved') echo 'approved';
                            elseif ($row['status'] == 'Rejected') echo 'rejected';
                            elseif ($row['status'] == 'Processing') echo 'processing';
                            else echo 'pending';
                          ?>">
                          <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                      </td>
                      <td>
                       
                      
                        </button>
                      </td>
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
  </div>

  <!-- Confirm Delete Modal -->
  <div id="confirmModal" class="modal">
    <div class="modal-content">
      <h2>Confirm Deletion</h2>
      <p>Are you sure you want to delete this request?</p>
      <div style="margin-top: 15px; text-align: right;">
        <button class="btn cancel-btn" onclick="closeConfirmModal()">Cancel</button>
        <button id="confirmDeleteBtn" class="btn delete-btn">Delete</button>
      </div>
    </div>
  </div>

  <!-- Toast Notification -->
  <div id="toast" class="toast"></div>

  <script>
    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.querySelector(".sidebar");
    menuToggle.addEventListener("click", () => {
      sidebar.classList.toggle("sidebar-open");
    });

    const userKey = "<?php echo $user_email; ?>_deletedRequests";
    let deleteRequestId = null;
    const deletedRequests = JSON.parse(localStorage.getItem(userKey) || "[]");

    document.addEventListener("DOMContentLoaded", () => {
        deletedRequests.forEach(id => {
            const row = document.querySelector(`tr[data-id="${id}"]`);
            if (row) row.style.display = "none";
        });
        checkIfTableEmpty();
    });

    function confirmDelete(requestId) {
        deleteRequestId = requestId;
        document.getElementById("confirmModal").style.display = "flex";
    }

    function closeConfirmModal() {
        document.getElementById("confirmModal").style.display = "none";
        deleteRequestId = null;
    }

   
    function showToast(message) {
        const toast = document.getElementById("toast");
        toast.textContent = message;
        toast.classList.add("show");
        setTimeout(() => toast.classList.remove("show"), 3000);
    }

    function checkIfTableEmpty() {
        const tableBody = document.getElementById("requestsBody");
        const visibleRows = Array.from(tableBody.querySelectorAll("tr")).filter(row => row.style.display !== "none");
        const existingMsg = document.getElementById("noRequestsRow");

        if (visibleRows.length === 0) {
            if (!existingMsg) {
                const noRow = document.createElement("tr");
                noRow.id = "noRequestsRow";
                noRow.innerHTML = `
                    <td colspan="8" style="text-align:center; padding:20px; color:#888;">
                        <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br>
                        <span>No requests found</span>
                    </td>`;
                tableBody.appendChild(noRow);
            }
        } else if (existingMsg) {
            existingMsg.remove();
        }
    }

    const searchInput = document.getElementById('liveSearch');
    const statusDropdown = document.getElementById('statusFilter');

    searchInput.addEventListener('input', () => {
      clearTimeout(searchInput._timer);
      searchInput._timer = setTimeout(() => {
        searchInput.form.submit();
      }, 500);
    });

    statusDropdown.addEventListener('change', () => {
      statusDropdown.form.submit();
    });
  </script>
</body>
</html>
