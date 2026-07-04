// ========== CAROUSEL FUNCTIONALITY ==========
$(document).ready(function () {
  const track = $('.carousel-track');
  const cards = $('.carousel-card');
  const prevBtn = $('.carousel-arrow-prev');
  const nextBtn = $('.carousel-arrow-next');
  const indicatorsContainer = $('.carousel-indicators');

  let currentIndex = 0;
  const totalCards = cards.length;

  // Generate indicator dots
  function generateIndicators() {
    indicatorsContainer.empty();
    for (let i = 0; i < totalCards; i++) {
      const indicator = $('<button></button>')
        .addClass('carousel-indicator')
        .attr({
          'role': 'tab',
          'aria-label': `Go to slide ${i + 1}`,
          'aria-selected': i === 0 ? 'true' : 'false'
        })
        .data('index', i);

      if (i === 0) {
        indicator.addClass('active');
      }

      indicatorsContainer.append(indicator);
    }
  }

  // Update carousel position
  function updateCarousel(index, animate = true) {
    currentIndex = index;
    const offset = -currentIndex * 100;

    if (animate) {
      track.css('transition', 'transform 0.4s ease-out');
    } else {
      track.css('transition', 'none');
    }

    track.css('transform', `translateX(${offset}%)`);

    // Update indicators
    $('.carousel-indicator').removeClass('active').attr('aria-selected', 'false');
    $('.carousel-indicator').eq(currentIndex).addClass('active').attr('aria-selected', 'true');

    // Update arrow states
    prevBtn.prop('disabled', currentIndex === 0);
    nextBtn.prop('disabled', currentIndex === totalCards - 1);

    // Update cards aria-hidden
    cards.attr('aria-hidden', 'true');
    cards.eq(currentIndex).attr('aria-hidden', 'false');
  }

  // Previous button click
  prevBtn.on('click', function () {
    if (currentIndex > 0) {
      updateCarousel(currentIndex - 1);
    }
  });

  // Next button click
  nextBtn.on('click', function () {
    if (currentIndex < totalCards - 1) {
      updateCarousel(currentIndex + 1);
    }
  });

  // Indicator click
  indicatorsContainer.on('click', '.carousel-indicator', function () {
    const index = $(this).data('index');
    updateCarousel(index);
  });

  // Keyboard navigation
  $(document).on('keydown', function (e) {
    if ($('#membershipModal').hasClass('active')) return;

    if (e.key === 'ArrowLeft') {
      prevBtn.click();
    } else if (e.key === 'ArrowRight') {
      nextBtn.click();
    }
  });

  // Touch/Swipe support
  let touchStartX = 0;
  let touchEndX = 0;

  $('.carousel-container').on('touchstart', function (e) {
    touchStartX = e.touches[0].clientX;
  });

  $('.carousel-container').on('touchmove', function (e) {
    touchEndX = e.touches[0].clientX;
  });

  $('.carousel-container').on('touchend', function () {
    const swipeThreshold = 50;
    const diff = touchStartX - touchEndX;

    if (Math.abs(diff) > swipeThreshold) {
      if (diff > 0 && currentIndex < totalCards - 1) {
        updateCarousel(currentIndex + 1);
      } else if (diff < 0 && currentIndex > 0) {
        updateCarousel(currentIndex - 1);
      }
    }
  });

  // Initialize carousel
  if (track.length && cards.length) {
    generateIndicators();
    updateCarousel(0, false);
  }
});

