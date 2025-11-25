<?php
$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM items WHERE item_id=$id");
    header("Location: preview.php");
    exit();
}

// Get filter inputs
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Fetch all unique categories for dropdown
$category_query = $conn->query("SELECT DISTINCT category_name FROM items ORDER BY category_name ASC");

// Build main query
$sql = "SELECT item_id, item_name, item_code, item_unit, item_qty, unit_cost, total_cost, category_name, date
        FROM items
        WHERE 1=1";

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $sql .= " AND (item_name LIKE '%$search%' OR item_code LIKE '%$search%')";
}

if (!empty($category)) {
    $category = $conn->real_escape_string($category);
    $sql .= " AND category_name = '$category'";
}

$sql .= " ORDER BY date DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      font-family: "Poppins", sans-serif;
      background: #f4f7fa;
      margin: 0;
      padding: 20px;
    }
    h1 {
      text-align: center;
      color: #333;
      margin-bottom: 20px;
    }
    .filter-container {
      max-width: 1100px;
      margin: 0 auto 20px auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #fff;
      padding: 15px 20px;
      border-radius: 12px;
      box-shadow: 0px 4px 12px rgba(0,0,0,0.1);
      flex-wrap: wrap;
      gap: 10px;
    }
    .filter-left {
      flex: 1;
    }
    .filter-left form {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }
    .filter-left input[type="text"], 
    .filter-left select {
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
      min-width: 400px;
    }
    .filter-left button {
      background: #3975f5;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      transition: 0.3s;
      font-size: 14px;
    }
    .filter-left button:hover {
      background: #255edc;
    }
    .add-btn {
      background: #3975f5;
      color: white;
      padding: 10px 20px;
      text-decoration: none;
      border-radius: 6px;
      font-size: 14px;
      transition: 0.3s;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    .add-btn:hover {
      background: #255edc;
    }
    .table-container {
      max-width: 1100px;
      margin: auto;
      background: #fff;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0px 4px 12px rgba(0,0,0,0.1);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      overflow: hidden;
      border-radius: 10px;
    }
    thead {
      background: #3975f5;
      color: #fff;
    }
    thead th {
      padding: 12px;
      text-align: left;
      font-weight: 600;
    }
    tbody tr:nth-child(even) {
      background: #f9f9f9;
    }
    tbody tr:hover {
      background: #eef4ff;
    }
    td {
      padding: 12px;
      border-bottom: 1px solid #ddd;
    }
    .actions {
      display: flex;
      gap: 8px;
    }
    .action-btn {
      background: #3975f5;
      color: white;
      padding: 6px 12px;
      text-decoration: none;
      border-radius: 6px;
      font-size: 13px;
      display: inline-block;
      transition: 0.3s;
    }
    .action-btn:hover {
      background: #255edc;
    }
    .delete-btn {
      background: #e74c3c;
    }
    .delete-btn:hover {
      background: #c0392b;
    }
    .no-data {
      text-align: center;
      color: #777;
      padding: 20px;
    }
    @media (max-width: 768px) {
      .filter-container {
        flex-direction: column;
        align-items: flex-start;
      }
      .filter-left form {
        width: 100%;
      }
      .add-btn {
        width: 100%;
        text-align: center;
        justify-content: center;
      }
    }
  </style>
</head>
<body>

<h1><i class="fas fa-boxes"></i> Inventory Items Preview</h1>

<div class="filter-container">
  <div class="filter-left">
    <form method="GET" action="preview.php">
      <input type="text" name="search" placeholder="Search item name or code..." value="<?= htmlspecialchars($search) ?>">
      
      <select name="category">
        <option value="">All Categories</option>
        <?php while($cat = $category_query->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($cat['category_name']) ?>" <?= $category === $cat['category_name'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['category_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>

      <button type="submit"><i class="fas fa-search"></i> Filter</button>
    </form>
  </div>

  <a href="inventory.php" class="add-btn"><i class="fas fa-plus-circle"></i> Add New Item</a>
</div>

<div class="table-container">
  <?php if ($result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Item Name</th>
          <th>Item Code</th>
          <th>Unit</th>
          <th>Quantity</th>
          <th>Unit Cost</th>
          <th>Total Cost</th>
          <th>Category</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['item_name']) ?></td>
            <td><?= htmlspecialchars($row['item_code']) ?></td>
            <td><?= htmlspecialchars($row['item_unit']) ?></td>
            <td><?= htmlspecialchars($row['item_qty']) ?></td>
            <td>₱ <?= number_format($row['unit_cost'], 2) ?></td>
            <td><b>₱ <?= number_format($row['total_cost'], 2) ?></b></td>
            <td><?= htmlspecialchars($row['category_name']) ?></td>
            <td><?= htmlspecialchars($row['date']) ?></td>
            <td>
              <div class="actions">
                <a href="update.php?item_id=<?= $row['item_id'] ?>" class="action-btn"><i class="fas fa-edit"></i> Edit</a>
                <a href="preview.php?delete=<?= $row['item_id'] ?>" 
                   onclick="return confirm('Are you sure you want to delete this item?')" 
                   class="action-btn delete-btn"><i class="fas fa-trash"></i> Delete</a>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <div class="no-data">
      <i class="fas fa-info-circle"></i> No items found in the inventory.
    </div>
  <?php endif; ?>
</div>

</body>
</html>
<?php $conn->close(); ?>
