<?php
$conn = new mysqli("localhost", "root", "", "inventory_db2");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = intval($_GET['item_id']);


$item = $conn->query("SELECT * FROM items WHERE item_id=$id")->fetch_assoc();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['item_name'];
    $code = $_POST['item_code'];
    $unit = $_POST['item_unit'];
    $qty  = $_POST['item_qty'];
    $unit_cost = $_POST['unit_cost'];
    $total_cost = $qty * $unit_cost;
    $category_name = $_POST['category_name'];
    $date = $_POST['date'];

    $stmt = $conn->prepare("UPDATE items 
        SET item_name=?, item_code=?, item_unit=?, item_qty=?, unit_cost=?, total_cost=?, category_name=?, date=?
        WHERE item_id=?");
    $stmt->bind_param("sssiddssi", $name, $code, $unit, $qty, $unit_cost, $total_cost, $category_name, $date, $id);

  
    if ($stmt->execute()) {
        header("Location: preview.php");
        exit();
    } else {
        echo "Error updating record: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Item</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      font-family: "Poppins", sans-serif;
      background: #f4f7fa;
      padding: 20px;
    }
    .form-container {
      margin-top: 50px;
      max-width: 500px;
      margin: auto;
      background: #fff;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0px 4px 12px rgba(0,0,0,0.1);
    }
    h1 {
      text-align: center;
      margin-bottom: 50px;
    }
    label {
      font-weight: 500;
      display: block;
      margin-top: 10px;
    }
    input, select {
      width: 95%;
      padding: 10px;
      margin-top: 5px;
      border-radius: 6px;
      border: 1px solid #ccc;

    }
    button {
      margin-top: 15px;
      background: #3975f5;
      color: white;
      border: none;
      padding: 10px;
      width: 100%;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
    }
    button:hover {
      background: #255edc;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h1><i class="fas fa-edit"></i> Edit Item</h1>
    <form method="POST">
      <label>Item Name</label>
      <input type="text" name="item_name" value="<?= htmlspecialchars($item['item_name']) ?>" required>

      <label>Item Code</label>
      <input type="text" name="item_code" value="<?= htmlspecialchars($item['item_code']) ?>" required>

       <label>Unit</label>
      <input type="text" name="item_unit" value="<?= htmlspecialchars($item['item_unit']) ?>" required>

      <label>Quantity</label>
      <input type="number" name="item_qty" value="<?= $item['item_qty'] ?>" required>

      <label>Unit Cost</label>
      <input type="text" name="unit_cost" value="<?= $item['unit_cost'] ?>" required>

      <label>Category</label>
<select name="category_name" required>
  <option value="School Uniform" <?= ($item['category_name'] == "School Uniform") ? "selected" : "" ?>>School Uniform</option>
  <option value="P.E. Uniform" <?= ($item['category_name'] == "P.E. Uniform") ? "selected" : "" ?>>P.E. Uniform</option>
  <option value="Departmental Shirt" <?= ($item['category_name'] == "Departmental Shirt") ? "selected" : "" ?>>Departmental Shirt</option>
  <option value="Office Supplies" <?= ($item['category_name'] == "Office Supplies") ? "selected" : "" ?>>Office Supplies</option>
</select>


      <label>Date</label>
      <input type="date" name="date" value="<?= $item['date'] ?>" required>

      <button type="submit"><i class="fas fa-save"></i> Save Changes</button>
    </form>
  </div>
</body>
</html>
<?php $conn->close(); ?>
