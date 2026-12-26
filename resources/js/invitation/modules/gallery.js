/** Galeri: tombol "Lihat Semua" dan lightbox berbasis <dialog>. */
export function initGallery() {
    document.querySelectorAll('[data-uk-gallery]').forEach(setup);
}

function setup(root) {
    const items = [...root.querySelectorAll('.uk-gallery__item')];
    const more = root.querySelector('[data-uk-gallery-more]');

    more?.addEventListener('click', () => {
        items.forEach((item) => item.classList.remove('is-hidden'));
        more.remove();
    }, { once: true });

    const dialog = root.querySelector('[data-uk-lightbox-dialog]');

    if (!dialog || typeof dialog.showModal !== 'function') return;

    const image = dialog.querySelector('.uk-lightbox__img');
    const sources = items.map((item) => {
        const img = item.querySelector('img');
        return { src: img?.currentSrc || img?.src, alt: img?.alt ?? '' };
    });

    let index = 0;

    const render = () => {
        const source = sources[index];
        if (!source?.src) return;
        image.src = source.src;
        image.alt = source.alt;
    };

    const open = (i) => {
        index = i;
        render();
        dialog.showModal();
    };

    const step = (delta) => {
        index = (index + delta + sources.length) % sources.length;
        render();
    };

    items.forEach((item) => {
        item.addEventListener('click', () => open(Number(item.dataset.ukLightbox)));
    });

    dialog.querySelector('[data-uk-lightbox-close]')?.addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-uk-lightbox-prev]')?.addEventListener('click', () => step(-1));
    dialog.querySelector('[data-uk-lightbox-next]')?.addEventListener('click', () => step(1));

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') step(-1);
        if (event.key === 'ArrowRight') step(1);
    });

    // Ketuk area gelap di luar gambar untuk menutup
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    // Geser kiri/kanan di layar sentuh
    let touchX = null;
    dialog.addEventListener('touchstart', (e) => { touchX = e.changedTouches[0].clientX; }, { passive: true });
    dialog.addEventListener('touchend', (e) => {
        if (touchX === null) return;
        const delta = e.changedTouches[0].clientX - touchX;
        if (Math.abs(delta) > 50) step(delta < 0 ? 1 : -1);
        touchX = null;
    }, { passive: true });
}
