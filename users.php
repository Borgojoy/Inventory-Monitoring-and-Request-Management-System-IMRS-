<?php
session_start(); 
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$current_user_id = $_SESSION['user_id'] ?? 0;

// ✅ Handle notice sending
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['sendNotice'])) {
    $to_id     = intval($_POST['user_id']);
    $subject   = mysqli_real_escape_string($conn, $_POST['subject']);
    $message   = mysqli_real_escape_string($conn, $_POST['message']);
    $requestId = !empty($_POST['request_id']) ? intval($_POST['request_id']) : "NULL";

    $sql = "INSERT INTO notifications (user_id, request_id, subject, message) 
            VALUES ('$to_id', $requestId, '$subject', '$message')";
    if (mysqli_query($conn, $sql)) {
        $_SESSION['toast'] = ["type" => "success", "msg" => "✅ Notice successfully sent to the client."];
    } else {
        $_SESSION['toast'] = ["type" => "error", "msg" => "❌ Failed to send notice."];
    }

    header("Location: users.php"); 
    exit();
}

// ✅ Fetch users (non-admin)
$sql = "SELECT id, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS name,
               email, department
        FROM users_info
        WHERE account_type != 'admin' 
        AND id != '$current_user_id'
        ORDER BY name ASC";

$result = mysqli_query($conn, $sql);
$users = [];
if ($result && mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}
$user_count = count($users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>IMRS - Users Management</title>
  <link rel="stylesheet" href="users.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <style>
    .toast { position: fixed; top: 20px; right: 20px; padding: 15px 20px; border-radius: 8px; font-size: 14px; font-weight: bold; z-index: 9999; opacity: 0; transform: translateY(-20px); transition: opacity 0.5s, transform 0.5s; }
    .toast.show { opacity: 1; transform: translateY(0); }
    .toast.success { background: #28a745; color: #fff; border-left: 5px solid #1e7e34; }
    .toast.error { background: #dc3545; color: #fff; border-left: 5px solid #a71d2a; }
    .no-users-message { text-align:center; margin-top:20px; color:#888; display:none; }
    .no-users-message i { font-size:48px; margin-bottom:10px; color:#ccc; }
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
        <img src="images/image.png" alt="profile-pic">
      </div>
    </header>
  <div class="content-area">
      <aside class="sidebar">
        <ul class="links">
          <li><a href="inventory.php"><i class="fas fa-plus-circle"></i><span>Inventory</span></a></li>
          <li><a href="order-slip.php"><i class="fas fa-shopping-cart"></i><span>Customer Order</span></a></li>
          <li><a href="Admin.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
          <li><a href="Profile2.php"><i class="fas fa-user-shield"></i><span>Admin</span></a></li>
          <li><a href="Department.php"><i class="fas fa-file"></i><span>Department Requests</span></a></li>
          <li><a href="Reports.php"><i class="fas fa-file-invoice"></i><span>Reports</span></a></li>
          <li><a href="Users.php" class="first-link"><i class="fas fa-user"></i><span>Users</span></a></li>
          <li><a href="Approve_Request.php"><i class="fas fa-archive"></i><span>Approved Request</span></a></li>
          <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
        </ul>
      </aside>

      <div class="main-content">
        <h1>Users Management</h1>
        <p>Manage user accounts and send notices</p>
      
        <?php if ($user_count > 0): ?>
        <div class="filters">
          <input type="text" id="searchInput" placeholder=" 🔍 Search users or departments...">
        </div>
<div class="table-container">
        <table class="requests-table" id="usersTable">
          <thead>
            <tr><th>User</th><th>Department</th><th>Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach($users as $row): ?>
            <tr>
              <td><strong><?php echo $row['name']; ?></strong><br><small><?php echo $row['email']; ?></small></td>
              <td><?php echo $row['department']; ?></td>
              <td>
                <button class="send-btn" data-id="<?php echo $row['id']; ?>" data-name="<?php echo $row['name']; ?>" data-email="<?php echo $row['email']; ?>">📩 Send Notice</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <!-- ✅ No results when searching -->
        <p id="noResultsMessage" class="no-users-message">
          <i class="fas fa-user-slash"></i><br>
          No users found matching your search.
        </p>

        <?php else: ?>
          <div class="no-users-message" style="display:block;">
            <i class="fas fa-user-slash"></i>
            <h2>No users found</h2>
            <p>There are currently no non-admin users available to manage.</p>
          </div>
        <?php endif; ?>
      </div>
      </div>

      <!-- Modal -->
      <div id="noticeModal" class="modal">
        <div class="modal-content">
          <span class="close">&times;</span>
          <h2>Send Formal Notice</h2>
          <form method="POST">
            <input type="hidden" id="noticeUserId" name="user_id">
            <label>To:</label>
            <input type="text" id="noticeTo" readonly><br>
            <label>Subject:</label>
            <input type="text" name="subject" value="Notice Regarding Your Requested Items"><br>
            <label>Message:</label>
            <textarea name="message" id="noticeMessage" rows="12" placeholder="Write your notice here..."></textarea><br>
            <button type="submit" name="sendNotice">Send Notice</button>
          </form>
        </div>
      </div>
      <div id="toast" class="toast"></div>
  </div>
</div>

<script>
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector("aside.sidebar");
menuToggle.addEventListener("click", () => {
  sidebar.classList.toggle("sidebar-open");
});

// Modal Logic
const modal = document.getElementById('noticeModal');
const closeBtn = document.querySelector('.close');
document.querySelectorAll('.send-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    modal.style.display = 'flex';
    document.getElementById('noticeUserId').value = this.dataset.id;
    document.getElementById('noticeTo').value = this.dataset.name;
    document.getElementById('noticeMessage').value = '';
  });
});
closeBtn.onclick = () => modal.style.display = 'none';
window.onclick = e => { if (e.target == modal) modal.style.display = 'none'; };

<?php if ($user_count > 0): ?>
// ✅ Search + No Results Handler
document.getElementById("searchInput").addEventListener("keyup", function() {
  let filter = this.value.toLowerCase();
  let rows = document.querySelectorAll("#usersTable tbody tr");
  let anyVisible = false;

  rows.forEach(row => {
    if (row.innerText.toLowerCase().includes(filter)) {
      row.style.display = "";
      anyVisible = true;
    } else {
      row.style.display = "none";
    }
  });

  // Toggle message
  document.getElementById("noResultsMessage").style.display = anyVisible ? "none" : "block";
});
<?php endif; ?>

// Toast Notification
function showToast(type, msg) {
  const toast = document.getElementById("toast");
  toast.className = "toast " + type + " show";
  toast.innerText = msg;
  setTimeout(() => { toast.className = toast.className.replace("show", ""); }, 3000);
}

<?php if (isset($_SESSION['toast'])): ?>
showToast("<?php echo $_SESSION['toast']['type']; ?>", "<?php echo $_SESSION['toast']['msg']; ?>");
<?php unset($_SESSION['toast']); ?>
<?php endif; ?>

</script>
</body>
</html>
