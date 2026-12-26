/*
 * Facade video: sampul statis dulu, iframe baru disisipkan saat ditekan.
 *
 * Tujuannya anggaran performa dokumen 11. Pemutar YouTube menarik beberapa
 * ratus kilobyte skrip pihak ketiga; sebagian besar tamu tidak pernah
 * menontonnya, jadi biaya itu tidak boleh dibayar di muat awal.
 */
export function initVideo() {
    document.querySelectorAll('[data-uk-video]').forEach((frame) => {
        const button = frame.querySelector('[data-uk-video-play]');
        const embed = frame.dataset.embed;

        if (!button || !embed) {
            return;
        }

        button.addEventListener(
            'click',
            () => {
                const iframe = document.createElement('iframe');

                // autoplay=1 hanya di sini: tamu baru saja menekan putar, jadi
                // ini bukan suara yang muncul tanpa diminta.
                iframe.src = `${embed}${embed.includes('?') ? '&' : '?'}autoplay=1`;
                iframe.title = button.querySelector('.uk-video__label')?.textContent?.trim() ?? 'Video';
                iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
                iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                iframe.allowFullscreen = true;

                frame.replaceChildren(iframe);
            },
            { once: true },
        );
    });
}
