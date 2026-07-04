<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/schedule_helper.php';

// ✅ FIX: Check if logged in by user_id
$is_logged_in = isset($_SESSION['user_id']);

// Check membership status if logged in
$has_active_membership = false;
if ($is_logged_in) {
  try {
    $stmt = $pdo->prepare("SELECT * FROM memberships WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $membership = $stmt->fetch();
    $has_active_membership = ($membership !== false);
  } catch (PDOException $e) {
    $has_active_membership = false;
  }
}

// ✅ AVAILABILITY CHECK FUNCTION - PREVENTS DOUBLE BOOKING
function isTrainerAvailable($pdo, $trainer_id, $booking_date, $booking_time)
{
  try {
    // Convert time to 24-hour format for comparison
    $timeObj = DateTime::createFromFormat('g:i A', $booking_time);
    if (!$timeObj) {
      return false;
    }
    $startTime = $timeObj->format('H:i:s');

    // Session duration is 1 hour
    $endTimeObj = clone $timeObj;
    $endTimeObj->modify('+60 minutes');
    $endTime = $endTimeObj->format('H:i:s');

    // ✅ CHECK FOR CONFLICTS - Query checks if ANY confirmed booking overlaps
    $stmt = $pdo->prepare("
      SELECT COUNT(*) as conflict_count FROM bookings 
      WHERE trainer_id = ? 
        AND booking_date = ? 
        AND status IN ('confirmed', 'pending')
        AND (
          (CAST(booking_time AS TIME) < ? AND ADDTIME(CAST(booking_time AS TIME), '01:00:00') > ?)
          OR (CAST(booking_time AS TIME) = ?)
        )
    ");

    $stmt->execute([
      $trainer_id,
      $booking_date,
      $endTime,        // New session end time
      $startTime,      // New session start time
      $startTime       // Exact time match
    ]);

    $result = $stmt->fetch();
    return $result['conflict_count'] == 0;  // ✅ True if NO conflicts

  } catch (PDOException $e) {
    error_log("Availability check error: " . $e->getMessage());
    return false;
  }
}

// ✅ HANDLE AVAILABILITY CHECK (AJAX REQUEST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'check_availability') {
  header('Content-Type: application/json');

  $trainer_id = $_POST['trainer_id'] ?? null;
  $booking_date = $_POST['booking_date'] ?? null;
  $booking_time = $_POST['booking_time'] ?? null;

  if ($trainer_id && $booking_date && $booking_time) {
    $available = isTrainerAvailable($pdo, $trainer_id, $booking_date, $booking_time);
    echo json_encode([
      'available' => $available,
      'trainer_id' => $trainer_id,
      'booking_date' => $booking_date,
      'booking_time' => $booking_time
    ]);
  } else {
    echo json_encode(['available' => false, 'error' => 'Missing parameters']);
  }
  exit;
}

// ✅ HANDLE GET UNAVAILABLE TIMES (AJAX REQUEST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'get_unavailable_times') {
  header('Content-Type: application/json');

  $trainer_id = $_POST['trainer_id'] ?? null;
  $booking_date = $_POST['booking_date'] ?? null;

  if ($trainer_id && $booking_date) {
    // Standard trainer booking time slots
    $standard_slots = ["6:00 AM", "7:00 AM", "8:00 AM", "9:00 AM", "10:00 AM", "5:00 PM", "6:00 PM", "7:00 PM"];
    $unavailable_times = [];
    
    foreach ($standard_slots as $slot) {
      if (!isTrainerAvailable($pdo, $trainer_id, $booking_date, $slot)) {
        $unavailable_times[] = $slot;
      }
    }
    
    echo json_encode(['success' => true, 'unavailable_times' => $unavailable_times]);
  } else {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
  }
  exit;
}

// Fetch user details if logged in
$user_name = '';
$user_email = '';
if ($is_logged_in) {
  try {
    $stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
      $user_name = $user['full_name'];
      $user_email = $user['email'];
    }
  } catch (PDOException $e) {
    $user_name = '';
    $user_email = '';
  }
}

