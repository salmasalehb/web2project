<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<?php

require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: " . (isEducator() ? 'educator_homepage.php' : 'learnerpage.php'));
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        // البحث عن المستخدم بالبريد فقط بدون تحديد النوع
        $stmt = $pdo->prepare("SELECT * FROM user WHERE emailAddress = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['userType'];
            $_SESSION['first_name'] = $user['firstName'];
            $_SESSION['last_name'] = $user['lastName'];
            $_SESSION['email'] = $user['emailAddress'];
            $_SESSION['photo'] = $user['photoFileName'];

            // التوجيه بناءً على النوع من الداتابيز
            header("Location: " . ($user['userType'] === 'educator' ? 'educator_homepage.php' : 'learnerpage.php'));
            exit();
        } else {
            $error = 'Invalid email or password';
        }
    }
}
?>
<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/ClientSide/html.html to edit this template
-->
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Questify - Login</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f6f9;
      color: #333;
    }
    
    .container {
      width: 90%;
      max-width: 400px;
      margin: 3rem auto;
      background: white;
      padding: 2rem;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    h2 {
      color: #4a6fa5;
      text-align: center;
    }
    label {
      font-weight: bold;
      display: block;
      margin-top: 1rem;
    }
    input, select {
      width: 100%;
      padding: 8px;
      margin-top: 0.5rem;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    button {
      margin-top: 1.5rem;
      width: 100%;
      padding: 0.8rem;
      border: none;
      border-radius: 6px;
      background-color: #4a6fa5;
      color: white;
      font-size: 1rem;
      cursor: pointer;
    }
    button:hover {
      background-color: #3b5883;
    }
    footer {
      text-align: center;
      padding: 1rem;
      background: #4a6fa5;
      color: white;
      margin-top: 2rem;
    }
   header {
      display:flex;
      align-items:center;
      justify-content:center;
      gap:12px;
      padding:15px 0;
      border-bottom:2px solid #4a6fa5;
      margin-bottom:20px;
    }

    header img {
      width:90px;
      height:90px;
      border-radius:12px;       
      object-fit:cover;         
      transition:transform 0.3s ease, box-shadow 0.3s ease;
      box-shadow:0 2px 6px rgba(0,0,0,0.15);
    }

    header img:hover {
      transform:scale(1.1) rotate(-3deg);
      box-shadow:0 4px 12px rgba(0,0,0,0.25);
    }

    header h1 {
       color: #4a6fa5;
      font-size:28px;
      font-weight:700;
    }
    .error { 
        color: red; 
        margin: 10px 0; 
        text-align: center;
        font-weight: bold;
    }
  </style>
</head>
<body>
  <header>
    <img src="images/logo.png" alt="Questify Logo">
    <h1>Questify</h1>
  </header>

  <div class="container">
    <div class="card">
      <h2>Login</h2>
      
      <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST">
        <label>Email</label>
        <input type="email" name="email" placeholder="Enter your email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Login</button>
      </form>
      
      <p style="text-align: center; margin-top: 15px;">
        Don't have an account? <a href="signup.php">Sign up here</a>
      </p>
    </div>
  </div>

  <footer>
    <p>© 2025 Questify. All rights reserved.</p>
  </footer>
</body>
</html>