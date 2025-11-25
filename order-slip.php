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
<title>Order Slip Generator</title>

<link rel="stylesheet" href="order-slip.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
#inventoryTable {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.95rem;
  border-top-left-radius: 12px;
  border-top-right-radius: 12px;
  overflow: hidden;
}

#inventoryTable thead tr {
  background-color: #3b82f6;
  color: #fff;
}

#inventoryTable th, 
#inventoryTable td {
  padding: 14px 10px;
  font-size: 14px;
  text-align: center;
  border-bottom: 1px solid #e5e7eb;
  
}
#inventoryTable td {
  color: #333;
}

#inventoryTable tbody tr:hover {
  background-color: #f8fafc;
  transition: 0.2s;
}

.table-container {
  background: #fff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.08);
}

/* Search Box */
.search-container {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  margin-bottom: 15px;
  margin-top: 10px;
}
#searchInput {
  width: 300px;
  padding: 10px 40px 10px 15px;
  border: 1px solid #ccc;
  border-radius: 25px;
  font-size: 14px;
  outline: none;
  transition: all 0.3s ease;
  background: #fff url('https://cdn-icons-png.flaticon.com/512/622/622669.png') no-repeat right 12px center;
  background-size: 18px;
}
#searchInput:focus {
  border-color: #1a73e8;
  box-shadow: 0 0 5px rgba(26, 115, 232, 0.3);
}

/* Modal Base Styling */
.modal {
  display: none;
  position: fixed;
  z-index: 999;
  inset: 0;
  background-color: rgba(0,0,0,0.4);
  justify-content: center;
  align-items: center;
}
.modal-content {
  background: #fff;
  border-radius: 10px;
  padding: 20px;
  width: 450px;
  max-width: 95%;
  box-shadow: 0 3px 10px rgba(0,0,0,0.3);
}
.close-btn {
  float: right;
  border: none;
  background: transparent;
  font-size: 22px;
  cursor: pointer;
}
button {
  background: #2563eb;
  color: white;
  padding: 10px 20px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
button:hover {
  background: #1e40af;
}

/* Quantity Table */
#quantityTable {
  width: 100%;
  margin-top: 15px;
  border-collapse: collapse;
  border: 1px solid #ddd;
  border-radius: 10px;
  overflow: hidden;
}
#quantityTable th {
  background: #3b82f6;
  color: white;
  padding: 10px;
}
#quantityTable td {
  background: #fff;
  padding: 10px;
  text-align: center;
  border-bottom: 1px solid #eee;
}
#quantityTable tr:hover td {
  background: #f1f5f9;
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

      <div class="header-right"> 
        <img src="images/image.png" alt="profile-pic">
      </div>
    </header>

<div class="content-area">
  <aside class="sidebar">
    <ul class="links">
      <li><a href="inventory.php"><i class="fas fa-plus-circle"></i><span>Inventory</span></a></li>
      <li><a href="order-slip.php" class="first-link"><i class="fas fa-shopping-cart"></i><span>Customer Order</span></a></li>
      <li><a href="Admin.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
      <li><a href="Profile2.php"><i class="fas fa-user-shield"></i><span>Admin</span></a></li>
      <li><a href="Department.php"><i class="fas fa-file"></i><span>Department Requests</span></a></li>
      <li><a href="Reports.php"><i class="fas fa-file-invoice"></i><span>Reports</span></a></li>
      <li><a href="Users.php"><i class="fas fa-user"></i><span>Users</span></a></li>
      <a href="Approve_Request.php"><i class="fas fa-archive"></i><span>Approved Request</span></a>
      <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
    </ul>
  </aside>

<main class="main-content">
  <div class="container">
    <h1>Order Slip Generator</h1>
    <div class="scan-section">
      <h2>🔍 Input Item Code</h2>
      <div class="scan-input">
        <input type="text" id="qrInput" placeholder="Enter item code...">
        <button onclick="scanItem()">Scan</button>
      </div>
    </div>

    <div class="inventory-section">
      <h3>📦 Current Inventory</h3>
      <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search items..." onkeyup="searchTable()">
      </div>
      <div class="table-container">
        <table id="inventoryTable">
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
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Quantity Modal -->
  <div class="modal" id="scanItemModal">
    <div class="modal-content">
      <div class="modal-header">
        <h2>Item Details</h2>
        <div class="close-btn" onclick="closeScanModal()">×</div>
      </div>
      <div id="itemDetails"></div>
<label><strong>Quantity to Deduct:</strong></label>
      <input type="number" id="deductQty" min="1" value="1" style="width:100px; padding:5px; margin:10px 0;">
      <button onclick="deductItem()">Deduct & Generate Slip</button>

      </div>
    </div>
  </div>

<div class="modal" id="printModal">
  <div class="modal-content" >
    <div class="close-btn" onclick="closePrintModal()">×</div>

    <?php
