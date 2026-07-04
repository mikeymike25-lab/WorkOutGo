// Classes JavaScript - Full Database Integration
$(document).ready(function () {

    // ==================== INITIALIZATION ====================
    loadJoinedClasses();

    // ==================== SEARCH FUNCTIONALITY ====================
    $('#searchInput').on('keyup', function () {
        const searchTerm = $(this).val().toLowerCase();
        filterClasses(searchTerm, null);
    });

    // ==================== CATEGORY FILTER ====================
    $('.filter-btn').on('click', function () {
        const category = $(this).data('category');
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        const searchTerm = $('#searchInput').val().toLowerCase();
        filterClasses(searchTerm, category);
    });

    // ==================== JOIN CLASS BUTTON WITH AUTH CHECK ====================
    $(document).on('click', '.join-class-btn:not(.joined)', function (e) {
        e.preventDefault(); // Prevent default behavior
        const $button = $(this);

        // ✅ CHECK LOGIN AND MEMBERSHIP STATUS
        const isLoggedIn = $button.attr('data-logged-in') === 'true';
        const hasMembership = $button.attr('data-has-membership') === 'true';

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

        // If both checks pass, proceed with join class modal
        const classData = {
            id: $button.data('class-id') || $button.data('id'), // Get actual class_id from database
            name: $button.data('class'),
            trainer: $button.data('trainer'),
            time: $button.data('time'),
            date: $button.data('date') || getTodayDate(),
            location: $button.data('location') || 'WorkOutGo Gym',
            category: $button.closest('.class-item').data('category')
        };

        console.log('Joining class:', classData);

        if (!classData.id) {
            window.customAlert('Error: Class ID not found. Please refresh the page.', 'error');
            return;
        }

        // Store for confirmation
        $('#joinConfirmModal').data('classData', classData);
        $('#joinConfirmModal').data('button', $button);

        // Update modal content
        $('#confirmClassName').text(classData.name);
        $('#confirmTrainer').text(classData.trainer);
        $('#confirmTime').text(classData.time);

        // Show confirmation modal
        $('#joinConfirmModal').modal('show');
    });

    // ==================== CONFIRM JOIN BUTTON ====================
    $('#confirmJoinBtn').on('click', function () {
        const classData = $('#joinConfirmModal').data('classData');
        const $button = $('#joinConfirmModal').data('button');

        console.log('Confirming join for class:', classData);

        // Disable button to prevent double-click
        $(this).prop('disabled', true).html('⏳ Joining...');

        // ✅ AJAX call to save enrollment to database
        $.ajax({
            url: 'actions/join-class.php',
            method: 'POST',
            data: {
                class_id: classData.id
            },
            dataType: 'json',
            success: function (response) {
                console.log('Server response:', response);

                if (response.success) {
                    // Update button state
                    updateButtonToJoined($button);

                    // Hide confirmation modal
                    $('#joinConfirmModal').modal('hide');

                    // Show success modal
                    $('#successClassName').text(classData.name);
                    $('#successModal').modal('show');

                    // Auto redirect after 2 seconds
                    setTimeout(function () {
                        window.location.href = 'dashboard.php';
                    }, 2000);
                } else {
                    window.customAlert(response.message, 'error');
                    $('#confirmJoinBtn').prop('disabled', false).html('Confirm');
                }
            },
            error: function (xhr, status, error) {
                console.error('AJAX Error:', {
                    status,
                    error,
                    response: xhr.responseText
                });
                window.customAlert('Error joining class. Please try again.', 'error');
                $('#confirmJoinBtn').prop('disabled', false).html('Confirm');
            }
        });
    });

    // ==================== MANUAL REDIRECT ====================
    $('#goToDashboardBtn').on('click', function () {
        window.location.href = 'dashboard.php';
    });

});

// ==================== HELPER FUNCTIONS ====================

/**
 * Filter classes based on search term and category (Frontend filtering)
 */
function filterClasses(searchTerm, category) {
    let visibleCount = 0;

    $('.class-item').each(function () {
        const $item = $(this);
        const itemCategory = $item.data('category');
        const itemName = $item.data('name');

        const categoryMatch = !category || category === 'all' || itemCategory === category;
        const searchMatch = !searchTerm || itemName.includes(searchTerm);

        if (categoryMatch && searchMatch) {
            $item.show();
            visibleCount++;
        } else {
            $item.hide();
        }
    });

    // Show/hide no results message
    if (visibleCount === 0) {
        if ($('#noResults').length === 0) {
            $('.classes-grid').after('<div id="noResults" style="text-align: center; padding: 3rem; color: #95a5a6;"><i class="fas fa-search" style="font-size: 3rem; margin-bottom: 1rem; display: block;"></i><p style="font-size: 1.2rem;">No classes found matching your criteria.</p></div>');
        } else {
            $('#noResults').show();
        }
    } else {
        $('#noResults').hide();
    }
}

/**
 * Load joined classes from database and mark them
 */
function loadJoinedClasses() {
    $.ajax({
        url: 'actions/get-user-classes.php',
        method: 'GET',
        dataType: 'json',
        success: function (response) {
            console.log('Joined classes loaded:', response);

            if (response.success && response.class_ids) {
                // Mark each joined class
                response.class_ids.forEach(function (classId) {
                    $(`.join-class-btn[data-class-id="${classId}"], .join-class-btn[data-id="${classId}"]`).each(function () {
                        updateButtonToJoined($(this));
                    });
                });
            }
        },
        error: function (xhr, status, error) {
            console.error('Error loading joined classes:', error);
        }
    });
}

/**
 * Update button to "Joined" state (WITHOUT badge on top)
 */
function updateButtonToJoined($button) {
    $button.addClass('joined')
        .prop('disabled', true)
        .html('<i class="fas fa-check"></i> Joined');
}

/**
 * Get today's date in YYYY-MM-DD format
 */
function getTodayDate() {
    const today = new Date();
    return today.toISOString().split('T')[0];
}
