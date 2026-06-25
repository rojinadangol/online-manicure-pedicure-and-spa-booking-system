<?php
session_start();
// PHP: Handle login
$message = "";
$message_type = "error";

if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login"])) {
  $conn = new mysqli("localhost", "root", "", "summerp");
  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }

  $email = trim($_POST["login_email"]);
  $password = $_POST["login_password"];

  $stmt = $conn->prepare("SELECT id, password, type FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    if (password_verify($password, $user['password'])) {
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['user_type'] = $user['type'];
      
      // Redirect based on user type using if-else
      if ($user['type'] === 'admin') {
        header("Location:admin/adminpanel.php");
        exit();
      } else if ($user['type'] === 'user') {
        header("Location:user/userdashboard.php");
        exit();
      } else {
        // Handle any other user types or default redirect
        header("Location: user_dashboard.php");
        exit();
      }
    } else {
      $message = "Invalid email or password!";
      $message_type = "error";
    }
  } else {
    $message = "Invalid email or password!";
    $message_type = "error";
  }

  $stmt->close();
  $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Book nad Beauty Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
     background-image: url(bg.png);
   background-repeat: no-repeat;
   background-attachment: fixed;
   background-size: cover;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      color: #333;
    }
    .container {
      background:transparent;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      width: 350px;
      margin: 20px;
      opacity:70%;
    }
    .header {
      text-align: center;
      margin-bottom: 20px;
    }
    .header h2 {
      color:rgb(0, 0, 0);
      margin-bottom: 10px;
    }
    .form {
      display: flex;
      flex-direction: column;
    }
    input {
      margin: 8px 0;
      padding: 10px;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    .btn {
      margin-top: 10px;
      padding: 12px;
      background:rgb(238, 109, 195);
      border: none;
      border-radius: 5px;
      color: white;
      font-weight: bold;
      cursor: pointer;
    }
    .btn:hover {
    background:rgb(250, 160, 212),rgb(188, 59, 228);
    }
    .message {
      margin-top: 10px;
      text-align: center;
      font-weight: bold;
      padding: 10px;
      border-radius: 5px;
    }
    .message.success {
      color: #27ae60;
      background: #d5f4e6;
      border: 1px solid #27ae60;
    }
    .message.error {
      color: #e74c3c;
      background: #fadbd8;
      border: 1px solid #e74c3c;
    }
    .switch-form {
      text-align: center;
      margin-top: 15px;
    }
    .switch-form a {
      color:rgb(0, 0, 0);
      text-decoration: none;
    }
    .switch-form a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>

<div class="container">
  <div class="header">
    <h2>The Skin Room Login</h2>
  </div>

  <!-- Login Form -->
  <form class="form" method="POST">
    <input type="email" name="login_email" placeholder="Email" required />
    <input type="password" name="login_password" placeholder="Password" required />
    <button type="submit" name="login" class="btn">Login</button>
  </form>

  <?php if ($message): ?>
    <div class="message <?= $message_type ?>"><?= $message ?></div>
  <?php endif; ?>

  <div class="switch-form">
    <p>Don't have an account? <a href="register.php">Register here</a></p>
  </div>
</div>

</body>
</html>