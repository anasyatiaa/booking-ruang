// BookingRuang — Global JS

// Mobile sidebar toggle
document.addEventListener('DOMContentLoaded', () => {
    // Add hamburger button if on mobile
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const topbar = document.querySelector('.topbar');
    if (topbar && window.innerWidth <= 768) {
        const btn = document.createElement('button');
        btn.id = 'sidebarToggle';
        btn.innerHTML = '☰';
        btn.style.cssText = 'background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:white;font-size:1.2rem;width:38px;height:38px;cursor:pointer;display:flex;align-items:center;justify-content:center;';
        btn.addEventListener('click', () => sidebar.classList.toggle('open'));
        topbar.querySelector('.topbar-title').before(btn);
    }

    // Close sidebar when clicking outside (mobile)
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768 && sidebar && !sidebar.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
});

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});