// ========== MODAL FUNCTIONALITY (UPDATED WITH LOGIN CHECK & DB INTEGRATION) ==========
$(document).ready(function () {
  const modal = $('#membershipModal');
  const closeBtn = $('#closeModal');
  const cancelBtn = $('#cancelBtn');
  const form = $('#membershipForm');
  const submitBtn = $('#submitBtn');

  let selectedPlan = {};

  // Set date restrictions
  const today = new Date().toISOString().split('T')[0];
  const maxDate = new Date();
  maxDate.setMonth(maxDate.getMonth() + 2);
  const maxDateStr = maxDate.toISOString().split('T')[0];

  $('#paymentDate').attr('min', today).attr('max', maxDateStr);

  // Open modal when Join Now button is clicked
  $(document).on('click', '.join-btn', async function () {
    // Check if user is logged in (from PHP-injected variable)
    if (typeof isUserLoggedIn !== 'undefined' && !isUserLoggedIn) {
      const confirmed = await window.customConfirm('You need to login or create an account to join. Would you like to continue?');
      if (!confirmed) {
        return;
      }
    }

    const button = $(this);
    selectedPlan = {
      name: button.data('plan'),
      amount: button.data('amount'),
      period: button.data('period'),
      features: button.data('features').split('|')
    };

    // Update modal with selected plan info
    $('#selectedPlanName').text(selectedPlan.name + ' Plan');
    $('#selectedPlanType').text(selectedPlan.name);
    $('#selectedPlanPrice').text('₱' + selectedPlan.amount.toLocaleString());
    $('#selectedPlanPeriod').text(selectedPlan.period);
    $('#paymentAmount').val('₱ ' + selectedPlan.amount.toLocaleString());

    // Update features list
    const featuresList = $('#selectedPlanFeatures');
    featuresList.empty();
    selectedPlan.features.forEach(feature => {
      featuresList.append('<li><i class="fas fa-check"></i> ' + feature + '</li>');
    });

    // Pre-fill user data if logged in
    if (typeof isUserLoggedIn !== 'undefined' && isUserLoggedIn && typeof userData !== 'undefined') {
      $('#fullName').val(userData.name);
      $('#email').val(userData.email);
      $('#phoneNumber').val(userData.phone);
    }

    // Show modal
    modal.addClass('active');
    $('body').css('overflow', 'hidden');
  });

  // Close modal
  function closeModal() {
    modal.removeClass('active');
    $('body').css('overflow', 'auto');
    if (form.length) {
      form[0].reset();
    }
    $('.error-message').text('');
    $('input').removeClass('error valid');
    submitBtn.prop('disabled', false);

    // Reset to step 1
    $('.form-step').removeClass('active');
    $('.form-step[data-step="1"]').addClass('active');
  }

  closeBtn.on('click', closeModal);
  cancelBtn.on('click', closeModal);

  // Close modal when clicking outside
  modal.on('click', function (e) {
    if ($(e.target).is('.modal-overlay')) {
      closeModal();
    }
  });

  // Escape key to close modal
  $(document).on('keydown', function (e) {
    if (e.key === 'Escape' && modal.hasClass('active')) {
      closeModal();
    }
  });

  // Form step navigation
  $('.next-step').on('click', function () {
    const currentStep = $('.form-step.active');
    const nextStep = currentStep.next('.form-step');

    if (nextStep.length) {
      currentStep.removeClass('active');
      nextStep.addClass('active');
    }
  });

  $('.prev-step').on('click', function () {
    const currentStep = $('.form-step.active');
    const prevStep = currentStep.prev('.form-step');

    if (prevStep.length) {
      currentStep.removeClass('active');
      prevStep.addClass('active');
    }
  });

  // Form submission - UPDATED TO SEND TO DATABASE
  form.on('submit', function (e) {
    e.preventDefault();

    submitBtn.prop('disabled', true).text('Processing...');

    const formData = new FormData();
    formData.append('planType', selectedPlan.name);
    formData.append('price', selectedPlan.amount);
    formData.append('billingPeriod', selectedPlan.period);
    formData.append('paymentDate', $('#paymentDate').val());

    // If user is not logged in, include account creation data
    if (typeof isUserLoggedIn !== 'undefined' && !isUserLoggedIn) {
      formData.append('fullName', $('#fullName').val());
      formData.append('email', $('#email').val());
      formData.append('phone', $('#phoneNumber').val());
      formData.append('password', $('#password').val());
    }

    $.ajax({
      url: 'actions/process_membership.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          window.customAlert(response.message, 'success').then(() => {
            closeModal();
            window.location.href = response.redirect || 'account.php';
          });
        } else {
          window.customAlert('Error: ' + response.message, 'error');
        }
      },
      error: function (xhr, status, error) {
        console.error('Error:', error);
        console.error('Response:', xhr.responseText);
        window.customAlert('Submission failed. Please try again.', 'error');
      },
      complete: function () {
        submitBtn.prop('disabled', false).text('Submit');
      }
    });
  });
});