// ✅ HANDLE BOOKING SUBMISSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_trainer') {
  header('Content-Type: application/json');

  $trainer_id = $_POST['trainer_id'] ?? null;
  $booking_date = $_POST['booking_date'] ?? null;
  $booking_time = $_POST['booking_time'] ?? null;
  $user_id = $_SESSION['user_id'] ?? null;

  // Validate inputs
  if (!$trainer_id || !$booking_date || !$booking_time || !$user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
  }

  // ✅ CHECK FOR USER SCHEDULE CONFLICTS (e.g. classes or other bookings)
  $conflict = checkTrainerBookingConflict($pdo, $user_id, $booking_date, $booking_time);
  if ($conflict) {
    http_response_code(409);
    echo json_encode([
      'success' => false,
      'message' => '❌ Schedule Conflict: ' . $conflict
    ]);
    exit;
  }

  // ✅ FINAL AVAILABILITY CHECK BEFORE BOOKING
  if (!isTrainerAvailable($pdo, $trainer_id, $booking_date, $booking_time)) {
    http_response_code(409);
    echo json_encode([
      'success' => false,
      'message' => '⏰ This time slot is no longer available. Another user just booked it! Please select a different time.',
      'conflict' => true
    ]);
    exit;
  }

  // ✅ Get trainer details with specialization
  try {
    $trainerStmt = $pdo->prepare("SELECT name, specialization FROM trainers WHERE id = ?");
    $trainerStmt->execute([$trainer_id]);
    $trainer = $trainerStmt->fetch();
    $trainer_name = $trainer['name'] ?? 'Unknown';
    $specialization = $trainer['specialization'] ?? 'Training';
  } catch (PDOException $e) {
    $trainer_name = 'Unknown';
    $specialization = 'Training';
  }

  // Get user details
  $db_user_name = $user_name;
  $db_user_email = $user_email;
  $user_name_input = trim($_POST['user_name'] ?? '');
  $user_email_input = trim($_POST['user_email'] ?? '');

  $final_user_name = !empty($user_name_input) ? $user_name_input : $db_user_name;
  $final_user_email = !empty($user_email_input) ? $user_email_input : $db_user_email;

  // Validate that name and email are not empty to satisfy database NOT NULL constraint
  if (empty($final_user_name) || empty($final_user_email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Your name and email address are required to book a session.']);
    exit;
  }

  // ✅ Convert booking_time to 24-hour format (H:i:s) for TIME column insertion
  $timeObj = DateTime::createFromFormat('g:i A', $booking_time);
  if (!$timeObj) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid time slot format. Please select a valid time.']);
    exit;
  }
  $db_booking_time = $timeObj->format('H:i:s');

  // ✅ INSERT BOOKING
  try {
    $stmt = $pdo->prepare("
      INSERT INTO bookings 
      (user_id, trainer_id, trainer_name, specialization, user_name, user_email, booking_date, booking_time, status, location, created_at)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', 'WorkOutGo Gym', NOW())
    ");

    $stmt->execute([
      $user_id,
      $trainer_id,
      $trainer_name,
      $specialization,
      $final_user_name,
      $final_user_email,
      $booking_date,
      $db_booking_time
    ]);

    echo json_encode([
      'success' => true,
      'message' => '✓ Booking confirmed! Redirecting to dashboard...',
      'bookingId' => $pdo->lastInsertId()
    ]);
  } catch (PDOException $e) {
    error_log("Booking error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
      'success' => false,
      'message' => 'Failed to create booking. Please try again.'
    ]);
  }
  exit;
}

