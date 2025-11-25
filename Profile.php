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
  <link rel="stylesheet" href="profile.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="container">
       <header class="header"> 
        <div class="header-left">
           <div class="logo">
             <div class="icon-container">
              <i class="fa-solid fa-layer-group"></i>
             </div> 
             <span>IMRS</span>
          </div>
        </div>
       </header>

       <div class="content-area">
        <aside class="sidebar">
          <ul class="links">
            <li>
              <a href="newrqs.php">
                <i class="fas fa-plus-circle"></i>
                <span>New Request</span>
              </a>
            </li>
            <li>
              <a href="Clients.php">
                <i class="fas fa-bar-chart"></i>
                <span> Dashboard</span>
              </a>
            </li> 
            <li>
              <a href="Profile.php" class="first-link">
                <i class="fas fa-user"></i>
                <span> User Profile</span>
              </a>
            </li>
            <li>
              <a href="myreq.php">
                <i class="fas fa-file-invoice"></i>
                <span> My Requests</span> 
              </a>
            </li>
            <li><a href="Email.php"><i class="fas fa-mail-bulk"></i><span> Emails</span></a></li>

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
</form>
  <?php if ($user['account_type'] == 1): ?>
  <button type="button" class="bck-btn" onclick="window.location.href='Admin.php'">Back to Dashboard</button>
<?php else: ?>
  <button type="button" class="bck-btn" onclick="window.location.href='Clients.php'">Back to Dashboard</button>
<?php endif; ?>
 </div>
                    </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

</body>
</html>