// ========== FORM VALIDATION (MEMBERSHIP FORM ONLY) ==========
$(document).ready(function () {
  const fullName = $('#fullName');
  const email = $('#email');
  const phoneNumber = $('#phoneNumber');
  const password = $('#password');
  const paymentDate = $('#paymentDate');
  const submitBtn = $('#submitBtn');

  // Only run membership validation if phone field exists
  if (phoneNumber.length === 0) {
    return; // Exit - this is not the membership form
  }

  // Validation functions
  function validateFullName() {
    const value = fullName.val().trim();
    const error = $('#fullNameError');

    if (value.length < 2) {
      error.text('Name must be at least 2 characters');
      fullName.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    fullName.removeClass('error').addClass('valid');
    return true;
  }

  function validateEmail() {
    const value = email.val().trim();
    const error = $('#emailError');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!emailRegex.test(value)) {
      error.text('Please enter a valid email address');
      email.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    email.removeClass('error').addClass('valid');
    return true;
  }

  function validatePhone() {
    const value = phoneNumber.val().trim();
    const error = $('#phoneError');
    const phoneRegex = /^(09\d{9}|\+639\d{9})$/;

    if (!phoneRegex.test(value)) {
      error.text('Please enter a valid Philippine phone number');
      phoneNumber.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    phoneNumber.removeClass('error').addClass('valid');
    return true;
  }

  function validatePassword() {
    if (password.length === 0) {
      return true;
    }
    const value = password.val() || '';
    const error = $('#passwordError');

    if (value.length < 8) {
      error.text('Password must be at least 8 characters');
      password.removeClass('valid').addClass('error');
      return false;
    }

    if (!/[A-Z]/.test(value)) {
      error.text('Password must contain an uppercase letter');
      password.removeClass('valid').addClass('error');
      return false;
    }

    if (!/[a-z]/.test(value)) {
      error.text('Password must contain a lowercase letter');
      password.removeClass('valid').addClass('error');
      return false;
    }

    if (!/[0-9]/.test(value)) {
      error.text('Password must contain a number');
      password.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    password.removeClass('error').addClass('valid');
    return true;
  }

  function validatePaymentDate() {
    const value = paymentDate.val() || '';
    const error = $('#paymentDateError');

    if (!value.trim()) {
      error.text('Please select a payment date');
      paymentDate.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    paymentDate.removeClass('error').addClass('valid');
    return true;
  }

  function checkFormValidity() {
    // If user is logged in, only validate payment date
    if (typeof isUserLoggedIn !== 'undefined' && isUserLoggedIn) {
      const isValid = validatePaymentDate();
      submitBtn.prop('disabled', !isValid);
      return;
    }

    const isValid = validateFullName() &&
      validateEmail() &&
      validatePhone() &&
      validatePassword() &&
      validatePaymentDate();

    submitBtn.prop('disabled', !isValid);
  }

  // Real-time validation
  fullName.on('blur keyup', function () {
    if (fullName.val() && fullName.val().trim().length > 0) {
      validateFullName();
      checkFormValidity();
    }
  });

  email.on('blur keyup', function () {
    if (email.val() && email.val().trim().length > 0) {
      validateEmail();
      checkFormValidity();
    }
  });

  phoneNumber.on('blur keyup', function () {
    if (phoneNumber.val() && phoneNumber.val().trim().length > 0) {
      validatePhone();
      checkFormValidity();
    }
  });

  password.on('blur keyup', function () {
    if (password.length > 0 && password.val() && password.val().length > 0) {
      validatePassword();
      checkFormValidity();
    }
  });

  paymentDate.on('change', function () {
    validatePaymentDate();
    checkFormValidity();
  });

  // jQuery UI Datepicker (if available)
  if ($.fn.datepicker && paymentDate.length) {
    paymentDate.datepicker({
      minDate: 0,
      maxDate: '+2M',
      dateFormat: 'mm/dd/yy',
      showAnim: 'fadeIn',
      changeMonth: true,
      changeYear: false,
      beforeShow: function () {
        setTimeout(function () {
          $('.ui-datepicker').css('z-index', 99999);
        }, 0);
      }
    });
  }
});

// ========== ENHANCED HOME PAGE FUNCTIONALITY ========== 

// Counter Animation for Stats
function animateCounters() {
  const counters = document.querySelectorAll('.stat-number');
  const speed = 200;

  counters.forEach(counter => {
    const target = +counter.getAttribute('data-target');
    const updateCount = () => {
      const count = +counter.innerText;
      const increment = target / speed;

      if (count < target) {
        counter.innerText = Math.ceil(count + increment);
        setTimeout(updateCount, 1);
      } else {
        counter.innerText = target + (target === 98 ? '%' : '+');
      }
    };

    updateCount();
  });
}

// Progress Bar Animation
function animateProgressBars() {
  const progressBars = document.querySelectorAll('.progress-fill');

  progressBars.forEach(bar => {
    const progress = bar.getAttribute('data-progress');
    bar.style.width = progress + '%';
  });
}

// Scroll Reveal Animation
function revealOnScroll() {
  const reveals = document.querySelectorAll('.reveal-on-scroll');

  reveals.forEach(element => {
    const windowHeight = window.innerHeight;
    const elementTop = element.getBoundingClientRect().top;
    const elementVisible = 100;

    if (elementTop < windowHeight - elementVisible) {
      element.classList.add('revealed');
    }
  });
}

// Navbar Background on Scroll
$(window).on('scroll', function () {
  if ($(this).scrollTop() > 100) {
    $('.navbar').addClass('scrolled');
  } else {
    $('.navbar').removeClass('scrolled');
  }
});

// Initialize Intersection Observer for Counters
const statsObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      animateCounters();
      statsObserver.unobserve(entry.target);
    }
  });
}, { threshold: 0.5 });

