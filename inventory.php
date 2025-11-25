<?php
$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$type = "";
$clearForm = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $conn->prepare("
        INSERT INTO items 
        (item_name, item_code, item_unit, item_qty, unit_cost, total_cost, category_name, date, in_stocks, out_stocks)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if ($stmt) {
        $item_name = $_POST['itemName'];
        $item_code = $_POST['itemCode'];
        $item_unit = $_POST['Unit'];
        $item_qty  = (int)$_POST['itemQty'];
        $unit_cost = (float)$_POST['unitCost'];
        $total_cost = $item_qty * $unit_cost;
        $category_name = $_POST['category_name'];
        $date = $_POST['Date'];
        $in_stocks = $item_qty;
        $out_stocks = 0;

        $stmt->bind_param(
            "sssiddssii",
            $item_name,
            $item_code,
            $item_unit,
            $item_qty,
            $unit_cost,
            $total_cost,
            $category_name,
            $date,
            $in_stocks,
            $out_stocks
        );

        if ($stmt->execute()) {
            $message = "✔ Item added successfully!";
            $type = "success";
            $clearForm = true;
        } else {
            $message = "❌ Error: " . $stmt->error;
            $type = "error";
        }

        $stmt->close();
    } else {
        $message = "❌ Prepare failed: " . $conn->error;
        $type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
  <link rel="stylesheet" href="inventory.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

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
          <li><a href="inventory.php" class="first-link"><i class="fas fa-plus-circle"></i><span>Inventory</span></a></li>
          <li><a href="order-slip.php"><i class="fas fa-shopping-cart"></i><span>Customer Order</span></a></li>
          <li><a href="Admin.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
          <li><a href="Profile2.php"><i class="fas fa-user-shield"></i><span>Admin</span></a></li>
          <li><a href="Department.php"><i class="fas fa-file"></i><span>Department Requests</span></a></li>
          <li><a href="Reports.php"><i class="fas fa-file-invoice"></i><span>Reports</span></a></li>
          <li><a href="Users.php"><i class="fas fa-user"></i><span>Users</span></a></li>
          <a href="Approve_Request.php"><i class="fas fa-archive"></i><span>Approved Request</span></a>
            </li>
          <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
        </ul>
      </aside>

      <main class="main-content">
        <div class="title-header">
          <div class="title-left">
            <h1>Add New Inventory Item</h1>
            <p class="sub-title">Fill in the details below to add a new item to your inventory</p>
          </div>
        </div>

        <div class="container">
          <div class="title">
            <i class="fas fa-boxes"></i>
            <span> Item Information </span>
          </div>

          <?php if (!empty($message)): ?>
            <div id="toast" class="toast <?php echo $type; ?>">
              <?php echo $message; ?>
            </div>
            <script>
              const toast = document.getElementById("toast");
              toast.classList.add("show");
              setTimeout(() => {
                toast.classList.remove("show");
              }, 3000);
            </script>
          <?php endif; ?>

          <form id="inventoryForm" action="" method="POST">
            <div class="form-container">
              <div class="form-field">
                <label for="itemName">Item Name </label>
                <input type="text" id="itemName" name="itemName" placeholder="Enter Item Name" required>
              </div>

              <div class="form-field">
                <label for="itemCode">Item Code</label>
                <input type="text" id="itemCode" name="itemCode" placeholder="Enter Item Code" required>
              </div>

              <div class="form-field">
                <label for="itemUnit">Unit</label>
                <select id="itemUnit" name="Unit" required>
                  <option value="">Select Unit</option>
                  <option value="Pcs">Pcs</option>
                  <option value="Ream">Ream</option>
                  <option value="Box">Box</option>
                  <option value="Bag">Bag</option>
                  <option value="Case">Case</option>
                </select>
              </div>

              <div class="form-field">
                <label for="itemQty">Item Quantity</label>
                <input type="number" id="itemQty" name="itemQty" placeholder="Enter Item Quantity" required>
              </div>

              <div class="form-field">
                <label for="unitCost">Unit Cost</label>
                <input type="text" id="unitCost" name="unitCost" required>
              </div>

              <div class="form-field">
                <label for="Date">Date</label>
                <input type="date" id="Date" name="Date" required>
              </div>

              <div class="form-field">
                <label for="totalCost">Total Cost</label>
                <input type="text" id="totalCost" name="totalCost" readonly required>
              </div>

              <div class="form-field">
                <label for="category_name">Category</label>
                <select id="category_name" name="category_name" required>
                  <option value="">Select Category</option>
                  <option value="School Uniform">School Uniform</option>
                  <option value="P.E. Uniform">P.E. Uniform</option>
                  <option value="Departmental Shirt">Departmental Shirt</option>
                  <option value="Items">Items</option>
                </select>
              </div>
            </div>

            <div class="button-container2">
              <button type="submit" class="save-btn"><i class="fas fa-circle-plus"></i>Add Item</button>
            </div>

            <div class="button-container">
              <a href="preview.php" class="btn"><i class="fas fa-eye"></i> Preview Items</a>
              <button type="reset" class="btn"><i class="fas fa-sign-out"></i>Reset</button>
            </div>
          </form>
        </div>
      </main>
    </div>
  </div>

<script>
  // ✅ Calculate Total Cost Automatically
  const qtyInput = document.getElementById("itemQty");
  const costInput = document.getElementById("unitCost");
  const totalInput = document.getElementById("totalCost");

  function calculateTotal() {
    const qty = parseFloat(qtyInput.value) || 0;
    const cost = parseFloat(costInput.value) || 0;
    totalInput.value = (qty * cost).toFixed(2);
  }

  qtyInput.addEventListener("input", calculateTotal);
  costInput.addEventListener("input", calculateTotal);

  document.getElementById("inventoryForm").addEventListener("reset", () => {
    totalInput.value = "";
  });

  // ✅ Sidebar Toggle
  const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.querySelector(".sidebar");

  menuToggle.addEventListener("click", () => {
    sidebar.classList.toggle("sidebar-open");
  });
</script>

</body> 
</html>
