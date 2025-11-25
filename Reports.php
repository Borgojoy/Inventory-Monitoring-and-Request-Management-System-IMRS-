<?php

$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$summary = $conn->query("SELECT * FROM items");


$lowStock = $conn->query("SELECT * FROM items WHERE item_qty < 5");


$category = $conn->query("SELECT category_name, COUNT(*) as total_items, SUM(item_qty) as total_quantity 
                          FROM items GROUP BY category_name");


$totalReports = 3;
$thisMonth = $conn->query("SELECT COUNT(*) as total FROM items WHERE MONTH(date) = MONTH(CURDATE())")->fetch_assoc()['total'];
$scheduled = 2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
  <link rel="stylesheet" href="report.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
            <li>
              <a href="inventory.php">
                <i class="fas fa-plus-circle"></i>
                <span>Inventory</span>
              </a>
            </li>
            <li>
               <a href="order-slip.php">
                <i class="fas fa-shopping-cart"></i>
                <span>Customer Order</span>
              </a>
            </li>
            <li>
              <a href="Admin.php">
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
              <a href="Reports.php" class="first-link">
                <i class="fas fa-file-invoice"></i>
                <span>Reports</span> 
              </a>
            </li>
             <li>
              <a href="Users.php">
                <i class="fas fa-user"></i>
                <span>Users</span> 
              </a>
            </li>
             <li>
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

        <div class="main-content">
          <div class="container2">
              <div class="headers">Inventory Reports</div>
              <div class="description">Generate and download comprehensive inventory reports</div>    
          </div>

        
          <section class="reports">
            <div class="cardreport">
              <div class="report-header">
                <h3>Inventory Summary Report</h3>
                <span class="status ready">Ready</span>
              </div>
              <p>Complete overview of all inventory items</p>
              <p class="formats">
             Available format:
              <button class="format-btn"><i class="fas fa-file-excel"></i> Excel</button>
               </p>
              <button class="btn-primary" onclick="openModal('summary')"><i class="fas fa-download"></i> Generate</button>
            </div>

          
            <div class="cardreport">
              <div class="report-header">
                <h3>Category Analysis Report</h3>
                <span class="status ready">Ready</span>
              </div>
              <p>Breakdown of inventory by categories</p>
              <p class="formats">
             Available format:
              <button class="format-btn"><i class="fas fa-file-excel"></i> Excel</button>
               </p>
              <button class="btn-primary" onclick="openModal('category')">
                <i class="fas fa-download"></i> Generate
              </button>
            </div>
          </section>
        </div>  
       </div>
       

<div id="reportModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Select Format</h2>
      <span class="close" onclick="closeModal()">&times;</span>
    </div>
    <div class="modal-body">
      <p>Choose how you want to generate this report:</p>
      
 
      <div id="categoryFilter" style="display:none; margin-bottom: 10px;">
        <label for="categorySelect"><b>Select Category:</b></label>
        <select id="categorySelect">
          <option value="all">All Categories</option>
          <option value="School Uniform">School Uniform</option>
          <option value="Departmental">Departmental</option>
          <option value="PE uniforms">PE uniforms</option>
          <option value="Items">Items</option>
        </select>
      </div>

      <button class="excel-btn" id="excelBtn"><i class="fas fa-file-excel"></i> Generate Excel</button>
    </div>
  </div>
</div>


<script>
let currentReport = "";
function openModal(report) {
  currentReport = report;
  document.getElementById("reportModal").style.display = "block";


  if (report === "category") {
    document.getElementById("categoryFilter").style.display = "block";
  } else {
    document.getElementById("categoryFilter").style.display = "none";
  }
}

function closeModal() {
  document.getElementById("reportModal").style.display = "none";
}

document.getElementById("excelBtn").onclick = function() {
  if (currentReport === "summary") {
    window.open("report_inventory.php?type=summary&format=excel", "_blank");
  } else if (currentReport === "category") {
    const category = document.getElementById("categorySelect").value;
    window.open("report_category.php?type=category&format=excel&category=" + encodeURIComponent(category), "_blank");
  }
  closeModal();
};

window.onclick = function(event) {
  if (event.target == document.getElementById("reportModal")) {
    closeModal();
  }
}

const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector("aside.sidebar");

menuToggle.addEventListener("click", () => {
  sidebar.classList.toggle("sidebar-open");
});
</script>
</body>
</html>
