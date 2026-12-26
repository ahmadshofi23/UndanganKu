/** Menandai item navigasi yang sedang terlihat di layar. */
export function initBottomNav() {
    const nav = document.querySelector('[data-uk-bottomnav]');

    if (!nav || !('IntersectionObserver' in window)) return;

    const items = [...nav.querySelectorAll('.uk-bottomnav__item')];
    const sections = items
        .map((item) => document.getElementById(item.dataset.target))
        .filter(Boolean);

    if (sections.length === 0) return;

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                items.forEach((item) => {
                    item.classList.toggle('is-active', item.dataset.target === entry.target.id);
                });
            });
        },
        { rootMargin: '-45% 0px -45% 0px' },
    );

    sections.forEach((section) => observer.observe(section));
}
