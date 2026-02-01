document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleSidebar');
    const closeBtn = document.getElementById('closeSidebar');
    const overlay = document.getElementById('overlay');
    
    // Pastikan semua elemen ada sebelum menambahkan event
    if (!sidebar || !toggleBtn) return;
    
    // Ambil status dari localStorage
    const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    
    // Terapkan status awal
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
    }
    
    // Toggle sidebar
    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        sidebar.classList.toggle('collapsed');
        const isNowCollapsed = sidebar.classList.contains('collapsed');
        
        localStorage.setItem('sidebarCollapsed', isNowCollapsed);
        
        // Perbarui ikon
        const icon = toggleBtn.querySelector('i');
        if (icon) {
            if (isNowCollapsed) {
                icon.classList.replace('fa-bars', 'fa-arrow-left');
            } else {
                icon.classList.replace('fa-arrow-left', 'fa-bars');
            }
        }
    });
    
    // Tutup sidebar saat klik di luar
    document.addEventListener('click', function(e) {
        if (window.innerWidth < 992 && sidebar.classList.contains('collapsed')) {
            if (!sidebar.contains(e.target) && e.target !== toggleBtn) {
                sidebar.classList.add('collapsed');
                localStorage.setItem('sidebarCollapsed', 'true');
                
                // Perbarui ikon
                const icon = toggleBtn.querySelector('i');
                if (icon) {
                    icon.classList.replace('fa-bars', 'fa-arrow-left');
                }
            }
        }
    });
    
    // Tombol close untuk mobile
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            sidebar.classList.add('collapsed');
            localStorage.setItem('sidebarCollapsed', 'true');
            
            // Perbarui ikon
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.classList.replace('fa-bars', 'fa-arrow-left');
            }
        });
    }
    
    // Atur status awal
    const icon = toggleBtn.querySelector('i');
    if (icon) {
        if (isCollapsed) {
            icon.classList.replace('fa-bars', 'fa-arrow-left');
        } else {
            icon.classList.replace('fa-arrow-left', 'fa-bars');
        }
    }
});