// Initialize Intersection Observer for Progress Bars
const progressObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      animateProgressBars();
      progressObserver.unobserve(entry.target);
    }
  });
}, { threshold: 0.5 });

// Document Ready - Main Initialization
$(document).ready(function () {
  // Observe stats section
  const statsSection = document.querySelector('.stats-section');
  if (statsSection) {
    statsObserver.observe(statsSection);
  }

  // Observe About section for progress bars
  const aboutSection = document.querySelector('.About');
  if (aboutSection) {
    progressObserver.observe(aboutSection);
  }

  // Initial reveal check
  revealOnScroll();

  // Update current year in footer
  const currentYear = new Date().getFullYear();
  $('#currentYear').text(currentYear);

  // Smooth scroll for anchor links
  $('a[href*="#"]').on('click', function (e) {
    const href = $(this).attr('href');

    // Skip if it's just "#" or external link
    if (href === '#' || href.indexOf('http') === 0) {
      return;
    }

    const target = $(href);
    if (target.length) {
      e.preventDefault();
      $('html, body').stop().animate({
        scrollTop: target.offset().top - 70
      }, 1000);
    }
  });

  // Add active class to nav links on scroll
  const sections = $('section[id], div[id]');
  const navLinks = $('.nav-link');

  $(window).on('scroll', function () {
    const scrollPos = $(window).scrollTop() + 100;

    sections.each(function () {
      const section = $(this);
      const sectionTop = section.offset().top;
      const sectionBottom = sectionTop + section.outerHeight();
      const sectionId = section.attr('id');

      if (scrollPos >= sectionTop && scrollPos < sectionBottom) {
        navLinks.removeClass('active');
        navLinks.filter(`[href="#${sectionId}"]`).addClass('active');
      }
    });
  });

  // Parallax effect on scroll (for hero section if needed)
  $(window).on('scroll', function () {
    const scrolled = $(this).scrollTop();
    const parallaxElement = $('.carousel-item.active .img-wrapper');

    if (parallaxElement.length) {
      parallaxElement.css('transform', 'translateY(' + (scrolled * 0.3) + 'px)');
    }
  });

  // Initialize AOS (Animate on Scroll) alternative
  // Custom scroll animations
  $(window).on('scroll', function () {
    revealOnScroll();
  });

  // Add loading animation complete
  $('body').addClass('loaded');

  // Handle image loading errors gracefully
  $('img').on('error', function () {
    console.log('Image failed to load:', $(this).attr('src'));
  });

  // Lazy loading for images (simple version)
  const lazyImages = document.querySelectorAll('img[data-src]');
  const imageObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
        observer.unobserve(img);
      }
    });
  });

  lazyImages.forEach(img => imageObserver.observe(img));
});

