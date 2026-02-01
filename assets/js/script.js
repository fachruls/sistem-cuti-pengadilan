document.addEventListener('DOMContentLoaded', function() {
    // Sidebar collapse functionality
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    const toggleBtn = document.querySelector('.toggle-btn');
    
    // Check if sidebar was collapsed before
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
        mainContent.style.marginLeft = '80px';
    }
    
    // Toggle sidebar on button click
    toggleBtn.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        if (sidebar.classList.contains('collapsed')) {
            mainContent.style.marginLeft = '80px';
            localStorage.setItem('sidebarCollapsed', 'true');
        } else {
            mainContent.style.marginLeft = '280px';
            localStorage.setItem('sidebarCollapsed', 'false');
        }
    });
    
    // Mobile sidebar toggle
    const mobileToggleBtn = document.querySelector('.mobile-toggle-btn');
    const sidebarOverlay = document.querySelector('.sidebar-overlay');
    
    if (mobileToggleBtn) {
        mobileToggleBtn.addEventListener('click', function() {
            sidebar.classList.add('show');
            sidebarOverlay.style.display = 'block';
        });
    }
    
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.style.display = 'none';
        });
    }
    
    // Auto calculate leave duration
    window.hitungLama = function() {
        const mulai = document.getElementById('mulai');
        const selesai = document.getElementById('selesai');
        const lama = document.getElementById('lama');
        
        if (mulai.value && selesai.value) {
            const startDate = new Date(mulai.value);
            const endDate = new Date(selesai.value);
            
            if (endDate < startDate) {
                alert('Tanggal selesai tidak boleh lebih awal dari tanggal mulai!');
                selesai.value = '';
                lama.value = '';
                return;
            }
            
            // Calculate difference in days (including start and end dates)
            const diffTime = Math.abs(endDate - startDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
            
            lama.value = diffDays + ' hari';
        }
    }
    
    // Confirmation dialogs
    const confirmLinks = document.querySelectorAll('.confirm-action');
    confirmLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melakukan tindakan ini?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});