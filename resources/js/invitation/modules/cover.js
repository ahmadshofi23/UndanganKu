/**
 * Tombol "Buka Undangan". Satu-satunya pintu untuk melepas kunci gulir dan
 * memulai musik, karena peramban seluler hanya mengizinkan autoplay audio
 * setelah interaksi pengguna (dokumen 10 §3).
 */
export function initCover({ onOpen } = {}) {
    const button = document.querySelector('[data-uk-open]');

    if (!button) {
        document.body.classList.remove('is-locked');
        return;
    }

    button.addEventListener(
        'click',
        () => {
            document.body.classList.remove('is-locked');
            window.scrollTo({ top: 0, behavior: 'auto' });

            // Beri satu frame agar section di bawah cover sudah terpasang
            // sebelum animasi masuk layar dihitung.
            requestAnimationFrame(() => {
                document.querySelector('.uk-shell')?.classList.add('is-open');
                onOpen?.();
            });
        },
        { once: true },
    );
}