// Scroll event listener
$(window).on('scroll', function () {
  revealOnScroll();
});

// Window resize handler
$(window).on('resize', function () {
  const windowWidth = $(window).width();

  if (windowWidth < 768) {
    console.log('Mobile view active');
  } else if (windowWidth < 992) {
    console.log('Tablet view active');
  } else {
    console.log('Desktop view active');
  }
});

// Performance optimization: Debounce function
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Apply debounce to scroll and resize events
const debouncedScroll = debounce(function () {
  revealOnScroll();
}, 10);

const debouncedResize = debounce(function () {
  console.log('Window resized');
}, 250);

window.addEventListener('scroll', debouncedScroll);
window.addEventListener('resize', debouncedResize);

// Prevent default behavior for empty links
$(document).on('click', 'a[href="#"]', function (e) {
  e.preventDefault();
});

// Console welcome message
console.log('%c Welcome to WorkOutGo! ', 'background: #32d14f; color: #fff; font-size: 16px; padding: 10px;');
console.log('%c Transform Your Body, Transform Your Life ', 'color: #32d14f; font-size: 14px;');

// ========== SIGNUP FORM HANDLING ==========
$(document).ready(function () {
  // Toggle password visibility for signup
  $('#togglePassword').click(function () {
    const passwordInput = $('#password');
    const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
    passwordInput.attr('type', type);
  });

  $('#toggleConfirmPassword').click(function () {
    const confirmPasswordInput = $('#confirmPassword');
    const type = confirmPasswordInput.attr('type') === 'password' ? 'text' : 'password';
    confirmPasswordInput.attr('type', type);
  });

  // Birth date validation - Check if user is at least 14 years old
  function validateBirthDate() {
    const birthDateInput = $('#birthDate');
    const birthDate = birthDateInput.val();
    const error = $('#birthDateError');

    if (!birthDate) {
      error.text('Please enter your birth date');
      birthDateInput.removeClass('valid').addClass('error');
      return false;
    }

    const today = new Date();
    const birthDateObj = new Date(birthDate);
    let age = today.getFullYear() - birthDateObj.getFullYear();
    const monthDiff = today.getMonth() - birthDateObj.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDateObj.getDate())) {
      age--;
    }

    if (age < 14) {
      error.text('You must be at least 14 years old to register');
      birthDateInput.removeClass('valid').addClass('error');
      return false;
    }

    error.text('');
    birthDateInput.removeClass('error').addClass('valid');
    return true;
  }

  // Birth date change event
  $('#birthDate').on('change blur', function () {
    if ($(this).val()) {
      validateBirthDate();
    }
  });

  // Handle signup form submission
  $('#signupForm').on('submit', function (e) {
    e.preventDefault();
    console.log("Signup form submit intercepted!");

    // Clear previous messages
    $('.error-message').text('');
    const msgBox = $('#messageBox');
    msgBox.text('').removeClass('alert-success alert-danger success error').hide();

    // Validate birth date before submission
    if (!validateBirthDate()) {
      console.warn("Signup validation failed: birth date too young or missing");
      msgBox
        .text('Please fix the errors before submitting')
        .removeClass('alert-success')
        .addClass('alert-danger error')
        .show();
      return false;
    }

    const formData = new FormData(this);
    const submitBtn = $(this).find('button[type="submit"], .signup-btn');

    console.log("Attempting signup for email:", formData.get('email'));

    // Disable submit button during processing
    submitBtn.prop('disabled', true).text('Processing...');

    $.ajax({
      url: 'actions/signup.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function (response) {
        console.log("Signup AJAX success:", response);
        if (response.success) {
          msgBox
            .text(response.message)
            .removeClass('alert-danger')
            .addClass('alert-success success')
            .show();

          // Redirect to login page after 2 seconds
          console.log("Redirecting to LoginPage.php in 2 seconds...");
          setTimeout(function () {
            window.location.href = 'LoginPage.php';
          }, 2000);
        } else {
          msgBox
            .text(response.message)
            .removeClass('alert-success')
            .addClass('alert-danger error')
            .show();
        }
      },
      error: function (xhr, status, error) {
        console.error("Signup AJAX error status:", status);
        console.error("Signup AJAX error description:", error);
        console.error("Signup AJAX response text:", xhr.responseText);

        let errorMsg = 'An error occurred. Please try again.';
        try {
          const parsed = JSON.parse(xhr.responseText);
          if (parsed && parsed.message) {
            errorMsg = parsed.message;
          }
        } catch (e) {
          if (xhr.responseText && xhr.responseText.includes('Fatal error')) {
            errorMsg = 'Server Fatal Error: Please check server logs.';
          } else if (xhr.responseText) {
            errorMsg = 'Server Error: ' + xhr.responseText.substring(0, 100);
          }
        }

        msgBox
          .text(errorMsg)
          .removeClass('alert-success')
          .addClass('alert-danger error')
          .show();
      },
      complete: function () {
        console.log("Signup AJAX complete");
        submitBtn.prop('disabled', false).text('Sign Up');
      }
    });
  });
});

