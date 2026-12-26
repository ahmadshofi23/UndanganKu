<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Services\Invitation\SectionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();
});

/**
 * Pasang satu section fase 2 ke tema yang dipakai undangan demo.
 *
 * Mengganti bila section itu sudah ada di konfigurasi tema, bukan menambah:
 * tema demo sudah memasang story dan particles, dan dua salinan section yang
 * sama akan membuat hitungan di test menyesatkan.
 */
function pasangSection(Invitation $invitation, string $key, string $variant, array $options = []): void
{
    $version = $invitation->themeVersion;
    $config = $version->config;

    $entry = ['key' => $key, 'variant' => $variant, 'options' => $options];
    $index = collect($config['sections'])->search(fn (array $s) => $s['key'] === $key);

    if ($index === false) {
        $config['sections'][] = $entry;
    } else {
        $config['sections'][$index] = $entry;
    }

    $version->forceFill(['config' => $config])->save();

    app(SectionRegistry::class)->flush();
}

/**
 * Markup badan halaman saja.
 *
 * Token CSS disematkan sebagai <style> di <head> dan memuat semua nama
 * kelas, jadi mencari posisi kelas di seluruh dokumen akan mengukur urutan
 * stylesheet, bukan urutan section.
 */
function badan(string $html): string
{
    $start = strpos($html, '<body');

    return $start === false ? $html : substr($html, $start);
}

it('merender cerita sebagai linimasa', function () {
    $this->invitation->stories()->delete();
    $this->invitation->stories()->create([
        'date_label' => 'Maret 2019',
        'title' => 'Pertemuan pertama',
        'body' => 'Kami bertemu di sebuah pernikahan teman.',
        'sort_order' => 0,
    ]);

    pasangSection($this->invitation, 'story', 'story-timeline');

    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('Perjalanan Kami')
        ->assertSee('Pertemuan pertama')
        ->assertSee('Maret 2019');
});

it('menyembunyikan tanggal cerita bila dimatikan', function () {
    $this->invitation->stories()->delete();
    $this->invitation->stories()->create([
        'date_label' => 'Maret 2019',
        'title' => 'Pertemuan pertama',
        'sort_order' => 0,
    ]);

    pasangSection($this->invitation, 'story', 'story-timeline', ['show_dates' => false]);

    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('Pertemuan pertama')
        ->assertDontSee('Maret 2019');
});

it('melewati cerita bila belum ada isinya', function () {
    $this->invitation->stories()->delete();
    pasangSection($this->invitation, 'story', 'story-timeline');

    // Section tanpa data tidak boleh meninggalkan judul kosong di halaman.
    $this->get('/sage-arch')->assertOk()->assertDontSee('Perjalanan Kami');
});

it('menyebut nama warna dresscode, bukan hanya kotaknya', function () {
    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'dresscode' => [
            'colors' => [['hex' => '#8A9A5B', 'name' => 'Sage']],
            'note' => 'Nuansa hijau lembut.',
        ],
    ]])->save();

    pasangSection($this->invitation, 'dresscode', 'dresscode-swatch');

    // Tamu dengan buta warna tidak bisa membedakan kotak satu dari lainnya.
    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('Sage')
        ->assertSee('Nuansa hijau lembut.');
});

it('merender daftar turut mengundang', function () {
    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'turut_mengundang' => ['Keluarga Besar Hadi Santoso', 'Keluarga Besar Pratama'],
    ]])->save();

    pasangSection($this->invitation, 'turut_mengundang', 'turut-list');

    $this->get('/sage-arch')
        ->assertOk()
        ->assertSee('Turut Mengundang')
        ->assertSee('Keluarga Besar Pratama');
});

it('menautkan siaran langsung tanpa menyematkan pemutar', function () {
    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'livestream' => ['url' => 'https://youtube.com/live/abc', 'platform' => 'YouTube'],
    ]])->save();

    pasangSection($this->invitation, 'livestream', 'livestream-button');

    $response = $this->get('/sage-arch')->assertOk();

    $response->assertSee('https://youtube.com/live/abc', escape: false)
        ->assertSee('Tonton Siaran');

    // Pemutar tersemat akan menarik ratusan kilobyte skrip pihak ketiga.
    expect($response->getContent())->not->toContain('<iframe');
});

it('tidak memuat iframe video sebelum tamu menekan putar', function () {
    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
    ]])->save();

    pasangSection($this->invitation, 'video', 'video-thumbnail');

    $response = $this->get('/sage-arch')->assertOk();

    expect($response->getContent())
        ->toContain('data-uk-video')
        ->toContain('i.ytimg.com/vi/dQw4w9WgXcQ')
        ->not->toContain('<iframe');
});

