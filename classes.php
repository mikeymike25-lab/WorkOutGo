<?php
session_start();
require_once 'includes/config.php';

// ✅ FIX: Check if logged in by user_id
$is_logged_in = isset($_SESSION['user_id']);

// Check membership status if logged in
$has_active_membership = false;
if ($is_logged_in) {
  try {
    // ✅ Check the memberships table, not users table
    $stmt = $pdo->prepare("SELECT * FROM memberships WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $membership = $stmt->fetch();
    $has_active_membership = ($membership !== false);
  } catch (PDOException $e) {
    $has_active_membership = false;
  }
}

// ✅ Fetch user's joined classes if logged in
$joinedClassIds = [];
if ($is_logged_in) {
  try {
    $stmt = $pdo->prepare("
      SELECT class_id FROM user_classes 
      WHERE user_id = ? AND status = 'active'
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $joinedClasses = $stmt->fetchAll();
    $joinedClassIds = array_column($joinedClasses, 'class_id');
  } catch (PDOException $e) {
    $joinedClassIds = [];
  }
}

// Fetch user's active membership and class limits for classes page
$membershipPlan = 'None (Free Guest)';
$membershipLimit = 4;
$has_active_membership = false;
$monthClassesCount = 0;
$classesRemaining = 4;

if ($is_logged_in) {
  $userId = $_SESSION['user_id'];
  try {
    $stmtMem = $pdo->prepare("SELECT plan_type FROM memberships WHERE user_id = ? AND status = 'active' AND end_date >= CURDATE() ORDER BY created_at DESC LIMIT 1");
    $stmtMem->execute([$userId]);
    $activeMem = $stmtMem->fetch();

    if ($activeMem) {
        $has_active_membership = true;
        $plan = $activeMem['plan_type'];
        $membershipPlan = $plan . ' Plan';
        if (strcasecmp($plan, 'Basic') === 0) {
            $membershipLimit = 10;
        } elseif (strcasecmp($plan, 'Advance') === 0) {
            $membershipLimit = 20;
        } elseif (strcasecmp($plan, 'Premium') === 0) {
            $membershipLimit = 'Unlimited';
        }
    }

    // Count active classes joined this calendar month
    $stmtMonthClasses = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM user_classes 
        WHERE user_id = ? 
          AND status = 'active' 
          AND YEAR(enrolled_at) = YEAR(NOW()) 
          AND MONTH(enrolled_at) = MONTH(NOW())
    ");
    $stmtMonthClasses->execute([$userId]);
    $monthClassesCount = intval($stmtMonthClasses->fetch()['count'] ?? 0);

    // Calculate remaining classes
    if ($membershipLimit === 'Unlimited') {
        $classesRemaining = 'Unlimited';
    } else {
        $classesRemaining = max(0, $membershipLimit - $monthClassesCount);
    }
  } catch (PDOException $e) {
    // Fail silently
  }
}

// ✅ Fetch all active classes from database with participant counts
try {
  $stmt = $pdo->query("
    SELECT 
      c.*,
      COUNT(DISTINCT uc.user_id) as participant_count
    FROM classes c
    LEFT JOIN user_classes uc ON c.class_id = uc.class_id AND uc.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.class_id
    ORDER BY c.created_at DESC
  ");
  $classes = $stmt->fetchAll();
} catch (PDOException $e) {
  $classes = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Classes - WorkOutGo</title>
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/css/bootstrap.min.css"
    integrity="sha384-GJzZqFGwb1QTTN6wy59ffF1BuGJpLSa9DkKMp0DgiMDm4iYMj70gZWKYbI706tWS"
    crossorigin="anonymous" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="stylesheet" href="Assets/css/Style.css" />
  <link rel="stylesheet" href="Assets/css/classes.css" />
  <style>
    /* ✅ CLASS CARD ENHANCEMENTS */
    .class-card {
      position: relative;
      transition: all 0.3s ease;
    }

    .class-card.class-full {
      opacity: 0.85;
      border: 2px solid rgba(220, 53, 69, 0.3);
      background: linear-gradient(135deg, rgba(30, 30, 30, 0.8), rgba(40, 40, 40, 0.8));
    }


    /* ✅ PARTICIPANT INFO */
    .participant-info {
      background: rgba(50, 209, 79, 0.08);
      border-left: 3px solid #32d14f;
      padding: 10px 12px;
      margin: 12px 0;
      border-radius: 6px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 13px;
    }

    .participant-count {
      color: #32d14f;
      font-weight: 600;
    }

    .max-participants {
      color: #95a5a6;
      font-size: 11px;
    }
  </style>
</head>

<body>
  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-md">
    <a class="navbar-brand" href="index.html">WorkOutGo</a>

    <button
      class="navbar-toggler navbar-dark"
      type="button"
      data-toggle="collapse"
      data-target="#main-navigation">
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
            <a class="nav-link" href="BookTrainer.php">Book Trainer</a>
          <?php else: ?>
            <a class="nav-link" href="LoginPage.php">Book Trainer</a>
          <?php endif; ?>
        </li>
        <li class="nav-item">
          <?php if(isset($_SESSION['user_id'])): ?>
            <a class="nav-link active" href="classes.php">Classes</a>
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

  <!-- Classes Section -->
  <div class="classes-container">
    <div class="container">
      <h1 class="page-title">Available Classes</h1>
      <p class="page-subtitle">
        Join our group fitness classes and train with the community
      </p>

      <?php if ($is_logged_in): ?>
        <!-- User Class Limits Banner -->
        <div class="alert class-limit-banner mb-4 text-center" style="background: #2a2b2a; border: 2px solid rgba(50, 209, 79, 0.3); border-radius: 15px; padding: 15px; color: #fff;">
          <p class="mb-0" style="font-size: 1.1rem; letter-spacing: 0.5px;">
            <i class="fas fa-medal text-success mr-2"></i> Current Plan: <strong><?php echo $membershipPlan; ?></strong> 
            <span class="mx-3 text-muted">|</span> 
            <i class="fas fa-dumbbell text-success mr-2"></i> Monthly Classes: <strong><?php echo $monthClassesCount; ?> / <?php echo $membershipLimit; ?></strong> 
            <span class="mx-3 text-muted">|</span> 
            <i class="fas fa-calendar-alt text-success mr-2"></i> Remaining: <strong><?php echo $classesRemaining; ?></strong> classes left this month
          </p>
        </div>
      <?php endif; ?>

      <!-- Search and Filter Bar -->
      <div class="filter-bar">
        <div class="search-box">
          <input
            type="text"
            id="searchInput"
            placeholder="🔍 Search classes..."
            class="search-input" />
        </div>
        <div class="filter-buttons">
          <button class="filter-btn active" data-category="all">
            All Classes
          </button>
          <button class="filter-btn" data-category="Strength">
            Strength
          </button>
          <button class="filter-btn" data-category="Cardio">Cardio</button>
          <button class="filter-btn" data-category="Yoga">Yoga</button>
          <button class="filter-btn" data-category="HIIT">HIIT</button>
          <button class="filter-btn" data-category="Dance">Dance</button>
          <button class="filter-btn" data-category="Boxing">Boxing</button>
        </div>
      </div>

      <!-- Classes Grid -->
      <div class="row" id="classesGrid">
        <?php if (empty($classes)): ?>
          <div class="col-12 text-center" style="padding: 80px 20px;">
            <i class="fas fa-dumbbell" style="font-size: 5rem; color: rgba(50, 209, 79, 0.3); margin-bottom: 20px;"></i>
            <h3 style="color: #9fb0c9;">No classes available yet</h3>
            <p style="color: #9fb0c9;">Check back soon for exciting new classes!</p>
          </div>
        <?php else: ?>
          <?php foreach ($classes as $class): ?>
            <?php
            $classId = $class['class_id'];
            $currentParticipants = (int)($class['participant_count'] ?? 0);
            $maxParticipants = (int)($class['max_participants'] ?? 20);
            $isFull = $currentParticipants >= $maxParticipants;
            $isUserJoined = in_array($classId, $joinedClassIds);
            ?>
            <div class="col-md-6 col-lg-4 class-item"
              data-category="<?= htmlspecialchars($class['category']) ?>"
              data-name="<?= strtolower(htmlspecialchars($class['name'])) ?>">
              <div class="class-card <?= $isFull ? 'class-full' : '' ?>">

                <div class="class-header">
                  <span class="class-category category-<?= strtolower($class['category']) ?>">
                    <?= htmlspecialchars($class['category']) ?>
                  </span>
                  <span class="class-difficulty"><?= htmlspecialchars($class['level']) ?></span>
                </div>

                <?php if ($class['image']): ?>
                  <div style="width: 100%; height: 200px; overflow: hidden; border-radius: 10px; margin-bottom: 15px;">
                    <img src="<?= htmlspecialchars($class['image']) ?>"
                      alt="<?= htmlspecialchars($class['name']) ?>"
                      style="width: 100%; height: 100%; object-fit: cover;">
                  </div>
                <?php endif; ?>

                <h3 class="class-title"><?= htmlspecialchars($class['name']) ?></h3>
                <p class="class-trainer">👨‍🏫 <?= htmlspecialchars($class['trainer'] ?: 'TBA') ?></p>
                <p class="class-schedule">
                  📅 <?= htmlspecialchars($class['schedule_days']) ?> •
                  ⏰ <?= htmlspecialchars($class['schedule_time']) ?>
                </p>
                <p class="class-description">
                  <?= htmlspecialchars($class['description']) ?>
                </p>
                <div class="class-info">
                  <span>⏱️ <?= htmlspecialchars($class['duration'] ?: '60 min') ?></span>
                  <span>👥 <?= htmlspecialchars($class['max_participants']) ?> spots</span>
                  <span>📍 <?= htmlspecialchars($class['location']) ?></span>
                </div>

                <!-- ✅ PARTICIPANT COUNT DISPLAY -->
                <div class="participant-info">
                  <span class="participant-count">
                    <i class="fas fa-users"></i> <?= $currentParticipants ?> <?= $currentParticipants === 1 ? 'Participant' : 'Participants' ?>
                  </span>
                  <span class="max-participants">(Max: <?= $maxParticipants ?>)</span>
                </div>

                <!-- ✅ JOIN BUTTON (Disabled if full and not joined) -->
                <button
                  class="join-class-btn <?= $isUserJoined ? 'joined' : '' ?>"
                  data-class-id="<?= $class['class_id'] ?>"
                  data-class="<?= htmlspecialchars($class['name']) ?>"
                  data-trainer="<?= htmlspecialchars($class['trainer'] ?: 'TBA') ?>"
                  data-time="<?= htmlspecialchars($class['schedule_days'] . ' - ' . $class['schedule_time']) ?>"
                  data-date="<?= date('Y-m-d', strtotime($class['schedule_date'] ?? 'tomorrow')) ?>"
                  data-location="<?= htmlspecialchars($class['location']) ?>"
                  data-logged-in="<?= $is_logged_in ? 'true' : 'false' ?>"
                  data-has-membership="<?= $has_active_membership ? 'true' : 'false' ?>"
                  <?= $isFull && !$isUserJoined ? 'disabled' : '' ?>
                  <?= $isUserJoined ? 'disabled' : '' ?>>
                  <i class="fas fa-<?= $isUserJoined ? 'check' : 'plus' ?>"></i>
                  <?= $isUserJoined ? 'Joined' : ($isFull ? 'Full' : 'Join Now') ?>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- No Results Message -->
      <div id="noResults" class="no-results" style="display: none">
        <p>😔 No classes found matching your search.</p>
      </div>
    </div>
  </div>

  <!-- Join Confirmation Modal -->
  <div
    class="modal fade"
    id="joinConfirmModal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="joinConfirmModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="joinConfirmModalLabel">
            Confirm Join Class
          </h5>
          <button
            type="button"
            class="close"
            data-dismiss="modal"
            aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <p style="font-size: 16px; margin-bottom: 20px">
            Are you sure you want to join this class?
          </p>
          <div class="class-details-modal">
            <p><strong>Class:</strong> <span id="confirmClassName"></span></p>
            <p><strong>Trainer:</strong> <span id="confirmTrainer"></span></p>
            <p style="margin-bottom: 0">
              <strong>Time:</strong> <span id="confirmTime"></span>
            </p>
          </div>
        </div>
        <div class="modal-footer">
          <button
            type="button"
            class="btn btn-secondary"
            data-dismiss="modal">
            Cancel
          </button>
          <button type="button" class="btn btn-primary" id="confirmJoinBtn">
            Yes, Join Class
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Success Modal -->
  <div
    class="modal fade"
    id="successModal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="successModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content success-modal">
        <div class="modal-body text-center">
          <div class="success-icon">
            <i class="fas fa-check-circle"></i>
          </div>
          <h4>Success!</h4>
          <p>
            You successfully joined <strong id="successClassName"></strong>!
          </p>
          <p class="text-muted">Redirecting to dashboard...</p>
          <button
            type="button"
            class="btn btn-primary mt-3"
            id="goToDashboardBtn">
            Go to Dashboard Now
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="site-footer" role="contentinfo" aria-label="Site footer">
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
          2nd floor, Fitness Zone, Brgy, 008 L. Sumulong Memorial Circle,
          Antipolo City<br />
          <a href="tel:+639457336588">09457336588</a><br />
          <a href="mailto:WorkOutGo@gmail.com">WorkOutGo@gmail.com</a><br />
          <a aria-label="Facebook" href="#" class="social-link">
            <i class="fab fa-facebook-f"></i>
          </a>
          <a aria-label="Twitter/X" href="#" class="social-link">
            <i class="fab fa-x-twitter"></i>
          </a>
          <a aria-label="Instagram" href="#" class="social-link">
            <i class="fab fa-instagram"></i>
          </a>
        </address>
      </div>
    </div>

    <div class="footer-bottom">
      <p>
        &copy; <span id="currentYear"></span> WorkOutGo — All rights reserved.
      </p>
    </div>
  </footer>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script
    src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.6/umd/popper.min.js"
    crossorigin="anonymous"></script>
  <script
    src="https://cdn.jsdelivr.net/npm/bootstrap@4.2.1/dist/js/bootstrap.min.js"
    crossorigin="anonymous"></script>
  <script src="Assets/js/Scripts.js"></script>
  <script src="Assets/js/classes.js"></script>

  <script>
    document.getElementById('currentYear').textContent = new Date().getFullYear();

    // Add click handler for join buttons with login/membership check
    document.querySelectorAll('.join-class-btn').forEach(btn => {
      btn.addEventListener('click', function(e) {
        // ✅ Don't process if button is disabled
        if (this.disabled) {
          e.preventDefault();
          return;
        }

        const isLoggedIn = this.getAttribute('data-logged-in') === 'true';
        const hasMembership = this.getAttribute('data-has-membership') === 'true';

        // Check if user is logged in
        if (!isLoggedIn) {
          e.preventDefault();
          window.location.href = 'LoginPage.php';
          return;
        }

        // Check if user has active membership
        if (!hasMembership) {
          e.preventDefault();
          window.location.href = 'Membership.php';
          return;
        }

        // If both checks pass, allow normal join modal to open
      });
    });
  </script>
</body>

</html>