// ========== LOGIN FORM HANDLING ==========
$(document).ready(function () {
  // Toggle password visibility for login
  $('#toggleLoginPassword').click(function () {
    const passwordInput = $('#loginPassword, #password');
    const type = passwordInput.attr('type') === 'password' ? 'text' : 'password';
    passwordInput.attr('type', type);
  });

  // Handle login form submission
  $('#loginForm').on('submit', function (e) {
    e.preventDefault();
    console.log("Login form submit intercepted!");

    // Clear previous messages
    $('.error-message').text('');
    const msgBox = $('#loginMessageBox, #messageBox');
    msgBox.text('').removeClass('alert-success alert-danger success error').hide();

    const formData = new FormData(this);
    const submitBtn = $(this).find('button[type="submit"], .login-btn');

    console.log("Attempting login for email:", formData.get('email'));

    // Disable submit button during processing
    submitBtn.prop('disabled', true).text('Logging in...');

    $.ajax({
      url: 'actions/login.php',
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      success: function (response) {
        console.log("Login AJAX success:", response);
        if (response.success) {
          msgBox
            .text(response.message)
            .removeClass('alert-danger')
            .addClass('alert-success success')
            .show();

          // Redirect to dashboard
          console.log("Redirecting to:", response.redirect || 'dashboard.php');
          setTimeout(function () {
            window.location.href = response.redirect || 'dashboard.php';
          }, 1000);
        } else {
          msgBox
            .text(response.message)
            .removeClass('alert-success')
            .addClass('alert-danger error')
            .show();
        }
      },
      error: function (xhr, status, error) {
        console.error("Login AJAX error status:", status);
        console.error("Login AJAX error description:", error);
        console.error("Login AJAX response text:", xhr.responseText);

        let errorMsg = 'An error occurred. Please try again.';
        // Attempt to parse response as JSON in case dataType was mismatched
        try {
          const parsed = JSON.parse(xhr.responseText);
          if (parsed && parsed.message) {
            errorMsg = parsed.message;
          }
        } catch (e) {
          // If response is not JSON, check if it contains a PHP error
          if (xhr.responseText && xhr.responseText.includes('Fatal error')) {
            errorMsg = 'Server Fatal Error: Please contact support or check server logs.';
          } else if (xhr.responseText) {
            errorMsg = 'Server Error: ' + xhr.responseText.substring(0, 100);
          }
        }

        msgBox
          .text(errorMsg)
          .removeClass('alert-success')
          .addClass('alert-danger error')
          .show();
      },
      complete: function () {
        console.log("Login AJAX complete");
        submitBtn.prop('disabled', false).text('Login');
      }
    });
  });
});

