import { getJson } from './http.js';

/**
 * Modal amplop digital. Nomor rekening diambil saat modal dibuka, tidak pernah
 * ada di HTML awal (dokumen 12 §6).
 */
export function initGift() {
    document.querySelectorAll('[data-uk-gift]').forEach(setup);
}

function setup(root) {
    const body = root.querySelector('[data-uk-gift-body]');

    if (!body) return;

    let loaded = false;

    const load = async () => {
        if (loaded) return;

        try {
            const { data } = await getJson(root.dataset.endpoint);
            body.innerHTML = data.map(card).join('');
            bindCopy(body);
            loaded = true;
        } catch {
            body.innerHTML = '<p class="uk-modal__loading">Gagal memuat. Coba lagi.</p>';
        }
    };

    // Varian accordion: <details>, tanpa modal.
    const details = root.querySelector('[data-uk-gift-details]');

    if (details) {
        details.addEventListener('toggle', () => {
            if (details.open) load();
        });

        return;
    }

    const dialog = root.querySelector('[data-uk-gift-dialog]');
    const trigger = root.querySelector('[data-uk-gift-open]');

    if (!dialog || !trigger || typeof dialog.showModal !== 'function') return;

    trigger.addEventListener('click', () => {
        dialog.showModal();
        load();
    });

    root.querySelector('[data-uk-gift-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
}

function card(gift) {
    if (gift.type === 'address') {
        return `<div class="uk-account">
            <span class="uk-account__provider">Alamat</span>
            <p class="uk-account__name">${escapeHtml(gift.address ?? '')}</p>
            ${gift.note ? `<p class="uk-account__name">${escapeHtml(gift.note)}</p>` : ''}
        </div>`;
    }

    const qr = gift.qr_url
        ? `<img class="uk-account__qr" src="${escapeHtml(gift.qr_url)}" alt="QRIS ${escapeHtml(gift.provider ?? '')}" loading="lazy" decoding="async">`
        : '';

    const copy = gift.account_number
        ? `<button type="button" class="uk-btn uk-btn--ghost" data-copy="${escapeHtml(gift.account_number)}">Salin</button>`
        : '';

    return `<div class="uk-account">
        <span class="uk-account__provider">${escapeHtml(gift.provider ?? '')}</span>
        ${gift.account_number ? `<p class="uk-account__number">${escapeHtml(gift.account_number)}</p>` : ''}
        ${gift.account_name ? `<p class="uk-account__name">a.n. ${escapeHtml(gift.account_name)}</p>` : ''}
        ${qr}${copy}
    </div>`;
}

/** Satu tombol salin per rekening, bukan satu untuk semua. */
function bindCopy(scope) {
    scope.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const label = button.textContent;

            try {
                await navigator.clipboard.writeText(button.dataset.copy);
            } catch {
                // Peramban tanpa izin clipboard: pilih teksnya agar bisa disalin manual
                const range = document.createRange();
                range.selectNodeContents(button.closest('.uk-account').querySelector('.uk-account__number'));
                window.getSelection()?.removeAllRanges();
                window.getSelection()?.addRange(range);
            }

            button.textContent = 'Tersalin';
            setTimeout(() => { button.textContent = label; }, 1800);
        });
    });
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
}