// Fetch all active trainers from database
try {
  $stmt = $pdo->query("SELECT * FROM trainers WHERE status = 'active' ORDER BY created_at DESC");
  $trainers = $stmt->fetchAll();
} catch (PDOException $e) {
  $trainers = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Book a Trainer - WorkOutGo</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="Assets/css/Style.css" />
  <link rel="stylesheet" href="Assets/css/book-trainer.css" />
</head>

<body>
  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-md">
    <a class="navbar-brand" href="index.html">WorkOutGo</a>
    <button class="navbar-toggler navbar-dark" type="button" data-toggle="collapse" data-target="#main-navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="main-navigation">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item">
          <a class="nav-link" href="index.html">Home</a>
        </li>
        <li class="nav-item"><a class="nav-link" href="index.html#About">About</a></li>
        <li class="nav-item">
          <a class="nav-link" href="index.html#Contact">Contact</a>
        </li>
        <li class="nav-item">
          <?php if(isset($_SESSION['user_id'])): ?>
            <a class="nav-link" href="dashboard.php">Dashboard</a>
          <?php else: ?>
            <a class="nav-link" href="LoginPage.php">Dashboard</a>
          <?php endif; ?>
        </li>
        <li class="nav-item">
          <?php if(isset($_SESSION['user_id'])): ?>
            <a class="nav-link active" href="BookTrainer.php">Book Trainer</a>
          <?php else: ?>
            <a class="nav-link" href="LoginPage.php">Book Trainer</a>
          <?php endif; ?>
        </li>
        <li class="nav-item">
          <?php if(isset($_SESSION['user_id'])): ?>
            <a class="nav-link" href="classes.php">Classes</a>
          <?php else: ?>
            <a class="nav-link" href="LoginPage.php">Classes</a>
          <?php endif; ?>
        </li>
        <?php if(isset($_SESSION['user_id'])): ?>
          <li class="nav-item"><a class="nav-link" href="Account.php">Account</a></li>
        <?php endif; ?>
      </ul>
      <?php if(isset($_SESSION['user_id'])): ?>
        <a href="logout.php" class="Membership">Logout</a>
      <?php else: ?>
        <a href="Membership.php" class="Membership">Membership</a>
      <?php endif; ?>
    </div>
  </nav>

  <!-- Trainers Section -->
  <div class="trainers-container">
    <div class="container">
      <h1 class="page-title">Our Expert Trainers</h1>
      <p class="page-subtitle">Choose from our certified fitness professionals to reach your goals</p>
      <div class="row">
        <?php if (empty($trainers)): ?>
          <div class="col-12 text-center" style="padding: 80px 20px;">
            <i class="fas fa-user-tie" style="font-size: 5rem; color: rgba(50, 209, 79, 0.3); margin-bottom: 20px;"></i>
            <h3 style="color: #9fb0c9;">No trainers available yet</h3>
            <p style="color: #9fb0c9;">Check back soon for our amazing trainers!</p>
          </div>
        <?php else: ?>
          <?php foreach ($trainers as $trainer): ?>
            <div class="col-md-6 col-lg-4">
              <div class="trainer-card">
                <div class="trainer-image">
                  <?php if ($trainer['image']): ?>
                    <img src="<?= htmlspecialchars($trainer['image']) ?>" alt="<?= htmlspecialchars($trainer['name']) ?>" />
                  <?php else: ?>
                    <div style="width: 100%; height: 300px; display: flex; align-items: center; justify-content: center; background: rgba(50, 209, 79, 0.1);">
                      <i class="fas fa-user" style="font-size: 5rem; color: #32d14f;"></i>
                    </div>
                  <?php endif; ?>
                  <span class="trainer-badge">⭐ 5.0</span>
                </div>
                <div class="trainer-info">
                  <h3 class="trainer-name"><?= htmlspecialchars($trainer['name']) ?></h3>
                  <p class="trainer-specialty"><?= htmlspecialchars($trainer['specialization']) ?></p>
                  <p class="trainer-description"><?= htmlspecialchars($trainer['bio']) ?></p>
                  <div class="trainer-meta">
                    <span>💪 <?= htmlspecialchars($trainer['specialization']) ?></span>
                    <span>⏱️ <?= htmlspecialchars($trainer['experience']) ?></span>
                  </div>
                  <button class="book-btn" data-trainer-id="<?= htmlspecialchars($trainer['id']) ?>" data-trainer="<?= htmlspecialchars($trainer['name']) ?>" data-specialty="<?= htmlspecialchars($trainer['specialization']) ?>" data-logged-in="<?= $is_logged_in ? 'true' : 'false' ?>" data-has-membership="<?= $has_active_membership ? 'true' : 'false' ?>">
                    Book Now
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Booking Modal -->
  <div class="modal-overlay" id="bookingModal">
    <div class="modal-content">
      <button class="modal-close" id="closeModal">&times;</button>
      <h2 class="modal-title">Book Your Session</h2>
      <div id="bookingError"></div>
      <form id="bookingForm">
        <input type="hidden" id="trainerId" name="trainer_id" />
        <div class="form-group">
          <label>Trainer</label>
          <input type="text" id="trainerName" class="form-control" readonly />
        </div>
        <div class="form-group">
          <label>Your Name *</label>
          <input type="text" id="userName" name="user_name" class="form-control" placeholder="Enter your full name" required />
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input type="email" id="userEmail" name="user_email" class="form-control" placeholder="your@email.com" required />
        </div>
        <div class="form-group">
          <label>Preferred Date *</label>
          <div class="date-time-group">
            <i class="fa-solid fa-calendar-days"></i>
            <input type="date" id="bookingDate" name="booking_date" class="form-control" required />
          </div>
        </div>
        <div class="form-group">
          <label>Preferred Time *</label>
          <div class="date-time-group">
            <i class="fa-solid fa-clock"></i>
            <select id="bookingTime" name="booking_time" class="form-control" required>
              <option value="">Select a time</option>
              <option value="6:00 AM">6:00 AM</option>
              <option value="7:00 AM">7:00 AM</option>
              <option value="8:00 AM">8:00 AM</option>
              <option value="9:00 AM">9:00 AM</option>
              <option value="10:00 AM">10:00 AM</option>
              <option value="5:00 PM">5:00 PM</option>
              <option value="6:00 PM">6:00 PM</option>
              <option value="7:00 PM">7:00 PM</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Message (Optional)</label>
          <textarea id="userMessage" name="message" class="form-control" rows="3" placeholder="Tell us about your fitness goals..."></textarea>
        </div>
        <div class="modal-actions">
          <button type="button" class="cancel-btn" id="cancelBtn">Cancel</button>
          <button type="submit" class="submit-btn" id="submitBtn">Confirm Booking</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ✅ Success Modal (Themed) -->
  <div class="modal fade" id="successModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content" style="background: linear-gradient(135deg, #1d1d1d 0%, #2a2a2a 100%); border: 2px solid #32d14f; border-radius: 15px;">
        <div class="modal-header" style="border-bottom: 2px solid #32d14f; background: rgba(50, 209, 79, 0.1);">
          <h5 class="modal-title" style="color: #32d14f; font-weight: bold;">
            <i class="fas fa-check-circle"></i> Booking Confirmed!
          </h5>
        </div>
        <div class="modal-body" style="text-align: center; padding: 2rem;">
          <div style="font-size: 60px; margin-bottom: 20px;">
            <i class="fas fa-check-circle" style="color: #32d14f; animation: pulse 0.6s infinite;"></i>
          </div>
          <h4 style="color: #fff; margin-bottom: 10px;">Your Session is Booked!</h4>
          <p style="color: #b0b8c1; margin-bottom: 5px;">Your training session has been successfully confirmed.</p>
          <p style="color: #95a5a6; font-size: 14px;">Redirecting to dashboard in <span id="redirectCounter" style="font-weight: bold; color: #32d14f;">3</span> seconds...</p>
        </div>
        <div class="modal-footer" style="border-top: 2px solid #32d14f; background: rgba(50, 209, 79, 0.05);">
          <button type="button" class="btn" style="background: #32d14f; color: #1d1d1d; font-weight: bold;" onclick="window.location.href='dashboard.php'">
            <i class="fas fa-arrow-right"></i> Go to Dashboard
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- ✅ Pulse Animation CSS -->
  <style>
    @keyframes pulse {

      0%,
      100% {
        opacity: 1;
        transform: scale(1);
      }

      50% {
        opacity: 0.8;
        transform: scale(1.05);
      }
    }
  </style>

  <!-- Footer -->
  <footer class="site-footer" role="contentinfo" aria-label="Site footer">
    <div class="footer-inner">
      <div class="footer-col">
        <div class="Brand">
          <img src="Assets/Images/Compony Logo.png" alt="" height="80" />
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
          2nd floor, Fitness Zone, Brgy, 008 L. Sumulong Memorial Circle, Antipolo City<br />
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
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js"></script>

  <script src="Assets/js/Scripts.js"></script>
  <script>
    document.getElementById('currentYear').textContent = new Date().getFullYear();

    const modal = document.getElementById('bookingModal');
    const closeModalBtn = document.getElementById('closeModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const bookingForm = document.getElementById('bookingForm');
    const bookingError = document.getElementById('bookingError');
    const submitBtn = document.getElementById('submitBtn');

    function closeModal() {
      modal.style.display = 'none';
      bookingError.innerHTML = '';
    }

    closeModalBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    window.addEventListener('click', function(event) {
      if (event.target === modal) {
        closeModal();
      }
    });

    document.querySelectorAll('.book-btn').forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        const isLoggedIn = this.getAttribute('data-logged-in') === 'true';
        const hasMembership = this.getAttribute('data-has-membership') === 'true';
        const trainerId = this.getAttribute('data-trainer-id');
        const trainerName = this.getAttribute('data-trainer');

        if (!isLoggedIn) {
          window.location.href = 'LoginPage.php';
          return;
        }
        if (!hasMembership) {
          window.location.href = 'Membership.php';
          return;
        }

        document.getElementById('trainerId').value = trainerId;
        document.getElementById('trainerName').value = trainerName;
        <?php if ($is_logged_in): ?>
          document.getElementById('userName').value = '<?= htmlspecialchars($user_name) ?>';
          document.getElementById('userEmail').value = '<?= htmlspecialchars($user_email) ?>';
        <?php endif; ?>
        document.getElementById('bookingDate').value = '';
        document.getElementById('bookingTime').value = '';
        updateTimeSlots();
        modal.style.display = 'flex';
      });
    });

    // Set minimum date to today
    const todayStr = new Date().toISOString().split('T')[0];
    document.getElementById('bookingDate').min = todayStr;

    // ✅ REAL-TIME AVAILABILITY CHECK & TIME SLOT FILTERING
    document.getElementById('bookingDate').addEventListener('change', function() {
      updateTimeSlots();
      checkAvailability();
    });
    document.getElementById('bookingTime').addEventListener('change', checkAvailability);

    function updateTimeSlots() {
      const trainerId = document.getElementById('trainerId').value;
      const bookingDate = document.getElementById('bookingDate').value;
      const selectTime = document.getElementById('bookingTime');

      if (!trainerId || !bookingDate) {
        // Reset all options to enabled
        Array.from(selectTime.options).forEach(opt => {
          opt.disabled = false;
          if (opt.value) {
            opt.textContent = opt.value;
          }
        });
        return;
      }

      const formData = new FormData();
      formData.append('trainer_id', trainerId);
      formData.append('booking_date', bookingDate);

      fetch('BookTrainer.php?action=get_unavailable_times', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            const unavailable = data.unavailable_times || [];
            
            Array.from(selectTime.options).forEach(opt => {
              if (!opt.value) return; // Skip "Select a time" placeholder
              
              if (unavailable.includes(opt.value)) {
                opt.disabled = true;
                opt.textContent = `${opt.value} (Booked)`;
                // Clear selection if it matches the booked slot
                if (selectTime.value === opt.value) {
                  selectTime.value = '';
                }
              } else {
                opt.disabled = false;
                opt.textContent = opt.value;
              }
            });
          }
        })
        .catch(error => {
          console.error('Error fetching unavailable times:', error);
        });
    }

    function checkAvailability() {
      const trainerId = document.getElementById('trainerId').value;
      const bookingDate = document.getElementById('bookingDate').value;
      const bookingTime = document.getElementById('bookingTime').value;

      if (!trainerId || !bookingDate || !bookingTime) {
        bookingError.innerHTML = '';
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        return;
      }

      const formData = new FormData();
      formData.append('trainer_id', trainerId);
      formData.append('booking_date', bookingDate);
      formData.append('booking_time', bookingTime);

      fetch('BookTrainer.php?action=check_availability', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.available) {
            bookingError.innerHTML = '<div class="alert alert-success alert-dismissible fade show" style="background: rgba(50, 209, 79, 0.1); border: 1px solid #32d14f; color: #32d14f;"><i class="fas fa-check-circle"></i> ✅ This time slot is available!</div>';
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
          } else {
            bookingError.innerHTML = '<div class="alert alert-warning alert-dismissible fade show" style="background: rgba(255, 193, 7, 0.1); border: 1px solid #ffc107; color: #ffc107;"><i class="fas fa-exclamation-triangle"></i> ⏰ This time slot is already booked! Please select another time.</div>';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
          }
        })
        .catch(error => {
          console.error('Availability check error:', error);
          bookingError.innerHTML = '<div class="alert alert-danger" style="background: rgba(220, 53, 69, 0.1); border: 1px solid #dc3545; color: #dc3545;">Error checking availability</div>';
        });
    }

    // ✅ FORM SUBMISSION
    bookingForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action', 'book_trainer');

      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

      fetch('BookTrainer.php', {
          method: 'POST',
          body: formData
        })
        .then(response => {
          if (response.ok) {
            return response.json();
          } else if (response.status === 409) {
            return response.json().then(data => {
              throw {
                status: 409,
                message: data.message
              };
            });
          } else {
            return response.json().then(data => {
              throw {
                status: response.status,
                message: data.message
              };
            });
          }
        })
        .then(data => {
          if (data.success) {
            closeModal();
            const successModal = new bootstrap.Modal(document.getElementById('successModal'), {
              backdrop: 'static',
              keyboard: false
            });
            successModal.show();

            let counter = 3;
            const interval = setInterval(() => {
              counter--;
              document.getElementById('redirectCounter').textContent = counter;
              if (counter === 0) {
                clearInterval(interval);
                window.location.href = 'dashboard.php';
              }
            }, 1000);
          }
        })
        .catch(error => {
          submitBtn.disabled = false;
          submitBtn.innerHTML = 'Confirm Booking';

          if (error.status === 409) {
            bookingError.innerHTML = `<div class="alert alert-warning alert-dismissible fade show" style="background: rgba(255, 193, 7, 0.1); border: 1px solid #ffc107; color: #ffc107;"><i class="fas fa-exclamation-triangle"></i> ${error.message}<button type="button" class="close" data-dismiss="alert" style="color: #ffc107;"><span>&times;</span></button></div>`;
          } else {
            bookingError.innerHTML = `<div class="alert alert-danger alert-dismissible fade show" style="background: rgba(220, 53, 69, 0.1); border: 1px solid #dc3545; color: #dc3545;"><i class="fas fa-times-circle"></i> Error: ${error.message || 'Booking failed'}<button type="button" class="close" data-dismiss="alert" style="color: #dc3545;"><span>&times;</span></button></div>`;
          }
        });
    });
  </script>
</body>

</html>