// ========== CUSTOM ALERT & CONFIRM DIALOGS ==========
window.customAlert = function(message, type = 'success') {
  return new Promise((resolve) => {
    // Generate unique ID
    const modalId = 'customAlertModal_' + Date.now();
    const glowClass = type === 'danger' || type === 'error' ? 'modal-danger' : 'modal-success';
    const titleColor = type === 'danger' || type === 'error' ? '#ef4444' : '#32d14f';
    const titleText = type === 'danger' || type === 'error' ? 'Error' : 'Notification';

    // HTML Template
    const modalHTML = `
      <div id="${modalId}" class="modal-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; z-index: 99999; opacity: 0; transition: opacity 0.3s ease;">
        <div class="modal-content ${glowClass}" style="width: 90%; max-width: 450px; padding: 25px !important; text-align: center; animation: modalFadeInSlide 0.3s ease forwards;">
          <div style="margin-bottom: 20px;">
            <h3 class="modal-title" style="color: ${titleColor} !important; margin: 0;">${titleText}</h3>
          </div>
          <div style="margin-bottom: 25px; font-size: 1.05rem; line-height: 1.5; color: #cbd7e6;">
            ${message}
          </div>
          <div class="modal-footer" style="display: flex; justify-content: center; padding: 0 !important; border: none !important;">
            <button class="btn-primary ok-btn" style="min-width: 120px;">OK</button>
          </div>
        </div>
      </div>
    `;

    // Append to body
    $('body').append(modalHTML);
    const $modal = $(`#${modalId}`);

    // Trigger fade in
    setTimeout(() => {
      $modal.css('opacity', '1');
    }, 10);

    // Button click handler
    $modal.find('.ok-btn').on('click', function() {
      // Fade out
      $modal.css('opacity', '0');
      setTimeout(() => {
        $modal.remove();
        resolve(true);
      }, 300);
    });
  });
};

window.customConfirm = function(message, type = 'success') {
  return new Promise((resolve) => {
    // Generate unique ID
    const modalId = 'customConfirmModal_' + Date.now();
    const glowClass = type === 'danger' || type === 'error' ? 'modal-danger' : 'modal-success';
    const titleColor = type === 'danger' || type === 'error' ? '#ef4444' : '#32d14f';
    const titleText = type === 'danger' || type === 'error' ? 'Confirm Action' : 'Are you sure?';
    
    const confirmBtnId = 'confirmBtn_' + Date.now();
    const confirmBtnStyle = type === 'danger' || type === 'error' 
      ? 'background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3) !important;' 
      : 'background: linear-gradient(135deg, #32d14f 0%, #28a745 100%) !important; box-shadow: 0 4px 15px rgba(50, 209, 79, 0.3) !important;';

    // HTML Template
    const modalHTML = `
      <div id="${modalId}" class="modal-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; z-index: 99999; opacity: 0; transition: opacity 0.3s ease;">
        <div class="modal-content ${glowClass}" style="width: 90%; max-width: 450px; padding: 25px !important; text-align: center; animation: modalFadeInSlide 0.3s ease forwards;">
          <div style="margin-bottom: 20px;">
            <h3 class="modal-title" style="color: ${titleColor} !important; margin: 0;">${titleText}</h3>
          </div>
          <div style="margin-bottom: 25px; font-size: 1.05rem; line-height: 1.5; color: #cbd7e6;">
            ${message}
          </div>
          <div class="modal-footer" style="display: flex; justify-content: center; gap: 15px; padding: 0 !important; border: none !important;">
            <button class="btn-secondary cancel-btn" style="min-width: 120px;">Cancel</button>
            <button id="${confirmBtnId}" class="btn-primary confirm-btn" style="min-width: 120px; ${confirmBtnStyle}">Confirm</button>
          </div>
        </div>
      </div>
    `;

    // Append to body
    $('body').append(modalHTML);
    const $modal = $(`#${modalId}`);

    // Trigger fade in
    setTimeout(() => {
      $modal.css('opacity', '1');
    }, 10);

    // Cancel click handler
    $modal.find('.cancel-btn').on('click', function() {
      $modal.css('opacity', '0');
      setTimeout(() => {
        $modal.remove();
        resolve(false);
      }, 300);
    });

    // Confirm click handler
    $modal.find('.confirm-btn').on('click', function() {
      $modal.css('opacity', '0');
      setTimeout(() => {
        $modal.remove();
        resolve(true);
      }, 300);
    });
  });
};

