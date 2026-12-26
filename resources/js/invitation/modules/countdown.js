/**
 * Hitung mundur dengan tiga keadaan: menuju acara, sedang berlangsung, selesai.
 * Waktu acara dikirim server dalam ISO-8601 beroffset, jadi zona peramban tamu
 * tidak mempengaruhi hasil.
 */
export function initCountdown() {
    document.querySelectorAll('[data-uk-countdown]').forEach(setup);
}

function setup(root) {
    const start = Date.parse(root.dataset.start);
    const end = Date.parse(root.dataset.end);

    if (Number.isNaN(start)) return;

    const boxes = root.querySelector('[data-state="upcoming"]');
    const ongoing = root.querySelector('[data-state="ongoing"]');
    const finished = root.querySelector('[data-state="finished"]');
    const units = {
        days: root.querySelector('[data-unit="days"]'),
        hours: root.querySelector('[data-unit="hours"]'),
        minutes: root.querySelector('[data-unit="minutes"]'),
        seconds: root.querySelector('[data-unit="seconds"]'),
    };

    const show = (el) => el && (el.hidden = false);
    const hide = (el) => el && (el.hidden = true);

    const tick = () => {
        const now = Date.now();

        if (now >= end) {
            hide(boxes); hide(ongoing); show(finished);
            return true;
        }

        if (now >= start) {
            hide(boxes); hide(finished); show(ongoing);
            return false;
        }

        const diff = Math.floor((start - now) / 1000);
        const pad = (n) => String(n).padStart(2, '0');

        if (units.days) units.days.textContent = String(Math.floor(diff / 86400));
        if (units.hours) units.hours.textContent = pad(Math.floor(diff / 3600) % 24);
        if (units.minutes) units.minutes.textContent = pad(Math.floor(diff / 60) % 60);
        if (units.seconds) units.seconds.textContent = pad(diff % 60);

        return false;
    };

    if (tick()) return;

    const timer = setInterval(() => {
        if (tick()) clearInterval(timer);
    }, 1000);

    // Tab yang disembunyikan membekukan interval; segarkan saat kembali.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) tick();
    });
}
