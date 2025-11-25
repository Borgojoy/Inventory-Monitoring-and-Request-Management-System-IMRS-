<?php
session_start();
include("db_conn.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = time() . "_" . basename($_FILES['profile_pic']['name']);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
     
        $sql = "UPDATE users_info SET profile_pic=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $targetFile, $user_id);
        $stmt->execute();

       
        if (isset($_SESSION['account_type']) && $_SESSION['account_type'] == 1) {
            header("Location: Profile2.php?pic=updated");
        } else {
            header("Location: Profile.php?pic=updated");
        }
        exit();
    } else {
        echo "Error uploading file.";
    }
} else {
    echo "No file selected.";
}
?>
