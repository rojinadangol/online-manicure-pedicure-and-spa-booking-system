<?php
session_start();
// PHP: Handle registration
$message = "";
$message_type = "error";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register"])) {
  $conn = new mysqli("localhost", "root", "", "summerp");
  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }
  $full_name = trim($_POST["full_name"]);
  $email = trim($_POST["email"]);
  $password = $_POST["password"];
  $confirm_password = $_POST["confirm_password"];
  $phone = trim($_POST["phone"]);
  $gender = $_POST["gender"];
  // Server-side validation
  $errors = [];
  // Validate full name (alphabets only)
  if (!preg_match("/^[a-zA-Z\s]+$/", $full_name)) {
    $errors[] = "Full name must contain only alphabetic characters and spaces.";
  }
  // Validate email
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Please enter a valid email address.";
  }
  // Validate password strength
  if (strlen($password) < 8) {
    $errors[] = "Password must be at least 8 characters long.";
  }
  if (!preg_match("/[A-Z]/", $password)) {
    $errors[] = "Password must contain at least one uppercase letter.";
  }
  if (!preg_match("/[a-z]/", $password)) {
    $errors[] = "Password must contain at least one lowercase letter.";
  }
  if (!preg_match("/[0-9]/", $password)) {
    $errors[] = "Password must contain at least one number.";
  }
  if (!preg_match("/[!@#$%^&*()\-_=+{};:,<.>]/", $password)) {
    $errors[] = "Password must contain at least one special character.";
  }
  // Confirm password match
  if ($password !== $confirm_password) {
    $errors[] = "Passwords do not match!";
  }
  // Validate phone number (digits only, starts with 9, exactly 10 digits)
  if (!preg_match("/^9\d{9}$/", $phone)) {
    $errors[] = "Phone number must contain only digits, start with 9, and be exactly 10 digits long.";
  }
  // Check if email already exists
  $email_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
  $email_check->bind_param("s", $email);
  $email_check->execute();
  $result = $email_check->get_result();
  
  if ($result->num_rows > 0) {
    $errors[] = "Email already exists. Please use a different email.";
  }
  if (empty($errors)) {
    // Hash password and insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, gender, type) VALUES (?, ?, ?, ?, ?, 'user')");
    $stmt->bind_param("sssss", $full_name, $email, $hashed_password, $phone, $gender);
    if ($stmt->execute()) {
      $message = "Registration successful! You can now login.";
      $message_type = "success";
    } else {
      $message = "Error: " . $conn->error;
    }
    $stmt->close();
  } else {
    $message = implode("<br>", $errors);
  }
  $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Book and Beauty Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Georgia', serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      color: #333;
      background-image: url(bg.png);
      background-repeat: no-repeat;
      background-attachment: fixed;
      background-size: cover;
    }
    .container {
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      width: 350px;
      margin: 20px;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.7));
    }
    .header {
      text-align: center;
      margin-bottom: 20px;
    }
    .header h2 {
      color: #8b4b6b;
      margin-bottom: 10px;
      font-size: 24px;
    }
    .form {
      display: flex;
      flex-direction: column;
    }
    input, select {
      margin: 8px 0;
      padding: 10px;
      border-radius: 5px;
      border: 1px solid #ccc;
      font-family: 'Georgia', serif;
    }
    input.error, select.error {
      border-color: #e74c3c;
    }
    .btn {
      margin-top: 10px;
      padding: 12px;
      background: linear-gradient(135deg, #8b4b6b, #b8677a);
      border: none;
      border-radius: 5px;
      color: white;
      font-weight: bold;
      cursor: pointer;
      font-family: 'Georgia', serif;
      transition: all 0.3s ease;
    }
    .btn:hover {
      background: linear-gradient(135deg, #6d3a52, #a05a7a);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(139, 75, 107, 0.3);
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
    .error-text {
      color: #e74c3c;
      font-size: 12px;
      margin-top: 2px;
    }
    .switch-form {
      text-align: center;
      margin-top: 15px;
    }
    .switch-form a {
      color: #8b4b6b;
      text-decoration: none;
      font-weight: bold;
    }
    .switch-form a:hover {
      text-decoration: underline;
    }
    .password-requirements {
      font-size: 12px;
      color: #666;
      margin-top: 5px;
      margin-bottom: 10px;
    }
    .password-requirements ul {
      padding-left: 20px;
      margin-top: 5px;
    }
    .input-hint {
      font-size: 11px;
      color: #666;
      margin-top: 2px;
      margin-bottom: 5px;
    }
    .char-counter {
      font-size: 11px;
      color: #666;
      text-align: right;
      margin-top: 2px;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2>The Skin Room Register</h2>
  </div>
  <!-- Register Form -->
  <form id="registerForm" class="form" method="POST">
    <input type="text" name="full_name" placeholder="Full Name" required />
    <div class="input-hint">Only alphabetic characters allowed</div>
    <div class="error-text" id="fullNameError"></div>
    
    <input type="email" name="email" placeholder="Email" required />
    <div class="error-text" id="emailError"></div>
    
    <input type="password" name="password" placeholder="Password" required />
    <div class="password-requirements">
      Password must contain:
      <ul>
        <li>At least 8 characters</li>
        <li>One uppercase letter</li>
        <li>One lowercase letter</li>
        <li>One number</li>
        <li>One special character</li>
      </ul>
    </div>
    <div class="error-text" id="passwordError"></div>
    
    <input type="password" name="confirm_password" placeholder="Confirm Password" required />
    <div class="error-text" id="confirmPasswordError"></div>
    
    <input type="text" name="phone" placeholder="Phone Number (9xxxxxxxxx)" maxlength="10" required />
    <div class="input-hint">Only digits allowed, must start with 9</div>
    <div class="char-counter" id="phoneCounter">0/10 digits</div>
    <div class="error-text" id="phoneError"></div>
    
    <select name="gender" required>
      <option value="" disabled selected>Gender</option>
      <option value="Male">Male</option>
      <option value="Female">Female</option>
      <option value="Other">Other</option>
    </select>
    <div class="error-text" id="genderError"></div>
    
    <button type="submit" name="register" class="btn">Register</button>
  </form>
  <?php if ($message): ?>
    <div class="message <?= $message_type ?>"><?= $message ?></div>
  <?php endif; ?>
  <div class="switch-form">
    <p>Already have an account? <a href="login.php">Login here</a></p>
  </div>
</div>
<script>
  // Client-side validation for registration form
  const fullNameInput = document.querySelector('input[name="full_name"]');
  const emailInput = document.querySelector('input[name="email"]');
  const passwordInput = document.querySelector('input[name="password"]');
  const confirmPasswordInput = document.querySelector('input[name="confirm_password"]');
  const phoneInput = document.querySelector('input[name="phone"]');
  const phoneCounter = document.getElementById('phoneCounter');
  const genderSelect = document.querySelector('select[name="gender"]');
  
  function showError(input, errorId, message) {
    input.classList.add('error');
    document.getElementById(errorId).textContent = message;
  }
  
  function clearError(input, errorId) {
    input.classList.remove('error');
    document.getElementById(errorId).textContent = '';
  }
  
  function validateFullName() {
    const fullName = fullNameInput.value.trim();
    const nameRegex = /^[a-zA-Z\s]+$/;
    
    if (!nameRegex.test(fullName)) {
      showError(fullNameInput, 'fullNameError', 'Full name must contain only alphabetic characters and spaces.');
      return false;
    }
    clearError(fullNameInput, 'fullNameError');
    return true;
  }
  
  function validateEmail() {
    const email = emailInput.value.trim();
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    if (!emailRegex.test(email)) {
      showError(emailInput, 'emailError', 'Please enter a valid email address.');
      return false;
    }
    clearError(emailInput, 'emailError');
    return true;
  }
  
  function validatePassword() {
    const password = passwordInput.value;
    let isValid = true;
    let errorMessage = "";
    
    if (password.length < 8) {
      isValid = false;
      errorMessage = "Password must be at least 8 characters long.";
    } else if (!/[A-Z]/.test(password)) {
      isValid = false;
      errorMessage = "Password must contain at least one uppercase letter.";
    } else if (!/[a-z]/.test(password)) {
      isValid = false;
      errorMessage = "Password must contain at least one lowercase letter.";
    } else if (!/[0-9]/.test(password)) {
      isValid = false;
      errorMessage = "Password must contain at least one number.";
    } else if (!/[!@#$%^&*()\-_=+{};:,<.>]/.test(password)) {
      isValid = false;
      errorMessage = "Password must contain at least one special character.";
    }
    
    if (!isValid) {
      showError(passwordInput, 'passwordError', errorMessage);
      return false;
    }
    clearError(passwordInput, 'passwordError');
    return true;
  }
  
  function validateConfirmPassword() {
    const password = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;
    
    if (password !== confirmPassword) {
      showError(confirmPasswordInput, 'confirmPasswordError', 'Passwords do not match.');
      return false;
    }
    clearError(confirmPasswordInput, 'confirmPasswordError');
    return true;
  }
  
  function validatePhone() {
    const phone = phoneInput.value.trim();
    const phoneRegex = /^9\d{9}$/;
    
    if (phone.length !== 10) {
      showError(phoneInput, 'phoneError', 'Phone number must be exactly 10 digits long.');
      return false;
    }
    
    if (!phoneRegex.test(phone)) {
      showError(phoneInput, 'phoneError', 'Phone number must start with 9 and contain only digits.');
      return false;
    }
    
    clearError(phoneInput, 'phoneError');
    return true;
  }
  
  function validateGender() {
    const gender = genderSelect.value;
    
    if (!gender) {
      showError(genderSelect, 'genderError', 'Please select a gender.');
      return false;
    }
    clearError(genderSelect, 'genderError');
    return true;
  }
  
  // Input restriction for full name (only alphabetic characters and spaces)
  fullNameInput.addEventListener('input', function() {
    // Remove any non-alphabetic characters (except spaces)
    this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
    validateFullName();
  });
  
  // Input restriction for phone number (only digits, max 10)
  phoneInput.addEventListener('input', function() {
    // Remove any non-digit characters
    this.value = this.value.replace(/\D/g, '');
    
    // Truncate to 10 digits if more are entered
    if (this.value.length > 10) {
      this.value = this.value.substring(0, 10);
    }
    
    // Update character counter
    phoneCounter.textContent = `${this.value.length}/10 digits`;
    
    // Validate if we have exactly 10 digits
    if (this.value.length === 10) {
      validatePhone();
    }
  });
  
  // Add event listeners for real-time validation
  emailInput.addEventListener('input', validateEmail);
  passwordInput.addEventListener('input', validatePassword);
  confirmPasswordInput.addEventListener('input', validateConfirmPassword);
  genderSelect.addEventListener('change', validateGender);
  
  // Form submission validation
  document.getElementById('registerForm').addEventListener('submit', function(event) {
    let isValid = true;
    
    if (!validateFullName()) isValid = false;
    if (!validateEmail()) isValid = false;
    if (!validatePassword()) isValid = false;
    if (!validateConfirmPassword()) isValid = false;
    if (!validatePhone()) isValid = false;
    if (!validateGender()) isValid = false;
    
    if (!isValid) {
      event.preventDefault();
    }
  });
</script>
</body>
</html>