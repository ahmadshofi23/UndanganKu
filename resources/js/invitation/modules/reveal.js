/** Memunculkan section saat masuk layar. Sekali muncul, tidak disembunyikan lagi. */
export function initReveal() {
    const targets = document.querySelectorAll('.uk-reveal');

    if (targets.length === 0) return;

    // Tanpa IntersectionObserver (peramban lama): tampilkan semua.
    if (!('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -12% 0px', threshold: 0.08 },
    );

    targets.forEach((el) => observer.observe(el));
}
