<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - WorkOutGo</title>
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

        input[type="email"] {
            width: 100%;
            padding: 12px 16px;
            background: #1a1c1c;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            color: #ffffff;
            font-size: 14px;
            transition: all 0.3s;
        }

        input[type="email"]:focus {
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

        /* ✅ Enhanced Back Button Styling */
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

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #32d14f;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .back-link a:hover {
            color: #28b843;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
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
    </style>
</head>

<body>
    <div class="reset-container">
        <div class="logo">
            <h1>🔐 WorkOutGo</h1>
            <p>Reset Your Password</p>
        </div>

        <div class="alert alert-success" id="successAlert"></div>
        <div class="alert alert-error" id="errorAlert"></div>

        <form id="forgotPasswordForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                    placeholder="Enter your registered email" required>
            </div>

            <button type="submit" class="btn-submit">Send Reset Link</button>
        </form>

        <!-- ✅ Enhanced Back Button -->
        <a href="LoginPage.php" class="btn-back">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Back to Login
        </a>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $('#forgotPasswordForm').on('submit', function(e) {
            e.preventDefault();

            const email = $('#email').val();
            const submitBtn = $('.btn-submit');

            // Hide alerts
            $('.alert').hide();

            // Disable button
            submitBtn.prop('disabled', true).text('Sending...');

            $.ajax({
                url: 'actions/request-reset.php',
                type: 'POST',
                data: {
                    email: email
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#successAlert').text(response.message).show();
                        $('#forgotPasswordForm')[0].reset();

                        // Show reset link for testing (remove in production)
                        if (response.resetLink) {
                            $('#successAlert').html(
                                response.message + '<br><br>' +
                                '<strong>Your Link:</strong><br>' +
                                '<a href="' + response.resetLink + '" style="color: #32d14f;">' +
                                'Click here to reset password</a>'
                            );
                        }
                    } else {
                        $('#errorAlert').text(response.message).show();
                    }
                },
                error: function() {
                    $('#errorAlert').text('An error occurred. Please try again.').show();
                },
                complete: function() {
                    submitBtn.prop('disabled', false).text('Send Reset Link');
                }
            });
        });
    </script>
</body>

</html>