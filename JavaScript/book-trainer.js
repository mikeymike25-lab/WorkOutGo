// Book Trainer JavaScript with Full Database Integration
// WorkOutGo - Booking System

$(document).ready(function () {
    const modal = $('#bookingModal');
    let selectedTrainer = {};

    // ==================== MODAL CONTROLS WITH AUTH CHECK ====================

    // Open modal when Book Now is clicked
    $('.book-btn').on('click', function (e) {
        e.preventDefault();

        // ✅ CHECK LOGIN AND MEMBERSHIP STATUS
        const isLoggedIn = $(this).attr('data-logged-in') === 'true';
        const hasMembership = $(this).attr('data-has-membership') === 'true';

        // Redirect if not logged in
        if (!isLoggedIn) {
            window.location.href = 'LoginPage.php';
            return;
        }

        // Redirect if no active membership
        if (!hasMembership) {
            window.location.href = 'Membership.php';
            return;
        }

        // If both checks pass, proceed with booking modal
        selectedTrainer = {
            id: $(this).attr('data-trainer-id'),
            name: $(this).data('trainer'),
            specialty: $(this).data('specialty')  // ✅ This is captured from the button
        };

        // Pre-fill trainer name and ID in form
        $('#trainerName').val(selectedTrainer.name);
        $('#trainerId').val(selectedTrainer.id);

        // Show modal
        modal.addClass('active');
        $('body').css('overflow', 'hidden');
    });

    // Close modal function
    function closeModal() {
        modal.removeClass('active');
        $('body').css('overflow', '');
        $('#bookingForm')[0].reset();
        $('#bookingError').html('');
    }

    // Close button events
    $('#closeModal, #cancelBtn').on('click', function () {
        closeModal();
    });

    // Close modal when clicking outside
    modal.on('click', function (e) {
        if ($(e.target).hasClass('modal-overlay')) {
            closeModal();
        }
    });

    // ==================== FORM VALIDATION ====================

    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    $('#bookingDate').attr('min', today);

    // Real-time email validation
    $('#userEmail').on('blur', function () {
        const email = $(this).val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (email && !emailRegex.test(email)) {
            $(this).addClass('is-invalid');
            if (!$('#emailError').length) {
                $(this).after('<div id="emailError" class="invalid-feedback">Please enter a valid email address</div>');
            }
        } else {
            $(this).removeClass('is-invalid');
            $('#emailError').remove();
        }
    });

    // ==================== REAL-TIME AVAILABILITY CHECK ====================

    $('#bookingDate, #bookingTime').on('change', function () {
        const trainerId = $('#trainerId').val();
        const bookingDate = $('#bookingDate').val();
        const bookingTime = $('#bookingTime').val();

        if (trainerId && bookingDate && bookingTime) {
            $.ajax({
                url: 'BookTrainer.php?action=check_availability',
                type: 'POST',
                data: {
                    trainer_id: trainerId,
                    booking_date: bookingDate,
                    booking_time: bookingTime
                },
                dataType: 'json',
                success: function (response) {
                    if (response.available) {
                        $('#bookingError').html('').hide();
                        $('#submitBtn').prop('disabled', false);
                    } else {
                        $('#bookingError').html('<div class="alert alert-warning">⏰ Trainer not available at this time. Please choose another.</div>').show();
                        $('#submitBtn').prop('disabled', true);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('Error checking availability:', error);
                }
            });
        }
    });

    // ==================== FORM SUBMISSION ====================

    // ✅ HANDLE FORM SUBMISSION
    $('#bookingForm').on('submit', function (e) {
        e.preventDefault();

        const bookingData = {
            action: 'book_trainer',
            trainer_id: $('#trainerId').val(),  // ✅ trainer_id is included
            user_name: $('#userName').val(),
            user_email: $('#userEmail').val(),
            booking_date: $('#bookingDate').val(),
            booking_time: $('#bookingTime').val(),
            message: $('#userMessage').val()
        };

        // Validate required fields
        if (!bookingData.user_name || !bookingData.user_email || !bookingData.booking_date || !bookingData.booking_time) {
            window.customAlert('Please fill in all required fields', 'error');
            return;
        }

        // Validate email format
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(bookingData.user_email)) {
            window.customAlert('Please enter a valid email address', 'error');
            return;
        }

        // Validate date
        const selectedDate = new Date(bookingData.booking_date);
        const todayDate = new Date();
        todayDate.setHours(0, 0, 0, 0);

        if (selectedDate < todayDate) {
            window.customAlert('Please select today or a future date', 'error');
            return;
        }

        // Show loading state
        const submitBtn = $('#submitBtn');
        const originalBtnText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

        // ✅ AJAX call to send booking
        $.ajax({
            url: 'BookTrainer.php',
            method: 'POST',
            data: bookingData,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    closeModal();
                    showSuccessNotification();
                    setTimeout(function () {
                        window.location.href = 'dashboard.php';
                    }, 1500);
                } else {
                    window.customAlert('Error: ' + response.message, 'error');
                    submitBtn.prop('disabled', false).html(originalBtnText);
                }
            },
            error: function (xhr, status, error) {
                console.error('Booking error:', error);
                console.error('Response:', xhr.responseText);

                try {
                    const response = JSON.parse(xhr.responseText);

                    // Handle 409 Conflict
                    if (xhr.status === 409) {
                        showBookingConflictError(response.message);
                    } else {
                        window.customAlert('Error: ' + response.message, 'error');
                    }
                } catch (e) {
                    window.customAlert('Error processing booking. Please try again or contact support.', 'error');
                }

                submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });

    // ==================== ERROR HANDLING ====================

    // ✅ DISPLAY CONFLICT ERROR
    function showBookingConflictError(message) {
        const errorDiv = $('<div>', {
            class: 'alert alert-warning alert-dismissible fade show',
            role: 'alert'
        });

        errorDiv.html(`
            <strong>⏰ Time Slot Unavailable</strong><br>
            ${message}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        `);

        $('#bookingError').html('').append(errorDiv);
        $('#bookingError')[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // ==================== SUCCESS NOTIFICATION ====================

    function showSuccessNotification() {
        $('.booking-success-notification').remove();

        const notification = $('<div>', {
            class: 'booking-success-notification',
            css: {
                position: 'fixed',
                top: '50%',
                left: '50%',
                transform: 'translate(-50%, -50%)',
                background: 'linear-gradient(135deg, #32d14f 0%, #28a745 100%)',
                color: 'white',
                padding: '30px 40px',
                borderRadius: '15px',
                boxShadow: '0 20px 60px rgba(50,209,79,0.4)',
                zIndex: 99999,
                textAlign: 'center',
                minWidth: '300px',
                animation: 'fadeInScale 0.3s ease-out'
            }
        });

        notification.html(`
            <div style="font-size: 50px; margin-bottom: 15px;">✅</div>
            <h3 style="margin: 0 0 10px 0; font-size: 24px; font-weight: bold;">Booking Confirmed!</h3>
            <p style="margin: 0; font-size: 16px; opacity: 0.9;">Redirecting to dashboard...</p>
        `);

        if (!$('#fadeInScaleAnim').length) {
            $('<style>', {
                id: 'fadeInScaleAnim',
                html: `
                    @keyframes fadeInScale {
                        from {
                            opacity: 0;
                            transform: translate(-50%, -50%) scale(0.8);
                        }
                        to {
                            opacity: 1;
                            transform: translate(-50%, -50%) scale(1);
                        }
                    }
                `
            }).appendTo('head');
        }

        $('body').append(notification);
    }

    // ==================== INPUT ENHANCEMENTS ====================

    // Format time input placeholder
    $('#bookingTime').on('focus', function () {
        if (!$(this).val()) {
            $(this).attr('placeholder', 'e.g., 09:00 AM or 14:00');
        }
    });

    // Check if today is selected
    $('#bookingDate').on('change', function () {
        const selectedDate = new Date($(this).val());
        const today = new Date();

        if (selectedDate.toDateString() === today.toDateString()) {
            console.log('Today selected - ensure time is in the future');
        }
    });

    // Character counter for message
    $('#userMessage').on('input', function () {
        const maxLength = 500;
        const currentLength = $(this).val().length;

        if (!$('#messageCounter').length) {
            $(this).after(`<small id="messageCounter" class="form-text text-muted"></small>`);
        }

        $('#messageCounter').text(`${currentLength}/${maxLength} characters`);

        if (currentLength > maxLength) {
            $(this).val($(this).val().substring(0, maxLength));
        }
    });
});