// 🔹 Auto-generate unique O.R. number
date_default_timezone_set('Asia/Manila');
$today = date("Ymd");
$uniqueID = strtoupper(substr(uniqid(), -5));
$orNumber = "OR-$today-$uniqueID";
?>
<div id="orderSlip" style="border:1px solid #000; padding:10px; width:90mm; margin:auto; font-family:'Arial Narrow', Arial, sans-serif; background-color:#fff;">
  <div class="header" style="display:flex; align-items:center; justify-content:center; text-align:left; gap:5px;">
    <div class="logo" style="width:65px; height:61px; overflow:hidden; display:inline-flex; justify-content:center; align-items:center;">
      <img src="images/image.png" style="width:100%; height:100%; object-fit:cover;">
    </div>
    <div class="school-info" style="font-size:8.5px; text-align:center;">
      <strong style="font-size:13px; font-weight:bold;">Aklan Catholic College, Inc.</strong><br>
      Archbishop Gabriel M. Reyes Street 5600, Kalibo, Aklan, Philippines<br>
      Tel. Nos.: (036) 268-4152 / 268-9171 Fax: (036) 268-4010<br>
      Web: www.acc.edu.ph Email: aklancollege@yahoo.com
    </div>
  </div>


  <div style="text-align:right; font-size:10px; font-weight:bold; margin-top:10px;">
    O.R. No.: <span style="border-bottom:1px solid #000; display:inline-block; width:130px; text-align:center;">
      <?php echo $orNumber; ?>
    </span>
  </div>

  <div style="text-align:center; font-weight:850; margin:6px 0;">ORDER SLIP</div>

  <div style="font-size:11px; margin-bottom:4px; margin-top:10px;">
    Student No.: <input type="text" id="studentNo" style="border:none; border-bottom:1px solid #000; width:120px;"> 
    Date: <span id="slipDate"></span>
  </div>

  <div style="font-size:11px; margin-bottom:4px;margin-top:4px;">
    Name: <input type="text" id="slipName" style="border:none; border-bottom:1px solid #000; width:250px;">
  </div>

  <div style="font-size:11px; margin-bottom:4px;margin-top:4px;">
    Course/Year/Date: <input type="text" id="courseYear" style="border:none; border-bottom:1px solid #000; width:200px;">
  </div>
  
   <div style="font-size:10px; margin-bottom:2px; margin-top:2px;">
    <h4>Order Details:</h4> 
  </div>

 <table style="width:10%; border-collapse:collapse; font-size:4px; margin-top:8px;" border="1">
  <thead> 
    <tr style="background:#f0f0f0;">
      <th style="font-size:10px;">QTY</th>
      <th style="font-size:10px;">UNIT</th>
      <th style="text-align:CENTER; font-size:6.5px;">PARTICULARS</th>
      <th style="font-size: 10px;">CODE</th>
      <th style="font-size: 8px;">UNIT <br> PRICE</th>
      <th style="font-size: 8px;">AMOUNT</th>
    </tr>
    
  </thead>
  <tbody id="slipItems">
    <!-- Items dynamically added by JS -->
  </tbody>
  <tfoot>
    <tr>
      <td colspan="5" style="text-align:right; font-weight:bold;">TOTAL</td>
      <td>₱<span id="slipTotal">0.00</span></td>
    </tr>
  </tfoot>
</table>



  <div style="font-size:9px; margin-top:6px; line-height:1.5;">
    <strong>Note:</strong><br>
    a.) Purchase on account should be paid on or before the schedule FINAL EXAMINATION.<br>
    b.) Additional charges will be applied for purchases on account.
  </div>

  <div style="display:flex; justify-content:space-between; font-size:10px; margin-top:10px;">
    <div style="width:48%;">
      Received by:<br><br>
      <hr style="border-top:1px solid #000;">
      <p style="text-align:center;">SIGNATURE</p>
    </div>
    <div style="width:48%;">
      For Cash Purchase:<br><br>
      OR #:<hr style="border-top:1px solid #000;"><br>
      Date:<hr style="border-top:1px solid #000;">
    </div>  
  </div>

  <div style="margin-top:10px; font-size:10px;">
    Verified and Released by:<br><br>
    <hr style="border-top:1px solid #000; width:48%;">
    <p style="text-align:center;">SIGNATURE</p>
  </div>

  <div style="margin-top:15px; text-align:center;">
    <button onclick="window.print()">🖨 Print Slip</button>
  </div>
</div>
</main>
</div>
<script>
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector("aside.sidebar");
const mainContent = document.querySelector(".main-content");

menuToggle.addEventListener("click", () => {
  sidebar.classList.toggle("sidebar-open");
  mainContent.classList.toggle("dimmed");
});

mainContent.addEventListener("click", () => {
  if (sidebar.classList.contains("sidebar-open") && window.innerWidth <= 992) {
    sidebar.classList.remove("sidebar-open");
    mainContent.classList.remove("dimmed");
  }
});

