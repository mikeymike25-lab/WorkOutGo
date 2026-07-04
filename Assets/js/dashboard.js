// Dashboard JavaScript - Auto-Complete WITHOUT Notifications + Classes Support
$(document).ready(function () {

    let scheduleData = [];
    let activityData = [];
    let goalData = [];
    let deleteType = '';
    let deleteId = 0;
    let cancelBookingId = 0;
    let completedSessionsCount = 0;

    // ==================== LOAD DATA FROM DATABASE ====================

    function loadScheduleFromDatabase() {
        $.ajax({
            url: 'actions/get-schedule.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    scheduleData = response.schedule;

                    // ✅ AUTO-COMPLETE: Check and mark past sessions as completed (NO NOTIFICATION)
                    autoCompletePastSessions();

                    // ✅ FILTER: Show only upcoming/active sessions
                    scheduleData = scheduleData.filter(item =>
                        item.status === 'confirmed' || item.status === 'pending' || item.status === 'active'
                    );

                    // ✅ SORTING: Sort by date and time (earliest first)
                    sortScheduleByDateTime();

                    loadSchedule();
                    animateStats();
                } else {
                    console.error('Error loading schedule:', response.message);
                    $('#scheduleList').html(`
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-exclamation-circle fa-3x mb-3"></i>
                            <p>Error loading schedule. Please refresh the page.</p>
                        </div>
                    `);
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', error);
                $('#scheduleList').html(`
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-exclamation-circle fa-3x mb-3"></i>
                        <p>Failed to load schedule. Please check your connection.</p>
                    </div>
                `);
            }
        });
    }

    function loadActivitiesFromDatabase() {
        $.ajax({
            url: 'actions/get-activities.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    activityData = response.activities;
                    loadActivities();
                } else {
                    console.error('Error loading activities:', response.message);
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', error);
            }
        });
    }

    function loadGoalsFromDatabase() {
        $.ajax({
            url: 'actions/get-goals.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    goalData = response.goals;
                    loadGoals();
                } else {
                    console.error('Error loading goals:', response.message);
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', error);
            }
        });
    }

    // ✅ AUTO-COMPLETE PAST SESSIONS (NO NOTIFICATION)
    function autoCompletePastSessions() {
        const now = new Date();
        completedSessionsCount = 0;

        scheduleData.forEach(function (item) {
            // Only check sessions that are not already completed or cancelled
            if (item.status === 'confirmed' || item.status === 'pending' || item.status === 'active') {
                const sessionDateTime = parseSessionDateTime(item.date, item.time);

                // ✅ FIX: Only mark as complete if parsing succeeded AND session is truly past
                if (sessionDateTime && isValidDate(sessionDateTime) && sessionDateTime < now) {
                    console.log('Auto-completing past session:', item.trainer_name || item.name, '| DateTime:', sessionDateTime);
                    autoMarkComplete(item.id, item.trainer_name || item.name);
                    item.status = 'completed'; // Update local copy
                    completedSessionsCount++;
                } else if (!sessionDateTime || !isValidDate(sessionDateTime)) {
                    console.warn('⚠️ Invalid date/time for session:', item.trainer_name || item.name, '| Date:', item.date, '| Time:', item.time);
                }
            }
        });

        // ❌ NOTIFICATION REMOVED - No popup will show
    }

    // ✅ IMPROVED: Parse session date/time more reliably
    function parseSessionDateTime(dateStr, timeStr) {
        try {
            // Handle time ranges like "10:00 AM - 11:00 AM"
            const timeParts = timeStr.split(' - ');
            const endTime = timeParts.length > 1 ? timeParts[1].trim() : timeParts[0].trim();

            // Combine date and end time
            const dateTimeStr = `${dateStr} ${endTime}`;
            console.log('Parsing DateTime:', dateTimeStr);

            const sessionDate = new Date(dateTimeStr);
            return sessionDate;
        } catch (e) {
            console.error('❌ Error parsing date/time:', e);
            return null;
        }
    }

    // ✅ NEW: Validate that Date object is actually valid
    function isValidDate(date) {
        return date instanceof Date && !isNaN(date.getTime());
    }

    function autoMarkComplete(activityId, activityName) {
        $.ajax({
            url: 'actions/mark-complete.php',
            method: 'POST',
            data: { id: activityId },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    console.log('✅ Auto-completed session:', activityName);
                }
            },
            error: function () {
                console.error('❌ Error auto-completing session:', activityId);
            }
        });
    }

    function sortScheduleByDateTime() {
        scheduleData.sort(function (a, b) {
            const dateA = new Date(a.date + ' ' + a.time.split(' - ')[0]);
            const dateB = new Date(b.date + ' ' + b.time.split(' - ')[0]);
            return dateA - dateB;
        });
    }

    // ==================== LOAD SCHEDULE (TRAINER BOOKINGS + CLASS ENROLLMENTS) ====================
    function loadSchedule() {
        const container = $('#scheduleList');
        container.empty();

        if (scheduleData.length === 0) {
            container.html(`
                <div style="text-align: center; padding: 3rem; color: #95a5a6; background: #1d1d1d; border-radius: 15px; border: 2px dashed rgba(50, 209, 79, 0.3);">
                    <i class="fas fa-calendar-plus" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p style="font-size: 1.2rem; margin: 0;">No upcoming sessions. Book a trainer or join a class!</p>
                </div>
            `);
            $('#activeBookings').text(0);
            return;
        }

        scheduleData.forEach(item => {
            // ✅ FIXED: Handle both bookings and classes
            let dateObj, day, month;

            if (item.type === 'class') {
                // For classes, use today's date (they repeat weekly)
                dateObj = new Date();
            } else {
                // For bookings, parse the actual date
                dateObj = new Date(item.date);
            }

            day = dateObj.getDate();
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            month = monthNames[dateObj.getMonth()];

            // ✅ UPDATED: Create title for both trainer bookings and classes
            let sessionTitle = '';
            let sessionType = 'Training';

            if (item.type === 'class') {
                // Class enrollment
                sessionTitle = item.name || 'Class';
                sessionType = '📚 Class';
            } else if (item.specialization && item.trainer_name) {
                // Trainer booking
                sessionTitle = `${item.specialization} with Coach ${item.trainer_name}`;
                sessionType = '💪 Trainer Booking';
            } else {
                sessionTitle = item.name || 'Training Session';
            }

            const scheduleItem = $('<div>', {
                class: 'schedule-item',
                'data-id': item.id
            });

            scheduleItem.html(`
                <div class="schedule-date">
                    <span class="day">${day}</span>
                    <span class="month">${month}</span>
                </div>
                <div class="schedule-details">
                    <div class="schedule-header">
                        <h4>${sessionTitle}</h4>
                        <span class="session-type-badge" style="
                            background: ${item.type === 'class' ? 'rgba(50, 209, 79, 0.2)' : 'rgba(52, 152, 219, 0.2)'};
                            color: ${item.type === 'class' ? '#32d14f' : '#3498db'};
                            padding: 4px 10px;
                            border-radius: 6px;
                            font-size: 0.75rem;
                            font-weight: 600;
                        ">${sessionType}</span>
                    </div>
                    <p><i class="fas fa-user"></i> ${item.trainer_name ? 'Coach ' + item.trainer_name : 'Self-paced'}</p>
                    <p><i class="fas fa-clock"></i> ${item.time}</p>
                    <p><i class="fas fa-map-marker-alt"></i> ${item.location}</p>
                </div>
                <button class="btn btn-danger btn-sm cancel-booking-btn" data-id="${item.id}" style="align-self: center;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            `);

            container.append(scheduleItem);
        });

        $('#activeBookings').text(scheduleData.length);
    }

    // ==================== LOAD ACTIVITIES ====================
    function loadActivities() {
        const container = $('#activityList');
        container.empty();

        if (activityData.length === 0) {
            container.html(`
                <div style="text-align: center; padding: 3rem; color: #95a5a6; background: #1d1d1d; border-radius: 15px; border: 2px dashed rgba(50, 209, 79, 0.3);">
                    <i class="fas fa-list-check" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p style="font-size: 1.2rem; margin: 0;">No completed activities yet. Past sessions will appear here automatically!</p>
                </div>
            `);
            return;
        }

        activityData.forEach(item => {
            container.append(`
                <div class="activity-item" data-id="${item.id}">
                    <span class="activity-icon">${item.icon}</span>
                    <div class="activity-info">
                        <p class="activity-text">${item.text}</p>
                        <span class="activity-time">${item.time}</span>
                    </div>
                </div>
            `);
        });
    }

    // ==================== LOAD GOALS ====================
    function loadGoals() {
        const container = $('#goalsList');
        container.empty();

        if (goalData.length === 0) {
            container.html(`
                <div style="text-align: center; padding: 3rem; color: #95a5a6; background: #1d1d1d; border-radius: 15px; border: 2px dashed rgba(50, 209, 79, 0.3);">
                    <i class="fas fa-bullseye" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i>
                    <p style="font-size: 1.2rem; margin: 0;">No goals yet. Click "+ Add Goal" to set your fitness targets!</p>
                </div>
            `);
            return;
        }

        goalData.forEach(item => {
            const percentage = Math.round((item.current_progress / item.target) * 100);
            container.append(`
                <div class="goal-item" data-id="${item.goal_id}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h4 style="margin-bottom: 0;">${item.goal_name}</h4>
                        <div>
                            <button class="btn btn-sm btn-primary edit-goal-btn" data-id="${item.goal_id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger delete-goal-btn" data-id="${item.goal_id}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <div class="progress" style="height: 30px; background: #2c2c2c; border-radius: 15px; overflow: hidden;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: ${percentage}%; transition: width 0.3s ease;" 
                             aria-valuenow="${item.current_progress}" 
                             aria-valuemin="0" 
                             aria-valuemax="${item.target}">
                            <span style="font-weight: bold;">${item.current_progress}/${item.target} (${percentage}%)</span>
                        </div>
                    </div>
                </div>
            `);
        });
    }

    // ==================== CANCEL BOOKING ====================
    $(document).on('click', '.cancel-booking-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();

        cancelBookingId = parseInt($(this).data('id'));
        const booking = scheduleData.find(s => s.id === cancelBookingId);

        if (booking) {
            // ✅ UPDATED: Handle both trainer bookings and class enrollments
            let bookingTitle = '';
            if (booking.type === 'class') {
                bookingTitle = booking.name;
            } else if (booking.specialization && booking.trainer_name) {
                bookingTitle = `${booking.specialization} with Coach ${booking.trainer_name}`;
            } else if (booking.name) {
                bookingTitle = booking.name;
            } else {
                bookingTitle = 'Booking';
            }

            $('#cancelBookingName').text(bookingTitle);
            $('#cancelBookingTime').text(booking.time);
            $('#cancelBookingLocation').text(booking.location);
            $('#cancelModal').modal('show');
        }
    });

    $('#confirmCancelBtn').on('click', function () {
        $.ajax({
            url: 'actions/cancel-booking.php',
            method: 'POST',
            data: { id: cancelBookingId },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('#cancelModal').modal('hide');
                    window.customAlert('Booking cancelled successfully!', 'success').then(() => {
                        loadScheduleFromDatabase();
                        loadActivitiesFromDatabase();
                    });
                } else {
                    window.customAlert('Error: ' + response.message, 'error');
                }
            },
            error: function () {
                window.customAlert('Error cancelling booking.', 'error');
            }
        });
    });

    // ==================== GOALS MANAGEMENT ====================

    $('#addGoalBtn').on('click', function () {
        $('#goalModalTitle').text('Add New Goal');
        $('#goalForm')[0].reset();
        $('#goalId').val('');
        $('#goalModal').modal('show');
    });

    $(document).on('click', '.edit-goal-btn', function () {
        const goalId = $(this).data('id');
        const goal = goalData.find(g => g.goal_id === goalId);

        if (goal) {
            $('#goalModalTitle').text('Edit Goal');
            $('#goalId').val(goal.goal_id);
            $('#goalName').val(goal.goal_name);
            $('#goalCurrent').val(goal.current_progress);
            $('#goalTarget').val(goal.target);
            $('#goalModal').modal('show');
        }
    });

    $('#saveGoalBtn').on('click', function () {
        const goalId = $('#goalId').val();
        const goalName = $('#goalName').val();
        const currentProgress = $('#goalCurrent').val();
        const target = $('#goalTarget').val();

        if (!goalName || !target) {
            window.customAlert('Please fill in all required fields', 'error');
            return;
        }

        const goalData = {
            goal_id: goalId,
            goal_name: goalName,
            current_progress: currentProgress || 0,
            target: target
        };

        const url = goalId ? 'actions/update-goal.php' : 'actions/add-goal.php';

        $.ajax({
            url: url,
            method: 'POST',
            data: goalData,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('#goalModal').modal('hide');
                    window.customAlert('Goal saved successfully!', 'success').then(() => {
                        loadGoalsFromDatabase();
                    });
                } else {
                    window.customAlert('Error: ' + response.message, 'error');
                }
            },
            error: function () {
                window.customAlert('Error saving goal.', 'error');
            }
        });
    });

    $(document).on('click', '.delete-goal-btn', function () {
        deleteType = 'goal';
        deleteId = $(this).data('id');
        $('#deleteModal').modal('show');
    });

    $('#confirmDeleteBtn').on('click', function () {
        if (deleteType === 'goal') {
            $.ajax({
                url: 'actions/delete-goal.php',
                method: 'POST',
                data: { goal_id: deleteId },
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $('#deleteModal').modal('hide');
                        window.customAlert('Goal deleted successfully!', 'success').then(() => {
                            loadGoalsFromDatabase();
                        });
                    } else {
                        window.customAlert('Error: ' + response.message, 'error');
                    }
                },
                error: function () {
                    window.customAlert('Error deleting goal.', 'error');
                }
            });
        }
    });

    // ==================== TAB SWITCHING ====================
    $('.tab-btn').on('click', function () {
        const tabName = $(this).data('tab');
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.tab-content-panel').removeClass('active');
        $('#' + tabName).addClass('active');
    });

    // ==================== STATS ANIMATION (UPDATED TO USE DYNAMIC VALUES) ====================
    function animateStats() {
        const stats = [
            { id: 'totalTrainers', target: parseInt($('#totalTrainers').text()) || 0 },
            { id: 'totalClasses', target: parseInt($('#totalClasses').text()) || 0 },
            { id: 'activeBookings', target: scheduleData.length }
        ];

        stats.forEach(stat => {
            let current = 0;
            const increment = stat.target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= stat.target) {
                    current = stat.target;
                    clearInterval(timer);
                }
                $(`#${stat.id}`).text(Math.floor(current));
            }, 30);
        });
    }

    // ==================== INITIALIZATION ====================
    loadScheduleFromDatabase();
    loadActivitiesFromDatabase();
    loadGoalsFromDatabase();

    // ✅ AUTO-REFRESH: Check for completed sessions every 5 minutes
    setInterval(function () {
        loadScheduleFromDatabase();
        loadActivitiesFromDatabase();
    }, 300000); // 5 minutes

    $('#currentYear').text(new Date().getFullYear());
});
