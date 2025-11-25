<?php
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (isset($_POST['item_id']) && isset($_POST['qty'])) {
    $item_id = intval($_POST['item_id']);
    $qty = intval($_POST['qty']);

    // Get current stock
    $query = "SELECT item_qty FROM items WHERE item_id = $item_id";
    $result = mysqli_query($conn, $query);
    $item = mysqli_fetch_assoc($result);

    if ($item) {
        $current_stock = $item['item_qty'];
        $new_stock = $current_stock - $qty;

        if ($new_stock < 0) {
            echo "Not enough stock available!";
        } else {
            $update = "UPDATE items SET item_qty = $new_stock WHERE item_id = $item_id";
            if (mysqli_query($conn, $update)) {
                echo "Purchase success! Stock updated.";
            } else {
                echo "Error updating stock.";
            }
        }
    } else {
        echo "Item not found!";
    }
}
?>
