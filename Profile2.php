<?php
session_start();
include("db_conn.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users_info WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$profile_pic = !empty($user['profile_pic']) ? $user['profile_pic'] : "uploads/default-avatar.png";

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
  <link rel="stylesheet" href="profile.css ?v=<?php echo time(); ?>">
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
             
            <li>

              <a href="Profile2.php" class="first-link">
                <i class="fas fa-user-shield"></i>
                <span> Admin</span>
              </a>
            </li>
            <li>
              <a href="Department.php">
                <i class="fas fa-file"></i>
                <span>Department Requests</span>
              </a>
            </li>
            <li>
              <a href="Reports.php">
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
              <h1>My Profile</h1>
              <p class="sub-title">Manage your profile information</p>
  </div>  
 </div>    
 <div class="profile-card">
    <div class="profile-header">
      <img src="<?php echo htmlspecialchars($profile_pic); ?>" class="profile-pic">
      <h2><?php echo htmlspecialchars($user['first_name'] . " " . $user['last_name']); ?></h2>
      <p class="role"><?php echo ($user['account_type'] == 1) ? "Admin" : "Client"; ?></p>
    </div>
    

    <form class="upload-form" action="upload_pic.php" method="POST" enctype="multipart/form-data">
      <input type="file" name="profile_pic" accept="image/*">
      <button type="submit">Upload Picture</button>
    </form>
      <form class="profile-form" action="update_prof.php" method="POST">
                    <div class="form-container">
                        <div class="form-field">
                            <label for="firstName">First Name</label>
                            <input type="text" id="firstName" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                        </div>
                        <div class="form-field">
                            <label for="middleName">Middle Name</label>
                            <input type="text" id="middleName" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name']); ?>">
                        </div>
                        <div class="form-field">
                            <label for="lastName">Last Name</label>
                            <input type="text" id="lastName" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                        </div>
                        <div class="form-field">
                            <label for="department">Department</label>
                            <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($user['department']); ?>">
                        </div>
                        <div class="form-field">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($user['address']); ?>">
                        </div>
                        <div class="form-field">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender">
                                <option value="Male" <?php if($user['gender']=="Male") echo "selected"; ?>>Male</option>
                                <option value="Female" <?php if($user['gender']=="Female") echo "selected"; ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="contact">Contact</label>
                            <input type="text" id="contact" name="contact" value="<?php echo htmlspecialchars($user['contact']); ?>">
                        </div>
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required> 
                        </div>
                        <button type="submit" class="save-btn">Save Changes</button>
                         <?php if ($user['account_type'] == 1): ?>
  <button type="button" class="bck-btn" onclick="window.location.href='Admin.php'">Back to Dashboard</button>
<?php else: ?>
  <button type="button" class="bck-btn" onclick="window.location.href='Clients.php'">Back to Dashboard</button>
<?php endif; ?>
                    </div>
                        
                            
</form>
                    </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
<script>
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector("aside.sidebar");

menuToggle.addEventListener("click", () => {
  sidebar.classList.toggle("sidebar-open");
});
</script>
</body>
</html>