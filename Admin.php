<?php
session_start();


if (!isset($_SESSION['user_id'])) {
header("Location: login.php");
exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>


<link rel="stylesheet" href="admin.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />


<style>
/* Notification Styles */
.notification-wrapper { position: relative; display: inline-block; }
#notificationBell { cursor: pointer; }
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
color: #333; cursor: pointer; transition: background 0.3s; background: #f8faff; 
}
.notification-dropdown li:hover { background: #f1f5ff; }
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
          <ul id="notificationList"><li>Loading notifications...</li></ul>
        </div>
      </div>

    <img src="images/image.png" alt="profile-pic">
  </div>
</header>
    
<div class="content-area">
  <aside class="sidebar">
          <ul class = "links">
            <li>
              <a href="inventory.php">
                <i class="fas fa-plus-circle"></i>
                <span> Inventory</span>
              </a>
            </li>
             <li>
              <a href="order-slip.php">
                <i class="fas fa-shopping-cart"></i>
                <span> Customer Order</span>
              </a>
            </li>
            <li>
              <a href="Admin.php" class="active">
                <i class="fas fa-bar-chart"></i>
                <span> Dashboard</span>
              </a>
            </li> 
            <li>
              <a href="Profile2.php">
                <i class="fas fa-user-shield"></i>
                <span> Admin</span> 
              </a>
            </li>
            <li>
              <a href="Department.php">
                <i class="fas fa-file"></i>
                <span> Department Requests</span> 
              </a>
            </li>
            <li>
              <a href="Reports.php">
                <i class="fas fa-file-invoice"></i>
                <span> Reports</span> 
              </a>
            </li>
            <li>
              <a href="Users.php">
                <i class="fas fa-user"></i>
                <span> Users</span> 
              </a>
            </li>
               <a href="Approve_Request.php">
                <i class="fas fa-archive"></i>
                <span>Approved Request</span>
              </a>
            </li>
            <li>
              <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span> Log out</span> 
              </a>
            </li>
          </ul>
        </aside>


<main class="main-content">
  <div class="title-header">
    <div class="title-left">
      <h1>Inventory Overview</h1>
      <p class="sub-title">Manage and track your inventory items</p>
    </div>
    <div class="button-container2">
      <button type="submit" class="save-btn" onclick="window.location.href='Reports.php'">
        <i class="fas fa-download"></i> Generate Report
      </button>
    </div>
  </div>

  <div class="filters-search-box">
    <div class="filters-search-title">
      <i class="fas fa-filter"></i>
      <span>Filters Search</span>
    </div>
    <div class="filters-search-row">
      <div class="filters-search-input">
        <i class="fas fa-search"></i>
        <input type="text" name="search" placeholder="Search by name or ID...">
      </div>
      <div class="filters-search-select">
        <select name="category">
          <option value="all">All Categories</option>
          <option value="School Uniform">School Uniform</option>
          <option value="P.E. Uniform">P.E. Uniform</option>
          <option value="Departmental Shirt">Departmental Shirt</option>
          <option value="Items">Items</option>
        </select>
      </div>
    </div>
  </div> 

  
  <div class="title"><h4> Inventory Records<h4></div>
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>Item Code</th>
            <th>Item Name</th>
            <th>Quantity</th>
            <th>Unit</th>
            <th>Unit Cost</th>
            <th>Total Cost</th>
            <th>Category</th>
            <th>In Stocks</th>
            <th>Out Stocks</th>
          </tr>
        </thead>
        <tbody id="inventory-data">
          <tr>
            <td colspan="9" style="text-align:center; padding:20px;">
              <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br>
              <span style="color:#888;">No Records Found</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
</main>
<script>
function fetchInventory() {
  let search = document.querySelector("input[name='search']").value;
  let category = document.querySelector("select[name='category']").value;

  fetch("fetch_inventory.php?search=" + encodeURIComponent(search) + "&category=" + encodeURIComponent(category))
    .then(response => response.json())
    .then(data => {
      let tbody = document.getElementById("inventory-data");
      tbody.innerHTML = "";

      if (data.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="9" style="text-align:center; padding:20px;">
              <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br>
              <span style="color:#888;">No Records Found</span>
            </td>
          </tr>`;
      } else {
        data.forEach(item => {
          const totalQty = parseInt(item.item_qty) || 0;
          const inStocks = item.in_stocks ?? totalQty;
          const outStocks = item.out_stocks ?? (totalQty - inStocks);

          tbody.innerHTML += `
            <tr>
              <td>${item.item_code}</td>
              <td>${item.item_name}</td>
              <td>${totalQty}</td>
              <td>${item.item_unit}</td>
              <td>₱ ${parseFloat(item.unit_cost).toFixed(2)}</td>
              <td>₱ ${parseFloat(item.total_cost).toFixed(2)}</td>
              <td>${item.category_name}</td>
              <td>${inStocks}</td>
              <td>${outStocks}</td>
            </tr>`;
        });
      }
    })
    .catch(err => console.error("Error fetching inventory:", err));
}

document.addEventListener("DOMContentLoaded", fetchInventory);
document.querySelector("input[name='search']").addEventListener("keyup", fetchInventory);
document.querySelector("select[name='category']").addEventListener("change", fetchInventory);

  const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.querySelector(".sidebar");

  menuToggle.addEventListener("click", () => {
    sidebar.classList.toggle("sidebar-open");
  });

// Fetch notifications from PHP
function fetchNotifications() {
fetch("fetch_notifications.php")
.then(response => response.json())
.then(data => {
const notificationList = document.getElementById("notificationList");
const notificationCount = document.getElementById("notificationCount");


notificationList.innerHTML = ""; // Clear notifications


if (data.length > 0) {
notificationCount.style.display = "block";
notificationCount.textContent = data.length;


data.forEach(notification => {
notificationList.innerHTML += `
<li onclick="window.location.href='Department.php';">
${notification.message}
<span class="notification-time">${notification.created_at}</span>
</li>`;
});
} else {
notificationCount.style.display = "none";
notificationList.innerHTML = `<li>No new notifications</li>`;
}
})
.catch(error => console.error("Error fetching notifications:", error));
}


// Show/Hide dropdown when bell is clicked
document.getElementById("notificationBell").addEventListener("click", function (e) {
e.preventDefault();
document.getElementById("notificationDropdown").classList.toggle("show");
});


// Close dropdown when clicked outside
document.addEventListener("click", function(e) {
const dropdown = document.getElementById("notificationDropdown");
const bell = document.getElementById("notificationBell");


if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
dropdown.classList.remove("show");
}
});


// Fetch notifications on page load and every 5 seconds
document.addEventListener("DOMContentLoaded", fetchNotifications);
setInterval(fetchNotifications, 5000);


</script>

</body>
</html>