it('tidak merender video bila URL-nya tidak dikenali', function () {
    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'video_url' => 'https://contoh.test/video.mp4',
    ]])->save();

    pasangSection($this->invitation, 'video', 'video-embed');

    $this->get('/sage-arch')->assertOk()->assertDontSee('uk-video__frame', escape: false);
});

it('membatasi jumlah partikel sesuai kepadatan', function (string $density, int $expected) {
    pasangSection($this->invitation, 'particles', 'particles-petal', ['density' => $density]);

    $html = $this->get('/sage-arch')->assertOk()->getContent();

    // Dokumen 06 mematok maksimal 18 elemen; angkanya harus benar di HTML
    // yang terkirim, bukan sekadar di gaya yang bisa ditimpa tema.
    expect(substr_count($html, 'uk-particles__bit'))->toBe($expected);
})->with([
    ['low', 7],
    ['medium', 12],
    ['high', 18],
]);

it('menaruh section tanpa angka urut pada posisi bakunya', function () {
    $version = $this->invitation->themeVersion;
    $config = $version->config;

    // Konfigurasi tanpa `order` sama sekali, ditulis dengan urutan terbalik.
    $config['sections'] = [
        ['key' => 'closing', 'variant' => 'closing-ornament', 'options' => []],
        ['key' => 'dresscode', 'variant' => 'dresscode-text', 'options' => []],
        ['key' => 'cover', 'variant' => 'cover-arch', 'options' => []],
        ['key' => 'events', 'variant' => 'events-card', 'options' => []],
    ];
    $version->forceFill(['config' => $config])->save();

    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'dresscode' => ['note' => 'Busana muslim.'],
    ]])->save();

    $html = badan($this->get('/sage-arch')->assertOk()->getContent());

    $posisi = collect(['uk-cover', 'uk-events', 'uk-dresscode', 'uk-closing'])
        ->map(fn (string $class) => strpos($html, $class));

    // Tanpa urutan baku, section tanpa angka jatuh ke 0 dan mendahului
    // sampul — tidak terlihat saat menulis konfigurasi, sangat terlihat oleh tamu.
    expect($posisi->all())->toBe($posisi->sort()->values()->all());
});

it('tetap menghormati angka urut yang ditulis tema', function () {
    $version = $this->invitation->themeVersion;
    $config = $version->config;

    $config['sections'] = [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 50, 'options' => []],
        ['key' => 'closing', 'variant' => 'closing-ornament', 'order' => 10, 'options' => []],
    ];
    $version->forceFill(['config' => $config])->save();

    $html = badan($this->get('/sage-arch')->assertOk()->getContent());

    expect(strpos($html, 'uk-closing'))->toBeLessThan(strpos($html, 'uk-cover'));
});

it('menyisipkan section baru di antara tetangganya pada tema yang sudah menulis angka urut', function () {
    $version = $this->invitation->themeVersion;
    $config = $version->config;

    // Tema lama: semua section punya angka urut. Section fase 2 ditambahkan
    // tanpa angka — kasus yang paling mungkin terjadi saat tema diperbarui.
    $config['sections'] = [
        ['key' => 'cover', 'variant' => 'cover-arch', 'order' => 1, 'options' => []],
        ['key' => 'events', 'variant' => 'events-card', 'order' => 2, 'options' => []],
        ['key' => 'gallery', 'variant' => 'gallery-grid', 'order' => 3, 'options' => []],
        ['key' => 'closing', 'variant' => 'closing-ornament', 'order' => 4, 'options' => []],
        ['key' => 'dresscode', 'variant' => 'dresscode-text', 'options' => []],
    ];
    $version->forceFill(['config' => $config])->save();

    $this->invitation->forceFill(['settings' => [
        ...$this->invitation->settings ?? [],
        'dresscode' => ['note' => 'Busana muslim.'],
    ]])->save();

    $html = badan($this->get('/sage-arch')->assertOk()->getContent());

    // Menurut dokumen 06, dresscode berada setelah gallery dan sebelum
    // penutup — bukan ditumpuk di ujung halaman.
    expect(strpos($html, 'uk-gallery'))->toBeLessThan(strpos($html, 'uk-dresscode'))
        ->and(strpos($html, 'uk-dresscode'))->toBeLessThan(strpos($html, 'uk-closing'));
});
