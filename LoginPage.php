<?php
session_start();
require_once 'includes/config.php'; // Include your database connection

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);

  // Validate input
  if (!empty($email) && !empty($password)) {
    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, full_name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
      $stmt->bind_result($user_id, $full_name, $hashed_password);
      $stmt->fetch();

      if (password_verify($password, $hashed_password)) {
        // Login successful, set session
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $full_name;
        $_SESSION['user_email'] = $email;
        $_SESSION['logged_in'] = true;
        header("Location: dashboard.php");
        exit();
      } else {
        $message = "Incorrect password.";
      }
    } else {
      $message = "Email not found.";
    }

    $stmt->close();
  } else {
    $message = "Please enter both email and password.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WorkOutGo - Login</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/css/bootstrap.min.css" />
  <link rel="stylesheet" href="Assets/css/LoginPage.css" />
  <link rel="stylesheet" href="Assets/css/Style.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
  <div class="background-overlay"></div>

  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-md">
    <a class="navbar-brand" href="#">WorkOutGo</a>
    <button class="navbar-toggler navbar-dark" type="button" data-toggle="collapse" data-target="#main-navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="main-navigation">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="index.php#carouselExampleIndicators">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#About">About</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php#Contact">Contact</a></li>
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="BookTrainer.php">Book Trainer</a></li>
        <li class="nav-item"><a class="nav-link" href="classes.php">Classes</a></li>
      </ul>
      <a href="membership.php" class="Membership">Membership</a>
    </div>
  </nav>

  <div class="container">
    <div class="login-card">
      <div class="user-icon">
        <svg viewBox="0 0 50 50" width="50" height="50">
          <circle cx="25" cy="25" r="24" fill="none" stroke="#fff" stroke-width="2" />
          <circle cx="25" cy="20" r="8" fill="#fff" />
          <path d="M 10 45 Q 10 35 25 35 Q 40 35 40 45" fill="#fff" />
        </svg>
      </div>

      <h1>LOGIN</h1>

      <!-- Login Form -->
      <div id="loginMessageBox" class="alert" style="display: none;"></div>
      <?php if ($message) echo '<div class="alert alert-danger">' . $message . '</div>'; ?>
      <form id="loginForm" method="post" novalidate>
        <div class="input-group">
          <span class="input-icon">
            <i class="fas fa-envelope"></i>
          </span>
          <input type="email" name="email" id="email" placeholder="Email..." required />
        </div>

        <div class="input-group">
          <span class="input-icon">
            <i class="fas fa-lock"></i>
          </span>
          <input type="password" name="password" id="password" placeholder="Password..." required />
          <span class="toggle-password" id="togglePassword">
            <i class="fas fa-eye"></i>
          </span>
        </div>

        <button type="submit" id="LoginBtn" class="login-btn">Login</button>

        <div class="forgot-password">
          <a href="#" id="forgotPasswordLink">Forgot Password?</a>
        </div>
      </form>

      <div class="signup-section">
        <p>Don't have an account? <a href="SignUpPage.php" id="signupLink">Sign up</a></p>
      </div>
    </div>
  </div>


  <!-- Footer -->
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-col">
        <div class="Brand">
          <img src="Assets/Images/Compony Logo.png" alt="WorkOutGo Logo" height="80" />
          <p>WorkOutGo</p>
        </div>
      </div>

      <div class="footer-col">
        <h3>Quick Links</h3>
        <ul>
          <li><a href="index.html">Home</a></li>
          <li><a href="index.html#About">About</a></li>
          <li><a href="index.html#Contact">Contact</a></li>
          <li><a href="Membership.php">Membership</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Services</h3>
        <ul>
          <li><a href="BookTrainer.php">Personal Training</a></li>
          <li><a href="classes.php">Group Classes</a></li>
          <li><a href="classes.php">Nutrition Plans</a></li>
          <li><a href="BookTrainer.php">Fitness Assessment</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h3>Contact</h3>
        <address>
          2nd floor, Fitness Zone, Brgy 008, L. Sumulong Memorial Circle, Antipolo City<br />
          <a href="tel:+639457336588">09457336588</a><br />
          <a href="mailto:WorkOutGo@gmail.com">WorkOutGo@gmail.com</a><br />
          <a aria-label="Facebook" href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
          <a aria-label="Twitter/X" href="#" class="social-link"><i class="fab fa-x-twitter"></i></a>
          <a aria-label="Instagram" href="#" class="social-link"><i class="fab fa-instagram"></i></a>
        </address>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <span id="currentYear"></span> WorkOutGo — All rights reserved.</p>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.6/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/js/bootstrap.min.js"></script>
  <script src="Assets/js/Scripts.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.get('signup') === 'success') {
        setTimeout(() => {
          if (typeof window.customAlert === 'function') {
            window.customAlert('Sign-up successful! You can now log in.', 'success');
          } else {
            alert('Sign-up successful! You can now log in.');
          }
          // Remove parameter from URL without reloading
          window.history.replaceState({}, document.title, window.location.pathname);
        }, 100);
      }
    });
  </script>
</body>

</html>