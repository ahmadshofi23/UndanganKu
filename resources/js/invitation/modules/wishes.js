import { getJson } from './http.js';

/**
 * Daftar ucapan. Sepuluh pertama sudah dirender server; sisanya diambil
 * bertahap memakai keyset pagination agar urutan tidak bergeser.
 */
export function initWishes() {
    document.querySelectorAll('[data-uk-wishes]').forEach(setup);
}

function setup(root) {
    const list = root.querySelector('[data-uk-wishes-list]');
    const more = root.querySelector('[data-uk-wishes-more]');
    const counter = root.querySelector('[data-uk-wishes-count]');
    const endpoint = root.dataset.endpoint;

    let before = Number(list?.lastElementChild?.dataset.id) || null;

    const render = (wish, position = 'beforeend') => {
        root.querySelector('[data-uk-wishes-empty]')?.remove();
        list?.insertAdjacentHTML(position, template(wish));
    };

    document.addEventListener('uk:wish-added', (event) => {
        render(event.detail, 'afterbegin');
        bumpCounter(counter, 1);
    });

    if (!more || !endpoint) return;

    more.addEventListener('click', async () => {
        const label = more.textContent;
        more.disabled = true;
        more.textContent = '…';

        try {
            const url = new URL(endpoint, window.location.origin);
            if (before) url.searchParams.set('before', String(before));

            const { data, meta } = await getJson(url.toString());

            data.forEach((wish) => render(wish));
            before = meta.next_before;

            if (!meta.has_more) {
                more.remove();
                return;
            }

            more.disabled = false;
            more.textContent = label;
        } catch {
            more.disabled = false;
            more.textContent = label;
        }
    });
}

function bumpCounter(counter, delta) {
    if (!counter) return;
    const current = Number(counter.textContent.replace(/\D+/g, '')) || 0;
    counter.textContent = counter.textContent.replace(/\d+/, String(current + delta));
}

function template(wish) {
    const badge = wish.attendance
        ? `<span class="uk-badge uk-badge--${escapeHtml(wish.attendance)}">${escapeHtml(wish.attendance_label ?? '')}</span>`
        : '';

    return `<li class="uk-wishes__item" data-id="${Number(wish.id)}">
        <div class="uk-wishes__head">
            <span class="uk-wishes__name">${escapeHtml(wish.name)}</span>${badge}
        </div>
        <p class="uk-wishes__message">${escapeHtml(wish.message ?? '')}</p>
        <time class="uk-wishes__time" datetime="${escapeHtml(wish.created_at ?? '')}">${escapeHtml(wish.created_at_human ?? '')}</time>
    </li>`;
}

/** Ucapan adalah masukan tamu: selalu di-escape sebelum masuk DOM. */
function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[char]);
}
