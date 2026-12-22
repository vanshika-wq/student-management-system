/**
 * Minimal UI Helpers (Vanilla JavaScript)
 */
document.addEventListener('DOMContentLoaded', function () {
    // Mobile navigation toggle
    var menuBtn = document.getElementById('mobileMenuBtn');
    var navLinks = document.getElementById('navLinks');
    if (menuBtn && navLinks) {
        menuBtn.addEventListener('click', function () {
            var isOpen = navLinks.classList.toggle('open');
            menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Dismissible flash alerts + gentle auto-hide
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertBox = btn.closest('.alert');
            if (alertBox) {
                alertBox.remove();
            }
        });
    });

    document.querySelectorAll('.alert.auto-dismiss').forEach(function (alertBox) {
        setTimeout(function () {
            alertBox.style.transition = 'opacity 0.3s ease';
            alertBox.style.opacity = '0';
            setTimeout(function () {
                alertBox.remove();
            }, 300);
        }, 5000);
    });

    // Delete confirmation prompt
    document.querySelectorAll('form.confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var customMessage = form.getAttribute('data-message');
            var studentName = form.getAttribute('data-name') || 'this student';
            var msg = customMessage || ('Are you sure you want to delete ' + studentName + '? This also removes their attendance and marks history.');
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Show / hide password toggle
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-target');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        });
    });

    // Mark all students as Present on Attendance page
    var markAllBtn = document.getElementById('markAllPresentBtn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function () {
            document.querySelectorAll('input[type="radio"][value="Present"]').forEach(function (radio) {
                radio.checked = true;
            });
        });
    }
});
