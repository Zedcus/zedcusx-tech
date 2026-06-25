// Minimal admin JS
document.addEventListener('DOMContentLoaded', function () {
    // small enhancement: focus first input on login page
    var el = document.querySelector('form input[name="username"]');
    if (el) el.focus();

    // Hamburger menu toggle
    var menuBtn = document.getElementById('admin-menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', function() {
            document.querySelector('.admin-nav').classList.toggle('active');
        });
    }
});
