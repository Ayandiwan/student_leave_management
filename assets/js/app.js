document.addEventListener('DOMContentLoaded', function () {
    // 1. Sidebar toggle for mobile responsive
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    const sidebar = document.querySelector('.sidebar');
    if (sidebarCollapse && sidebar) {
        sidebarCollapse.addEventListener('click', function () {
            sidebar.classList.toggle('active');
        });
    }

    // 2. Dark Mode Toggle
    const themeToggle = document.getElementById('themeToggle');
    const htmlElement = document.documentElement;

    // Load active theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    htmlElement.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const currentTheme = htmlElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            htmlElement.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
            
            // Log dark mode activity via AJAX (Optional audit log tracking)
            fetchActivityLog('Toggled UI theme to ' + newTheme);
        });
    }

    function updateThemeIcon(theme) {
        if (!themeToggle) return;
        const icon = themeToggle.querySelector('i');
        if (icon) {
            if (theme === 'dark') {
                icon.className = 'bi bi-sun-fill text-warning';
            } else {
                icon.className = 'bi bi-moon-stars-fill text-primary';
            }
        }
    }

    // Helper to log user toggles asynchronously
    function fetchActivityLog(actionMsg) {
        // Minimal fetch call to an activity logger endpoint if logged in
        fetch('../includes/log_activity.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=' + encodeURIComponent(actionMsg)
        }).catch(err => {});
    }

    // 3. Auto Calculation of Leave Days
    const fromDateInput = document.getElementById('from_date');
    const toDateInput = document.getElementById('to_date');
    const totalDaysInput = document.getElementById('total_days');

    if (fromDateInput && toDateInput && totalDaysInput) {
        function calculateDays() {
            const fromDateStr = fromDateInput.value;
            const toDateStr = toDateInput.value;

            if (fromDateStr && toDateStr) {
                const fromDate = new Date(fromDateStr);
                const toDate = new Date(toDateStr);

                // Ensure dates are valid
                if (!isNaN(fromDate.getTime()) && !isNaN(toDate.getTime())) {
                    const timeDiff = toDate.getTime() - fromDate.getTime();
                    
                    if (timeDiff < 0) {
                        totalDaysInput.value = '0';
                        toDateInput.setCustomValidity('To Date must be greater than or equal to From Date');
                    } else {
                        // Calculate days including both start and end date
                        const dayDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                        totalDaysInput.value = dayDiff;
                        toDateInput.setCustomValidity('');
                    }
                }
            } else {
                totalDaysInput.value = '';
            }
        }

        fromDateInput.addEventListener('change', calculateDays);
        toDateInput.addEventListener('change', calculateDays);
    }

    // 4. Client Side Password Validation
    const password = document.getElementById("password");
    const confirmPassword = document.getElementById("confirm_password");
    const registerForm = document.getElementById("registerForm");

    if (password && confirmPassword && registerForm) {
        function validatePassword() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords do not match");
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
        password.addEventListener('change', validatePassword);
        confirmPassword.addEventListener('keyup', validatePassword);
    }
});