let inventory = [];
let currentItem = null;
let orderItems = [];

function fetchInventory() {
  fetch('get_inventory.php')
    .then(res => res.json())
    .then(data => {
      inventory = data.map(item => ({
        code: item.item_code,
        name: item.item_name,
        unit: item.item_unit,
        unit_cost: parseFloat(item.unit_cost) || 0,
        qty: parseInt(item.item_qty) || 0,
        in_stocks: parseInt(item.in_stocks ?? item.item_qty),
        out_stocks: parseInt(item.out_stocks ?? 0),
        category: item.category_name
      }));
      renderInventory();
    })
    .catch(err => console.error("Fetch inventory error:", err));
}

function renderInventory() {
  const tbody = document.querySelector("#inventoryTable tbody");
  tbody.innerHTML = "";
  if (!inventory.length) {
    tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;">No items found.</td></tr>`;
    return;
  }
  inventory.forEach(item => {
    const row = document.createElement("tr");
    row.innerHTML = `
      <td>${item.code}</td>
      <td>${item.name}</td>
      <td>${item.qty}</td>
      <td>${item.unit}</td>
      <td>₱ ${item.unit_cost.toFixed(2)}</td>
      <td>₱ ${(item.unit_cost*item.qty).toFixed(2)}</td>
      <td>${item.category}</td>
      <td>${item.in_stocks}</td>
      <td>${item.out_stocks}</td>
    `;
    tbody.appendChild(row);
  });
}

function scanItem() {
  const code = document.getElementById("qrInput").value.trim();
  if (!code) return alert("Enter an item code!");
  const found = inventory.find(i => i.code.toLowerCase() === code.toLowerCase());
  if (!found) return alert("Item not found!");
  currentItem = found;
  document.getElementById("itemDetails").innerHTML = `
    <p><strong>${found.name}</strong></p>
    <p>Category: ${found.category}</p>
    <p>In Stocks: ${found.in_stocks}</p>
    <p>Out Stocks: ${found.out_stocks}</p>
  `;
  document.getElementById("deductQty").value = 1;
  document.getElementById("scanItemModal").style.display = "flex";
}

function closeScanModal() {
  document.getElementById("scanItemModal").style.display = "none";
}

function closePrintModal() {
  document.getElementById("printModal").style.display = "none";
}


function deductItem() {
  if (!currentItem) return alert("No item selected.");

  const qty = parseInt(document.getElementById("deductQty").value);
  if (isNaN(qty) || qty <= 0) return alert("Enter a valid quantity!");

  fetch("deduct.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
          code: currentItem.code,
          quantity: qty
      })
  })
  .then(async res => {
      let text = await res.text();  // read raw response

      try {
          return JSON.parse(text);  // try parsing JSON
      } catch (error) {
          console.error("❌ Invalid JSON from server:", text);
          throw new Error("Invalid JSON returned from deduct.php");
      }
  })
  .then(data => {
      console.log("Server JSON:", data);

      if (!data.success) {
          alert("Error: " + data.message);
          return;
      }

      // Update inventory
      currentItem.in_stocks = data.item.in_stocks;
      currentItem.out_stocks = data.item.out_stocks;
      renderInventory();

      // Update slip item list
      const existing = orderItems.find(i => i.code === data.item.code);
      if (existing) {
          existing.qty += qty;
      } else {
          orderItems.push({
              code: data.item.code,
              name: data.item.name,
              unit: data.item.unit,
              unit_cost: parseFloat(data.item.unit_cost),
              qty: qty
          });
      }

      closeScanModal();
      renderSlip();
      document.getElementById("printModal").style.display = "flex";
  })
  .catch(err => {
      console.error("❌ Fetch error:", err);
      alert("A server error occurred. Check the console for details.");
  });
}


// Render order slip dynamically
function renderSlip() {
  const tbody = document.getElementById("slipItems");
  tbody.innerHTML = "";
  let total = 0;
  orderItems.forEach(item => {
    const amount = item.qty * item.unit_cost;
    total += amount;
    tbody.innerHTML += `
      <tr>
        <td style="border:1px solid #000;">${item.qty}</td>
        <td style="border:1px solid #000;">${item.unit}</td>
        <td style="border:1px solid #000;">${item.name}</td>
        <td style="border:1px solid #000;">${item.code}</td>
        <td style="border:1px solid #000;">₱${item.unit_cost.toFixed(2)}</td>
        <td style="border:1px solid #000;">₱${amount.toFixed(2)}</td>
      </tr>
    `;
  });
  document.getElementById("slipTotal").textContent = total.toFixed(2);
  document.getElementById("slipDate").textContent = new Date().toLocaleDateString();
}


// Search functionality
function searchTable() {
  const input = document.getElementById("searchInput").value.toLowerCase();
  const rows = document.querySelectorAll("#inventoryTable tbody tr");
  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(input) ? "" : "none";
  });
}

fetchInventory();
</script>

</body>
</html>
