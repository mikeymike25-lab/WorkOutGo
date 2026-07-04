// ===== Footer Year =====
document.getElementById('currentYear').textContent = new Date().getFullYear();

// ===== Edit / Save / Cancel Profile =====
const editBtn = document.getElementById('editBtn');
const saveBtn = document.getElementById('saveBtn');
const cancelBtn = document.getElementById('cancelBtn');
const formInputs = document.querySelectorAll('#accountForm input:not([readonly])');
const textarea = document.getElementById('address');
let originalValues = {};

function storeOriginalValues() {
    originalValues = {};
    formInputs.forEach(input => {
        originalValues[input.id] = input.value;
    });
    if (textarea) {
        originalValues['address'] = textarea.value;
    }
}
storeOriginalValues();

// Enable editing
editBtn.addEventListener('click', () => {
    formInputs.forEach(input => input.disabled = false);
    if (textarea) textarea.disabled = false;
    editBtn.style.display = 'none';
    saveBtn.style.display = 'inline-flex';
    cancelBtn.style.display = 'inline-flex';
});

// Save changes with PHP backend
saveBtn.addEventListener('click', () => {
    let isValid = true;
    const firstName = document.getElementById('firstName').value.trim();
    const lastName = document.getElementById('lastName').value.trim();
    const email = document.getElementById('email').value.trim();
    const birthDate = document.getElementById('birthDate').value;
    const phone = document.getElementById('phone') ? document.getElementById('phone').value.trim() : '';
    const address = textarea ? textarea.value.trim() : '';

    // Validation
    if (!firstName || !lastName) {
        window.customAlert('Please enter your full name.', 'error');
        isValid = false;
    } else if (!email || !email.includes('@')) {
        window.customAlert('Please enter a valid email address.', 'error');
        isValid = false;
    } else if (birthDate) {
        const today = new Date();
        const birth = new Date(birthDate);
        const age = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();
        if (age < 14 || (age === 14 && (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())))) {
            window.customAlert('You must be at least 14 years old to use this service.', 'error');
            isValid = false;
        }
    }

    if (isValid) {
        // Send data to PHP backend
        const formData = new FormData();
        formData.append('firstName', firstName);
        formData.append('lastName', lastName);
        formData.append('email', email);
        formData.append('birthDate', birthDate);
        formData.append('phone', phone);
        formData.append('address', address);

        fetch('actions/update_profile.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update display
                    document.getElementById('displayName').textContent = data.data.full_name;
                    document.getElementById('displayEmail').textContent = data.data.email;

                    // Disable inputs
                    formInputs.forEach(input => input.disabled = true);
                    if (textarea) textarea.disabled = true;

                    // Update original values
                    storeOriginalValues();

                    // Toggle buttons
                    saveBtn.style.display = 'none';
                    cancelBtn.style.display = 'none';
                    editBtn.style.display = 'inline-flex';

                    window.customAlert(data.message, 'success');
                } else {
                    window.customAlert('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                window.customAlert('Update failed. Please try again.', 'error');
            });
    }
});

// Cancel editing
cancelBtn.addEventListener('click', () => {
    formInputs.forEach(input => {
        if (originalValues[input.id] !== undefined) {
            input.value = originalValues[input.id];
        }
        input.disabled = true;
    });
    if (textarea) {
        textarea.value = originalValues['address'] || '';
        textarea.disabled = true;
    }
    saveBtn.style.display = 'none';
    cancelBtn.style.display = 'none';
    editBtn.style.display = 'inline-flex';
});

// ===== Profile Picture Upload with PHP Backend =====
const profilePictureInput = document.getElementById('profilePictureInput');
const profileImage = document.getElementById('profileImage');
const previewModal = document.getElementById('previewModal');
const previewImage = document.getElementById('previewImage');
const confirmImageBtn = document.getElementById('confirmImageBtn');
const cancelImageBtn = document.getElementById('cancelImageBtn');
let selectedImageFile = null;

profilePictureInput.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
        // Validate file size
        if (file.size > 5 * 1024 * 1024) {
            window.customAlert('Image size should be less than 5MB', 'error');
            profilePictureInput.value = '';
            return;
        }
        // Validate file type
        if (!file.type.startsWith('image/')) {
            window.customAlert('Please select a valid image file', 'error');
            profilePictureInput.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            selectedImageFile = file;
            previewImage.src = e.target.result;
            previewModal.style.display = 'flex';
        };
        reader.readAsDataURL(file);
    }
});

confirmImageBtn.addEventListener('click', () => {
    if (selectedImageFile) {
        const formData = new FormData();
        formData.append('profile_picture', selectedImageFile);

        fetch('actions/upload_profile_picture.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    profileImage.src = data.image_url;
                    previewModal.style.display = 'none';
                    window.customAlert(data.message, 'success');
                    selectedImageFile = null;
                    profilePictureInput.value = '';
                } else {
                    window.customAlert('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                window.customAlert('Upload failed. Please try again.', 'error');
            });
    }
});

cancelImageBtn.addEventListener('click', () => {
    previewModal.style.display = 'none';
    selectedImageFile = null;
    profilePictureInput.value = '';
});

