<?php
session_start();
include("db_conn.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];

    $sql = "UPDATE users_info 
            SET first_name=?, middle_name=?, last_name=?, department=?, email=?, contact=?, gender=?, address=? 
            WHERE id=?";
    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssssi",
        $_POST['first_name'],
        $_POST['middle_name'],
        $_POST['last_name'],
        $_POST['department'],
        $_POST['email'],
        $_POST['contact'],
        $_POST['gender'],
        $_POST['address'],
        $user_id
    );

    if ($stmt->execute()) {
        
        if (isset($_SESSION['account_type']) && $_SESSION['account_type'] == 1) {
            echo "<script>alert('Profile updated successfully!'); window.location.href='Profile2.php';</script>";
        } else {
            echo "<script>alert('Profile updated successfully!'); window.location.href='Profile.php';</script>";
        }
        exit();
    } else {
        echo "Error updating profile: " . $conn->error;
    }
} else {
    
    if (isset($_SESSION['account_type']) && $_SESSION['account_type'] == 1) {
        header("Location: Profile2.php");
    } else {
        header("Location: Profile.php");
    }
    exit();
}
?>
