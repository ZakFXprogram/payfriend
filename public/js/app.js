// Register Service Worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js')
        .then(reg => console.log('SW registered:', reg.scope))
        .catch(err => console.warn('SW registration failed:', err));
}

// Auto-dismiss flash messages
document.addEventListener('DOMContentLoaded', () => {
    const flash = document.getElementById('flash-message');
    if (flash) {
        flash.style.animation = 'slideDown 0.3s ease-out';
        setTimeout(() => {
            flash.style.transition = 'opacity 0.3s, transform 0.3s';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-10px)';
            setTimeout(() => flash.remove(), 300);
        }, 3500);
    }
});

// Add slide-down animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }
`;
document.head.appendChild(style);

// Haptic feedback on button tap (iOS)
document.querySelectorAll('.btn, .btn-primary, .btn-secondary, .btn-danger').forEach(btn => {
    btn.addEventListener('touchstart', () => {
        if (navigator.vibrate) navigator.vibrate(10);
    }, { passive: true });
});
