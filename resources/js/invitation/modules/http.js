/** Pembungkus fetch dengan CSRF dan penerjemahan galat validasi Laravel. */
export async function postJson(url, payload) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify(payload),
    });

    const body = await response.json().catch(() => ({}));

    if (response.ok) return body;

    const error = new Error(body.message ?? `HTTP ${response.status}`);

    error.status = response.status;
    error.userMessage = response.status === 429
        ? 'Terlalu banyak percobaan. Coba lagi sebentar lagi.'
        : (firstValidationError(body) ?? body.message);

    throw error;
}

export async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });

    if (!response.ok) throw new Error(`HTTP ${response.status}`);

    return response.json();
}

function firstValidationError(body) {
    const errors = body?.errors;

    if (!errors) return null;

    const first = Object.values(errors)[0];

    return Array.isArray(first) ? first[0] : null;
}
