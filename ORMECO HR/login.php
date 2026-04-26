<?php
session_start();

$error_message = '';

// Check if there is an error message in the session and clear it
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Get old input for sticky username
$old_username = $_SESSION['old_username'] ?? '';
unset($_SESSION['old_username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Employee Login</title>

  <style>
    :root {
      --green: #2ecc71;
      --dark-green: #27ae60;
      --white: #ffffff;
      --light-gray: #f4f6f7;
      --dark-gray: #2c3e50;
      --text-color: #34495e;
      --red: #e74c3c;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: linear-gradient(to bottom right, var(--green), var(--dark-green));
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
      color: var(--text-color);
      animation: fadeIn 0.8s ease forwards;
    }

    .wrapper {
      display: flex;
      background-color: var(--white);
      border-radius: 20px;
      width: 100%;
      max-width: 1000px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      flex-wrap: wrap;
      opacity: 0;
      transform: translateY(40px);
      animation: slideUp 0.8s ease 0.3s forwards;
    }

    .left-section, .right-section {
      flex: 1 1 50%;
      padding: 50px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
    }

    .logo-circle {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background: var(--white);
      margin-bottom: 20px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
      border: 4px solid var(--white);
    }

    .logo-circle img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .description {
      font-size: 20px;
      text-align: center;
      color: var(--dark-gray);
      animation: fadeIn 1s ease 0.6s forwards;
      opacity: 1; /* FIXED */
    }

    .form-container {
      width: 100%;
      max-width: 400px;
      position: relative;
      animation: fadeIn 1s ease 0.8s forwards;
      opacity: 1; /* FIXED */
    }

    .profile-circle {
      width: 100px;
      height: 100px;
      background: linear-gradient(135deg, var(--green), var(--dark-green));
      border-radius: 50%;
      margin: 0 auto 20px auto;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      font-weight: bold;
      color: white;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
      border: 4px solid white;
      animation: zoomIn 0.6s ease 1s forwards;
      opacity: 1; /* FIXED */
      transform: scale(1);
    }

    .input-field {
      background-color: var(--light-gray);
      border: 2px solid transparent;
      color: var(--text-color);
      border-radius: 10px;
      padding: 14px 16px;
      font-size: 15px;
      width: 100%;
      margin-bottom: 18px;
      transition: 0.3s ease;
    }

    .input-field:focus {
      border-color: var(--green);
      background-color: #ecfdf5;
      outline: none;
      transform: scale(1.02);
    }

    .login-button {
      background: linear-gradient(to right, var(--green), var(--dark-green));
      color: var(--white);
      border: none;
      padding: 14px;
      font-size: 16px;
      width: 100%;
      border-radius: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s ease;
      margin-top: 10px;
      box-shadow: 0 4px 10px rgba(39, 174, 96, 0.3);
    }

    .login-button:hover {
      background: linear-gradient(to right, #1e8449, #145a32);
      transform: scale(1.05);
    }

    .error-message {
      color: var(--red);
      font-size: 14px;
      margin: 12px 0;
      font-weight: 600;
      text-align: center;
      width: 100%;
      display: block;
    }

    .password-container {
      position: relative;
      width: 100%;
    }

    .toggle-password {
      position: absolute;
      top: 50%;
      right: 16px;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 18px;
      user-select: none;
    }

    /* ✅ FIXED LINKS (THIS WAS YOUR ISSUE) */
    .form-links {
      text-align: center;
      margin-top: 20px;
      font-size: 14px;
    }

    .form-links a {
      display: block;
      color: var(--green);
      text-decoration: none;
      margin-bottom: 10px;
      opacity: 1; /* FIXED (was 0) */
    }

    .form-links a:hover {
      text-decoration: underline;
    }

    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    @keyframes zoomIn { to { transform: scale(1); opacity: 1; } }
  </style>
</head>

<body>

<div class="wrapper">

  <!-- LEFT -->
  <div class="left-section">
    <div class="logo-circle">
      <img src="ORMECO.png" alt="Company Logo">
    </div>
    <div class="description">Welcome Manggagawang Dagitab!</div>
  </div>

  <!-- RIGHT -->
  <div class="right-section">
    <div class="form-container">

      <div class="profile-circle">LOGIN</div>

      <form action="login_process.php" method="POST" id="loginForm">

        <input type="text" name="username" placeholder="Username"
               class="input-field" required
               value="<?php echo htmlspecialchars($old_username); ?>" />

        <div class="password-container">
          <input type="password" name="password" id="password"
                 placeholder="Password" class="input-field" required />
          <span class="toggle-password" onclick="togglePassword()"></span>
        </div>

        <?php if ($error_message): ?>
          <div class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
          </div>
        <?php endif; ?>

        <button type="submit" class="login-button">Login</button>
      </form>

      <!-- ✅ BACK BUTTON ADDED HERE -->
      <div class="form-links">
        
        <a href="forget_password.php">Forgot Password?</a>
       
        <a href="index.php">← Back to Home Page</a>
      </div>

    </div>
  </div>

</div>

<script>
function togglePassword() {
  const input = document.getElementById("password");
  input.type = input.type === "password" ? "text" : "password";
}
</script>

</body>
</html>