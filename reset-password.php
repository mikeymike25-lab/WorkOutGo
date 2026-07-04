<?php
session_start();
require_once 'includes/config.php';

$token = $_GET['token'] ?? '';
$error = null;
$user = null;

if (empty($token)) {
    $error = "No reset token provided.";
} else {
    try {
        // Check if token exists and is not expired
        $stmt = $pdo->prepare("
            SELECT id, full_name, email, reset_token, reset_token_expires
            FROM users 
            WHERE reset_token = ?
        ");
        $stmt->execute([$token]);
        $userData = $stmt->fetch();

        if (!$userData) {
            $error = "Invalid token.";
        } else {
            // Check expiry
            $expiry = new DateTime($userData['reset_token_expires']);
            $now = new DateTime();

            if ($now > $expiry) {
                $error = "Reset link has expired.";
            } else {
                $user = $userData; // Token is valid!
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - WorkOutGo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1c1c 0%, #2d3131 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .reset-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            max-width: 450px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            color: #32d14f;
            font-size: 2rem;
            font-weight: 700;
        }

        .logo p {
            color: rgba(255, 255, 255, 0.7);
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #fff;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            background: #1a1c1c;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            color: #ffffff;
            font-size: 14px;
            transition: all 0.3s;
        }

        input[type="password"]:focus {
            outline: none;
            border-color: #32d14f;
            box-shadow: 0 0 0 3px rgba(50, 209, 79, 0.15);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(90deg, #32d14f, #019532);
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(50, 209, 79, 0.4);
        }

        /* ✅ Back Button Styling */
        .btn-back {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: #ffffff;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .btn-back svg {
            width: 16px;
            height: 16px;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: rgba(50, 209, 79, 0.15);
            border: 1px solid rgba(50, 209, 79, 0.3);
            color: #32d14f;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }

        .alert-error a {
            color: #ef4444;
            text-decoration: underline;
            font-weight: 600;
        }

        .password-strength {
            margin-top: 8px;
            font-size: 0.85rem;
        }

        .strength-weak {
            color: #ef4444;
        }

        .strength-medium {
            color: #f59e0b;
        }

        .strength-strong {
            color: #32d14f;
        }
    </style>
</head>

<body>
    <div class="reset-container">
        <div class="logo">
            <h1>🔐 WorkOutGo</h1>
            <p>Create New Password</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
                <br><br>
                <a href="forgot-password.php">Request a new reset link</a>
            </div>

            <!-- ✅ Back Button for Error State -->
            <a href="forgot-password.php" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Request New Reset Link
            </a>

        <?php else: ?>
            <div class="alert alert-success" id="successAlert" style="display: none;"></div>
            <div class="alert alert-error" id="errorAlert" style="display: none;"></div>

            <form id="resetPasswordForm">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password"
                        placeholder="Enter new password" required>
                    <div class="password-strength" id="strength"></div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                        placeholder="Confirm new password" required>
                </div>

                <button type="submit" class="btn-submit">Reset Password</button>
            </form>

            <!-- ✅ Back Button for Form State -->
            <a href="LoginPage.php" class="btn-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                Back to Login
            </a>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Password strength checker
        $('#password').on('input', function() {
            const password = $(this).val();
            const strengthDiv = $('#strength');

            if (password.length === 0) {
                strengthDiv.text('');
                return;
            }

            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;

            if (strength <= 1) {
                strengthDiv.html('<span class="strength-weak">Weak password</span>');
            } else if (strength === 2 || strength === 3) {
                strengthDiv.html('<span class="strength-medium">Medium strength</span>');
            } else {
                strengthDiv.html('<span class="strength-strong">Strong password</span>');
            }
        });

        // Form submission
        $('#resetPasswordForm').on('submit', function(e) {
            e.preventDefault();

            const password = $('#password').val();
            const confirmPassword = $('#confirm_password').val();
            const submitBtn = $('.btn-submit');

            // Hide alerts
            $('.alert').hide();

            // Validation
            if (password.length < 8) {
                $('#errorAlert').text('Password must be at least 8 characters long').show();
                return;
            }

            if (password !== confirmPassword) {
                $('#errorAlert').text('Passwords do not match').show();
                return;
            }

            // Disable button
            submitBtn.prop('disabled', true).text('Resetting...');

            $.ajax({
                url: 'actions/process-reset.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#successAlert').text(response.message).show();
                        $('#resetPasswordForm').hide();
                        $('.btn-back').html(
                            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>' +
                            'Go to Login'
                        ).attr('href', 'LoginPage.php');

                        // Redirect to login after 2 seconds
                        setTimeout(function() {
                            window.location.href = 'LoginPage.php';
                        }, 2000);
                    } else {
                        $('#errorAlert').text(response.message).show();
                    }
                },
                error: function() {
                    $('#errorAlert').text('An error occurred. Please try again.').show();
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('Reset Password');
                }
            });
        });
    </script>
</body>

</html>