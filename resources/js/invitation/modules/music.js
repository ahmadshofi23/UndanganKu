/**
 * Pemutar musik. Sumber audio baru dipasang setelah tamu menekan "Buka
 * Undangan", jadi berkas MP3 tidak pernah ikut terunduh di muatan awal.
 */
export function initMusic() {
    const root = document.querySelector('[data-uk-music]');

    if (!root) return null;

    const audio = root.querySelector('[data-uk-music-el]');
    const button = root.querySelector('[data-uk-music-toggle]');
    const src = root.dataset.src;

    if (!audio || !button || !src) {
        root.remove();
        return null;
    }

    let loaded = false;

    const load = () => {
        if (loaded) return;
        audio.src = src;
        audio.loop = root.dataset.loop === '1';
        loaded = true;
    };

    const setState = (playing) => {
        root.classList.toggle('is-playing', playing);
        button.setAttribute('aria-label', button.dataset[playing ? 'pauseLabel' : 'playLabel'] ?? button.getAttribute('aria-label'));
        button.setAttribute('aria-pressed', String(playing));
    };

    const play = async () => {
        load();
        try {
            await audio.play();
            setState(true);
        } catch {
            // Autoplay ditolak peramban: biarkan tamu menekan tombol sendiri.
            setState(false);
        }
    };

    button.addEventListener('click', () => {
        if (audio.paused) {
            play();
        } else {
            audio.pause();
            setState(false);
        }
    });

    audio.addEventListener('pause', () => setState(false));
    audio.addEventListener('play', () => setState(true));

    // Hemat baterai: jeda saat tab ditinggalkan, lanjut saat kembali.
    let wasPlaying = false;
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            wasPlaying = !audio.paused;
            audio.pause();
        } else if (wasPlaying) {
            audio.play().catch(() => {});
        }
    });

    return { autostart: play };
}
