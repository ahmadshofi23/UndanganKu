/*
 * Bundle halaman undangan.
 *
 * Vanilla JS, tanpa framework: halaman ini harus tetap di bawah anggaran
 * performa dokumen 11 dan tidak boleh mengimpor apa pun dari bundle `app`
 * (Vue/Inertia tidak pernah dikirim ke tamu undangan).
 *
 * CSS-nya didaftarkan sebagai entri Vite tersendiri di vite.config.js,
 * bukan diimpor dari sini, supaya tidak tergandakan ke dalam chunk JS.
 */

import { initReveal } from './modules/reveal.js';
import { initCover } from './modules/cover.js';
import { initCountdown } from './modules/countdown.js';
import { initGallery } from './modules/gallery.js';
import { initMusic } from './modules/music.js';
import { initRsvp } from './modules/rsvp.js';
import { initWishes } from './modules/wishes.js';
import { initGift } from './modules/gift.js';
import { initBottomNav } from './modules/bottomnav.js';
import { initVideo } from './modules/video.js';

document.documentElement.classList.remove('no-js');

const boot = () => {
    const music = initMusic();

    initReveal();
    initCover({ onOpen: () => music?.autostart() });
    initCountdown();
    initGallery();
    initVideo();
    initRsvp();
    initWishes();
    initGift();
    initBottomNav();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
