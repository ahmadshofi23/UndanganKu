<?php

declare(strict_types=1);

use App\Enums\ThemeStatus;
use App\Models\Order;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

it('menampilkan beranda beserta tema dan paket', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Home')
            ->has('featuredThemes')
            ->has('packages'));
});

it('menyajikan tema katalog sebagai larik, bukan dibungkus data', function () {
    // Kontrak dokumen 04: props.themes adalah Array, bukan { data: [...] }.
    $this->get(route('themes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/ThemeCatalog')
            ->has('themes', Theme::selectable()->count(), fn (Assert $theme) => $theme
                ->hasAll(['id', 'name', 'slug', 'category', 'tier', 'thumbnail', 'demo_url', 'event_types', 'detail_url'])));
});

it('menyaring katalog berdasarkan jenis acara', function () {
    $this->get(route('themes.index', ['event_type' => 'wedding']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.event_type', 'wedding')
            ->has('themes', Theme::selectable()->forEventType('wedding')->count()));
});

it('menghitung facet dari semua tema, bukan dari hasil tersaring', function () {
    // Kalau dihitung dari hasil tersaring, memilih satu filter akan
    // membuat pilihan lainnya menghilang.
    $semua = $this->get(route('themes.index'))
        ->viewData('page')['props']['facets']['event_types'];

    $tersaring = $this->get(route('themes.index', ['tier' => 'premium']))
        ->viewData('page')['props']['facets']['event_types'];

    expect($tersaring)->toEqual($semua);
});

it('membuka detail tema', function () {
    $theme = Theme::selectable()->firstOrFail();

    $this->get(route('themes.show', ['theme' => $theme->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/ThemeDetail')
            ->where('theme.slug', $theme->slug)
            ->has('packages')
            ->has('related'));
});

it('menyembunyikan tema yang sudah dipensiunkan dari tautan langsung', function () {
    $theme = Theme::selectable()->firstOrFail();
    $theme->forceFill(['status' => ThemeStatus::Retired])->save();

    $this->get(route('themes.show', ['theme' => $theme->slug]))->assertNotFound();
});

it('menampilkan halaman paket', function () {
    $this->get(route('packages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Public/Packages')->has('packages'));
});

it('membawa tema pilihan dari katalog ke form pemesanan', function () {
    $this->get(route('order.create', ['tema' => 'sage-arch']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/OrderForm')
            ->where('preselect.theme', 'sage-arch'));
});

it('menemukan pesanan dengan kode dan nomor yang cocok', function () {
    $order = Order::factory()->create();
    $order->client->forceFill(['phone' => '6281234567890'])->save();

    $this->post(route('order.track.lookup'), ['code' => $order->code, 'phone' => '081234567890'])
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/TrackOrder')
            ->where('order.code', $order->code)
            ->where('notFound', false));
});

it('tidak memberi tahu apa pun bila nomornya tidak cocok', function () {
    // Kode pesanan pendek dan bisa ditebak, sementara halaman ini
    // memperlihatkan nama dan tanggal acara. Keduanya harus cocok.
    $order = Order::factory()->create();
    $order->client->forceFill(['phone' => '6281234567890'])->save();

    $this->post(route('order.track.lookup'), ['code' => $order->code, 'phone' => '089999999999'])
        ->assertInertia(fn (Assert $page) => $page->where('order', null)->where('notFound', true));
});

it('menerima kode pesanan yang diketik huruf kecil', function () {
    $order = Order::factory()->create();
    $order->client->forceFill(['phone' => '6281234567890'])->save();

    $this->post(route('order.track.lookup'), [
        'code' => mb_strtolower($order->code),
        'phone' => '0812-3456-7890',
    ])->assertInertia(fn (Assert $page) => $page->where('order.code', $order->code));
});
