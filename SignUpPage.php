<?php
// Include database connection
include 'includes/db_connection.php';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $fullName = $_POST['full_name'];
  $birthDate = $_POST['birth_date'];
  $email = $_POST['email'];
  $password = $_POST['password'];
  $confirmPassword = $_POST['confirm_password'];

  // Age validation
  $today = new DateTime();
  $birth = new DateTime($birthDate);
  $age = $today->diff($birth)->y;

  if ($age < 14) {
    $error = "You must be at least 14 years old to sign up.";
  } elseif ($password !== $confirmPassword) {
    $error = "Passwords do not match!";
  } else {
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert data into users table
    $sql = "INSERT INTO users (full_name, birth_date, email, password) 
                VALUES ('$fullName', '$birthDate', '$email', '$hashed_password')";

    if ($conn->query($sql) === TRUE) {
      header('Location: LoginPage.php?signup=success');
      exit();
    } else {
      $error = "Error: " . $conn->error;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Fitness Zone PH - Sign Up</title>

  <!-- Bootstrap 4.2 CSS -->
  <link
    rel="stylesheet"
    href="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/css/bootstrap.min.css" />
  <link rel="stylesheet" href="Assets/css/Style.css" />
  <link rel="stylesheet" href="Assets/css/SignUpPage.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>

<body>
  <div class="background-overlay"></div>

  <!-- Navigation -->
  <nav class="navbar navbar-expand-md">
    <a class="navbar-brand" href="index.php">WorkOutGo</a>
    <button
      class="navbar-toggler navbar-dark"
      type="button"
      data-toggle="collapse"
      data-target="#main-navigation">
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
      <a href="Membership.php" class="Membership">Membership</a>
    </div>
  </nav>

  <!-- Sign Up Form -->
  <div class="container">
    <div class="signup-card">
      <div class="login-card">
        <div class="user-icon">
          <svg viewBox="0 0 50 50" width="50" height="50">
            <circle cx="25" cy="25" r="24" fill="none" stroke="#fff" stroke-width="2" />
            <circle cx="25" cy="20" r="8" fill="#fff" />
            <path d="M 10 45 Q 10 35 25 35 Q 40 35 40 45" fill="#fff" />
          </svg>
        </div>

        <h1>SIGN UP</h1>

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger text-center"><?php echo $error; ?></div>
        <?php endif; ?>

        <div id="messageBox" class="alert" style="display: none;"></div>
        <form method="POST" action="" id="signupForm" novalidate>
          <!-- Full Name -->
          <div class="input-group">
            <input type="text" name="full_name" placeholder="Full Name..." class="form-control" required />
          </div>

          <!-- Birthdate -->
          <div class="input-group">
            <input type="date" name="birth_date" class="form-control" required />
          </div>

          <!-- Email -->
          <div class="input-group">
            <input type="email" name="email" placeholder="Email..." class="form-control" required />
          </div>

          <!-- Password -->
          <div class="input-group">
            <input type="password" name="password" placeholder="Password..." class="form-control" required />
          </div>

          <!-- Confirm Password -->
          <div class="input-group">
            <input type="password" name="confirm_password" placeholder="Confirm Password..." class="form-control" required />
          </div>

          <button type="submit" class="signup-btn btn btn-success btn-block mt-3">Sign Up</button>
        </form>

        <div class="login-section mt-3">
          <p>
            Already have an account?
            <a href="LoginPage.php">Login</a>
          </p>
        </div>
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

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.6/umd/popper.min.js"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.2.1/js/bootstrap.min.js"></script>
  <script src="Assets/js/Scripts.js"></script>
</body>

</html>