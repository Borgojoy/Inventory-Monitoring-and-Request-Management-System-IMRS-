<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT id, first_name, middle_name, last_name, department, address, gender, contact, email, password, account_type 
            FROM users_info 
            WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            session_regenerate_id(true); // ✅ Security fix

            $_SESSION['user_id']     = $user['id'];
            $_SESSION['first_name']  = $user['first_name'];
            $_SESSION['middle_name'] = $user['middle_name'];
            $_SESSION['last_name']   = $user['last_name'];
            $_SESSION['department']  = $user['department'];
            $_SESSION['address']     = $user['address'];
            $_SESSION['gender']      = $user['gender'];
            $_SESSION['contact']     = $user['contact'];
            $_SESSION['email']       = $user['email'];
            $_SESSION['account_type']= $user['account_type'];

           $accountType = (int)$user['account_type'];

switch ($accountType) {
    case 1:
        header("Location: Admin.php"); exit();
    case 2:
        header("Location: Clients.php"); exit();
    case 3:
        header("Location: Finance.php"); exit();
    case 4:
        header("Location: Budget_Monitoring.php"); exit();
    case 5:
        header("Location: Accountant.php"); exit();
    case 6:
        header("Location: President.php"); exit();
    default:
        $errorMessage = "Invalid account type. Please contact the administrator.";
}


        } else {
            $errorMessage = "Your password is wrong.";
        }
    } else {
        $errorMessage = "Email is not registered.";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Login Page</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
  font-family: 'Poppins', sans-serif;
}

body {
  background-image: url('images/accc.webp');
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
}

/* ✅ Dark blur overlay */
body::before {
  content: "";
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  z-index: 0;
}

.container {
  position: relative;
  z-index: 1;
  display: flex;
  justify-content: center;
  align-items: center;
  width: 100%;
  padding: 20px;
}

.right-side {
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
  padding: 40px 50px;
  width: 100%;
  max-width: 450px;
  text-align: center;
  color: #fff;
  backdrop-filter: blur(15px);
  -webkit-backdrop-filter: blur(15px);
  animation: fadeIn 0.8s ease;
}

.logo {
  width: 90px;
  height: 90px;
  object-fit: contain;
  margin-bottom: 15px;
}

h1 {
  font-weight: 600;
  margin-bottom: 10px;
  color: #fff;
}

p {
  color: #ccc;
  margin-bottom: 25px;
  font-size: 14px;
}

input {
  width: 100%;
  padding: 12px;
  margin-bottom: 15px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.25);
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
  font-size: 14px;
  transition: all 0.3s;
}

input::placeholder {
  color: #ccc;
}

input:focus {
  background: #ffffff;
  color: #222;
  border-color: #4f9aff;
  outline: none;
  box-shadow: 0 0 10px rgba(79, 154, 255, 0.5);
}



/* ✅ Updated Password Container */
.password-container {
  position: relative;
  width: 100%;
  display: flex;
  align-items: center;
}

.password-container input {
  flex: 1;
  padding-right: 40px; /* space for eye icon */
}

.toggle-password {
  position: absolute;
  right: 12px;
  top: 40%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: #ccc;
  font-size: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toggle-password:hover {
  color: #4f9aff;
}


.remember-container {
  display: flex;
  justify-content: flex-start;
  gap: 8px;
  color: #ccc;
  font-size: 13px;
  margin-top: 15px;
  margin-bottom: 20px;
}

.remember-container input[type="checkbox"] {
  accent-color: #4f9aff;
  width: 16px;
  height: 16px;
  cursor: pointer;
  position: relative;
  top: 1px; 
}


.login-btn {
  background: #4f9aff;
  color: white;
  border: none;
  padding: 12px ;
  width: 100%;
  font-size: 15px;
  font-weight: 500;
  border-radius: 10px;
  cursor: pointer;
  transition: 0.3s;
}

.login-btn:hover {
  background: #3a80e5;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(79, 154, 255, 0.3);
}

.signup-text {
  margin-top: 20px;
  color: #ccc;
  font-size: 14px;
}

.signup-text a {
  color: #4f9aff;
  text-decoration: none;
  font-weight: 500;
}

.signup-text a:hover {
  text-decoration: underline;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>
  <div class="container">
    <div class="right-side">
      <img src="images/image.png" alt="Logo" class="logo">
      <h1>Welcome to I M R S</h1>
      <p>Log in to your account to continue</p>

      <?php if (!empty($errorMessage)): ?>
        <p style="color: #ff7373;"><?= htmlspecialchars($errorMessage) ?></p>
      <?php endif; ?>

      <form id="loginForm" method="POST">
        <input type="text" name="email" placeholder="Email" required>

        <div class="password-container">
          <input type="password" name="password" id="password" placeholder="Password" required>
          <button type="button" class="toggle-password" onclick="togglePassword()">
            <i class="fa fa-eye" id="eye-icon"></i>
          </button>
        </div>

        <div class="remember-container">
          <input type="checkbox" id="rememberMe" name="rememberMe">
          <label for="rememberMe">Remember me</label>
        </div>

        <button type="submit" class="login-btn">Log In</button>
      </form>

      <p class="signup-text">Don’t have an account? <a href="registerform.html">Sign up!</a></p>
    </div>
  </div>

  <script>
  function togglePassword() {
    const passwordInput = document.getElementById("password");
    const eyeIcon = document.getElementById("eye-icon");
    if (passwordInput.type === "password") {
      passwordInput.type = "text";
      eyeIcon.classList.replace("fa-eye", "fa-eye-slash");
    } else {
      passwordInput.type = "password";
      eyeIcon.classList.replace("fa-eye-slash", "fa-eye");
    }
  }
  </script>
</body>
</html>
