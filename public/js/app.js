document.addEventListener('DOMContentLoaded', () => {
    const toastElList = document.querySelectorAll('.toast.auto-toast');
    toastElList.forEach((toastEl) => {
        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = new window.bootstrap.Toast(toastEl, { delay: 4500 });
            toast.show();
        }
    });

    const navbar = document.querySelector('.public-navbar');
    const updateNavbar = () => {
        if (navbar) {
            navbar.classList.toggle('is-scrolled', window.scrollY > 16);
        }
    };
    updateNavbar();
    window.addEventListener('scroll', updateNavbar, { passive: true });

    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, revealObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px' });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    document.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const target = document.querySelector(link.getAttribute('href'));
            if (target) {
                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});
