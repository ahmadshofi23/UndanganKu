import { postJson } from './http.js';

/**
 * Pengiriman RSVP. Satu formulir untuk kehadiran dan ucapan, sehingga tamu
 * tidak mengisi nama dua kali (dokumen 03 §rsvps).
 */
export function initRsvp() {
    document.querySelectorAll('[data-uk-rsvp]').forEach(setup);
}

function setup(form) {
    const feedback = form.querySelector('.uk-rsvp__feedback');
    const submit = form.querySelector('.uk-rsvp__submit');
    const headcount = form.querySelector('[data-uk-headcount]');
    const original = submit?.textContent;
    const isRegistered = Boolean(document.body.dataset.guestToken);

    // Jumlah tamu hanya relevan bila hadir
    const syncHeadcount = () => {
        if (!headcount) return;
        const value = form.querySelector('input[name="attendance"]:checked')?.value;
        headcount.hidden = value !== 'hadir';
    };

    form.querySelectorAll('input[name="attendance"]').forEach((input) => {
        input.addEventListener('change', syncHeadcount);
    });
    syncHeadcount();

    const say = (message, kind) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.classList.toggle('is-error', kind === 'error');
        feedback.classList.toggle('is-success', kind === 'success');
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submit) {
            submit.disabled = true;
            submit.textContent = '…';
        }

        const payload = Object.fromEntries(new FormData(form).entries());
        payload.guest_token = document.body.dataset.guestToken || '';

        try {
            const response = await postJson(form.dataset.endpoint, payload);

            // Tema boleh menetapkan kalimat suksesnya sendiri; bila tidak,
            // pesan dari server yang dipakai.
            say(form.dataset.successText || response.message, 'success');

            const message = form.querySelector('textarea[name="message"]');
            if (message) message.value = '';

            // Beri tahu daftar ucapan agar menambahkan baris baru tanpa reload
            if (response.data?.is_approved && response.data?.message) {
                document.dispatchEvent(new CustomEvent('uk:wish-added', { detail: response.data }));
            }

            if (!submit) return;

            /*
             * Tamu terdaftar boleh mengirim ulang: server memakai
             * updateOrCreate, jadi barisnya diperbarui, bukan digandakan.
             * Tamu tanpa token tidak punya kunci itu, sehingga kiriman kedua
             * akan membuat baris baru — tombolnya dikunci.
             */
            if (isRegistered) {
                submit.disabled = false;
                submit.textContent = submit.dataset.updateLabel ?? original;
            } else {
                submit.textContent = original;
            }
        } catch (error) {
            say(error.userMessage ?? window.ukMessages?.rsvpError ?? 'Gagal mengirim. Periksa koneksi lalu coba lagi.', 'error');
            if (submit) {
                submit.disabled = false;
                submit.textContent = original;
            }
        }
    });
}
