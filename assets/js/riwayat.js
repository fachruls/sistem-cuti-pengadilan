document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const overlay = document.getElementById('overlay');
    const mainContent = document.getElementById('mainContent');

    if (!sidebar || !menuToggle) return;

    function openSidebar() {
        sidebar.classList.add('show');
        mainContent.classList.add('shifted');
        overlay.style.display = 'block';
    }

    function closeSidebar() {
        sidebar.classList.remove('show');
        mainContent.classList.remove('shifted');
        overlay.style.display = 'none';
    }

    menuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        e.preventDefault();
        openSidebar();
    });

    menuToggle.addEventListener('touchstart', function(e) {
        e.stopPropagation();
        e.preventDefault();
        openSidebar();
    });

    overlay.addEventListener('click', function() {
        closeSidebar();
    });

    document.addEventListener('click', function(e) {
        if (window.innerWidth < 992 && sidebar.classList.contains('show')) {
            if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                closeSidebar();
            }
        }
    });
});