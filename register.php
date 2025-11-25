<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Sanitize inputs
$first_name  = trim($_POST['first_name']);
$middle_name = trim($_POST['middle_name']);
$last_name   = trim($_POST['last_name']);
$department  = trim($_POST['department']);
$address     = trim($_POST['address']);
$gender      = trim($_POST['gender']);
$contact     = trim($_POST['contact']);
$email       = trim($_POST['email']);
$password    = password_hash($_POST['password'], PASSWORD_DEFAULT);

// Allowed account types: 1=Admin,2=Client,3=Finance,4=Budget Monitoring,5=Accountant,6=President
$account_type = isset($_POST['account_type']) && in_array(intval($_POST['account_type']), [1,2,3,4,5,6]) 
    ? intval($_POST['account_type']) 
    : 2; // default Client

// Check duplicate email
$checkQuery = "SELECT id FROM users_info WHERE email = ?";
$checkStmt = mysqli_prepare($conn, $checkQuery);
mysqli_stmt_bind_param($checkStmt, "s", $email);
mysqli_stmt_execute($checkStmt);
mysqli_stmt_store_result($checkStmt);

if (mysqli_stmt_num_rows($checkStmt) > 0) {
    echo "<script>alert('Email is already registered!'); window.location.href='registerform.html';</script>";
    exit();
}
mysqli_stmt_close($checkStmt);

// Insert new user
$sql = "INSERT INTO users_info 
        (first_name, middle_name, last_name, account_type, department, address, gender, contact, email, password, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt, 
    "sssissssss", 
    $first_name, 
    $middle_name, 
    $last_name, 
    $account_type, 
    $department, 
    $address, 
    $gender, 
    $contact, 
    $email, 
    $password
);

if (mysqli_stmt_execute($stmt)) {
    echo "<script>alert('Registration successful! You can now log in.'); window.location.href='login.php';</script>";
} else {
    echo "<script>alert('Error: Unable to register user.'); window.location.href='registerform.html';</script>";
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
