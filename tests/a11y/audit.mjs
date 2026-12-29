/**
 * Audit aksesibilitas dengan axe-core.
 *
 * Roadmap menetapkan "tidak ada pelanggaran aksesibilitas level
 * serious/critical" sebagai salah satu syarat selesai tiap fase, tapi
 * belum pernah benar-benar dijalankan. Skrip ini yang menjalankannya.
 *
 *   node tests/a11y/audit.mjs [--url=http://localhost:8123] [--semua]
 *
 * Keluar dengan kode 1 bila masih ada pelanggaran serious/critical,
 * supaya bisa dipakai sebagai gerbang, bukan sekadar laporan.
 */
import { chromium } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const akar = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const axeSource = readFileSync(resolve(akar, 'node_modules/axe-core/axe.min.js'), 'utf8');

const arg = (nama, baku) =>
    process.argv.find((a) => a.startsWith(`--${nama}=`))?.split('=').slice(1).join('=') ?? baku;

const BASE = arg('url', 'http://localhost:8123');
const SEMUA = process.argv.includes('--semua');

/** Kredensial seeder; hanya dipakai terhadap server pengembangan lokal. */
const ADMIN = { email: 'admin@undanganku.test', password: 'ubah-kata-sandi-ini' };

const halamanPublik = [
    { nama: 'Beranda', path: '/' },
    { nama: 'Daftar tema', path: '/tema' },
    { nama: 'Detail tema', path: '/tema/sage-arch' },
    { nama: 'Paket', path: '/paket' },
    { nama: 'Pesan undangan', path: '/pesan' },
    { nama: 'Cek pesanan', path: '/cek-pesanan' },
    { nama: 'Masuk admin', path: '/masuk' },
];

const halamanAdmin = [
    { nama: 'Dasbor admin', path: '/admin' },
    { nama: 'Pesanan admin', path: '/admin/pesanan' },
    { nama: 'Undangan admin', path: '/admin/undangan' },
    { nama: 'Tema admin', path: '/admin/tema' },
];

async function periksa(page, nama) {
    await page.addScriptTag({ content: axeSource });

    const hasil = await page.evaluate(async () => {
        const r = await window.axe.run(document, {
            resultTypes: ['violations'],
            runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'] },
        });

        return r.violations.map((v) => ({
            id: v.id,
            impact: v.impact,
            help: v.help,
            jumlah: v.nodes.length,
            contoh: v.nodes.slice(0, 3).map((n) => ({
                target: n.target.join(' '),
                ringkas: n.html.slice(0, 160),
            })),
        }));
    });

    return { nama, pelanggaran: hasil };
}

async function main() {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
    const page = await context.newPage();
    const laporan = [];

    for (const h of halamanPublik) {
        await page.goto(BASE + h.path, { waitUntil: 'networkidle' });
        laporan.push(await periksa(page, h.nama));
    }

    // Undangan: sampul dulu, lalu isinya setelah "Buka Undangan" ditekan.
    // Keduanya layar yang berbeda; tamu melihat dua-duanya.
    await page.goto(`${BASE}/sage-arch`, { waitUntil: 'networkidle' });
    laporan.push(await periksa(page, 'Undangan (sampul)'));

    const tombolBuka = page.locator('[data-uk-open]').first();
    if (await tombolBuka.count()) {
        await tombolBuka.click();
        await page.waitForTimeout(1800);
        laporan.push(await periksa(page, 'Undangan (isi)'));
    }

    if (SEMUA) {
        await page.goto(`${BASE}/masuk`, { waitUntil: 'networkidle' });
        await page.fill('input[type=email]', ADMIN.email);
        await page.fill('input[type=password]', ADMIN.password);
        await Promise.all([
            page.waitForURL((u) => !u.pathname.includes('masuk'), { timeout: 15000 }).catch(() => {}),
            page.click('button[type=submit]'),
        ]);
        await page.waitForTimeout(1200);

        if (page.url().includes('masuk')) {
            console.error('! Gagal masuk admin; halaman admin dilewati.');
        } else {
            for (const h of halamanAdmin) {
                await page.goto(BASE + h.path, { waitUntil: 'networkidle' });
                laporan.push(await periksa(page, h.nama));
            }
        }
    }

    await browser.close();

    const berat = ['serious', 'critical'];
    let jumlahBerat = 0;

    for (const { nama, pelanggaran } of laporan) {
        const b = pelanggaran.filter((p) => berat.includes(p.impact));
        const r = pelanggaran.filter((p) => !berat.includes(p.impact));
        jumlahBerat += b.length;

        console.log(`\n=== ${nama} ===`);
        if (pelanggaran.length === 0) {
            console.log('  bersih');
            continue;
        }
        for (const p of b) {
            console.log(`  [${p.impact.toUpperCase()}] ${p.id} (${p.jumlah}x) — ${p.help}`);
            for (const c of p.contoh) console.log(`      ${c.target}\n        ${c.ringkas}`);
        }
        for (const p of r) console.log(`  [${p.impact}] ${p.id} (${p.jumlah}x) — ${p.help}`);
    }

    console.log(`\n--- total pelanggaran serious/critical: ${jumlahBerat} ---`);
    process.exit(jumlahBerat > 0 ? 1 : 0);
}

main().catch((e) => {
    console.error(e);
    process.exit(2);
});