previewModal.addEventListener('click', (e) => {
    if (e.target === previewModal) {
        cancelImageBtn.click();
    }
});

// ===== Change Password Modal with PHP Backend =====
document.getElementById("forgotPasswordBtn").addEventListener("click", () => {
    $("#passwordModal").modal("show");
});

document.getElementById("savePasswordBtn").addEventListener("click", () => {
    const currentPassword = document.getElementById("currentPassword").value.trim();
    const newPassword = document.getElementById("newPassword").value.trim();
    const confirmPassword = document.getElementById("confirmPassword").value.trim();

    // Client-side validation
    if (!currentPassword || !newPassword || !confirmPassword) {
        showPasswordAlert('danger', 'Please fill in all fields.');
        return;
    }
    if (newPassword.length < 8) {
        showPasswordAlert('danger', 'Password must be at least 8 characters.');
        return;
    }
    if (newPassword !== confirmPassword) {
        showPasswordAlert('danger', 'Passwords do not match.');
        return;
    }

    // Send to PHP backend
    fetch('actions/change_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            currentPassword: currentPassword,
            newPassword: newPassword,
            confirmPassword: confirmPassword
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPasswordAlert('success', data.message);
                document.getElementById("passwordForm").reset();
                setTimeout(() => {
                    $("#passwordModal").modal("hide");
                    hidePasswordAlert();
                }, 1500);
            } else {
                showPasswordAlert('danger', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showPasswordAlert('danger', 'Password change failed. Please try again.');
        });
});

function showPasswordAlert(type, message) {
    const alertDiv = document.getElementById('passwordAlert');
    if (alertDiv) {
        alertDiv.className = 'alert alert-' + type;
        alertDiv.textContent = message;
        alertDiv.style.display = 'block';
    } else {
        window.customAlert(message, type === 'danger' ? 'error' : 'success');
    }
}

function hidePasswordAlert() {
    const alertDiv = document.getElementById('passwordAlert');
    if (alertDiv) {
        alertDiv.style.display = 'none';
    }
}

// ===== Logout Confirmation Modal =====
document.getElementById("logoutBtn").addEventListener("click", () => {
    $("#logoutModal").modal("show");
});

document.getElementById("confirmLogout").addEventListener("click", () => {
    // Redirect to logout.php to destroy session
    window.location.href = "actions/logout.php";
});

// ========== NOTIFICATION SYSTEM ==========
$(document).ready(function () {
    let notificationInterval;

    // Fetch notifications
    function fetchNotifications() {
        $.ajax({
            url: 'actions/get_notifications.php',
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    updateNotificationBadge(response.unread_count);
                    displayNotifications(response.notifications);
                }
            }
        });
    }

    // Update badge
    function updateNotificationBadge(count) {
        const badge = $('#notificationBadge');
        if (count > 0) {
            badge.text(count).show();
        } else {
            badge.hide();
        }
    }

    // Display notifications
    function displayNotifications(notifications) {
        const list = $('#notificationList');
        list.empty();

        if (notifications.length === 0) {
            list.html('<p style="text-align: center; color: #9fb0c9; padding: 20px;">No notifications</p>');
            return;
        }

        notifications.forEach(notif => {
            const timeAgo = formatTimeAgo(notif.created_at);
            const unreadClass = notif.is_read == 0 ? 'unread' : '';
            const unreadIcon = notif.is_read == 0 ? '<span class="notification-icon"></span>' : '';

            const item = $(`
                <div class="notification-item ${unreadClass}" data-id="${notif.notification_id}">
                    <div class="notification-title">
                        ${unreadIcon}${notif.title}
                    </div>
                    <div class="notification-message">${notif.message}</div>
                    <div class="notification-time">${timeAgo}</div>
                </div>
            `);

            item.on('click', function () {
                markAsRead(notif.notification_id);
            });

            list.append(item);
        });
    }

    // Format time ago
    function formatTimeAgo(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);

        if (seconds < 60) return 'Just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
        if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
        return date.toLocaleDateString();
    }

    // Mark as read
    function markAsRead(notificationId) {
        $.ajax({
            url: 'actions/mark_notification_read.php',
            method: 'POST',
            data: { notification_id: notificationId },
            dataType: 'json',
            success: function () {
                fetchNotifications();
            }
        });
    }

    // Toggle dropdown
    $('#notificationBell').on('click', function (e) {
        e.stopPropagation();
        $('#notificationDropdown').toggleClass('active');
    });

    // Mark all as read
    $('#markAllRead').on('click', function (e) {
        e.stopPropagation();
        $.ajax({
            url: 'actions/mark_notification_read.php',
            method: 'POST',
            data: {},
            dataType: 'json',
            success: function () {
                fetchNotifications();
            }
        });
    });

    // Close dropdown when clicking outside
    $(document).on('click', function () {
        $('#notificationDropdown').removeClass('active');
    });

    $('#notificationDropdown').on('click', function (e) {
        e.stopPropagation();
    });

    // Fetch notifications on load and every 30 seconds
    fetchNotifications();
    notificationInterval = setInterval(fetchNotifications, 30000);
});
