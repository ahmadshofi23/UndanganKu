<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ThemeTier;
use App\Models\Client;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\SectionVariant;
use App\Models\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

it('menyemai seluruh data fondasi', function () {
    expect(Theme::selectable()->count())->toBe(3)
        ->and(Package::active()->count())->toBe(3)
        ->and(SectionVariant::count())->toBeGreaterThan(50)
        ->and(Invitation::where('is_demo', true)->count())->toBe(3);
});

it('menyimpan waktu acara dalam UTC dan menampilkannya di zona acara', function () {
    $event = Invitation::where('slug', 'sage-arch')->firstOrFail()->primaryEvent;

    expect($event->starts_at->format('H:i'))->toBe('01:00')        // UTC
        ->and($event->startsAtLocal()->format('H:i'))->toBe('08:00') // WIB
        ->and($event->timezoneLabel())->toBe('WIB');
});

it('menggabungkan override tema tanpa menghapus token lain', function () {
    $invitation = Invitation::where('slug', 'sage-arch')->firstOrFail();

    // Dibaca dari temanya, bukan ditulis tangan: yang diuji di sini
    // adalah token lain selamat, bukan warnanya kebetulan sekian.
    $aksenAsli = $invitation->resolvedConfig()['tokens']['color']['accent'];

    $invitation->theme_overrides = ['tokens' => ['color' => ['primary' => '#112233']]];

    $config = $invitation->resolvedConfig();

    expect($config['tokens']['color']['primary'])->toBe('#112233')
        ->and($config['tokens']['color']['accent'])->toBe($aksenAsli)
        ->and($config['sections'])->not->toBeEmpty();
});

it('mengganti array secara utuh, bukan menggabung per elemen', function () {
    $merged = Invitation::deepMerge(
        ['sections' => [['key' => 'cover'], ['key' => 'profile']]],
        ['sections' => [['key' => 'cover']]],
    );

    expect($merged['sections'])->toHaveCount(1);
});

it('hanya mengizinkan transisi status yang sah', function () {
    expect(OrderStatus::Inquiry->canTransitionTo(OrderStatus::Paid))->toBeTrue()
        ->and(OrderStatus::Inquiry->canTransitionTo(OrderStatus::Published))->toBeFalse()
        ->and(OrderStatus::Archived->allowedTransitions())->toBeEmpty();
});

it('membatasi tema sesuai tier paket', function () {
    expect(ThemeTier::Basic->allows(ThemeTier::Premium))->toBeFalse()
        ->and(ThemeTier::Exclusive->allows(ThemeTier::Basic))->toBeTrue();
});

it('menyimpan slug undangan dalam huruf kecil', function () {
    $invitation = Invitation::factory()->create(['slug' => 'Erna-Dimas']);

    expect($invitation->slug)->toBe('erna-dimas')
        ->and(Invitation::bySlug('ERNA-DIMAS')->exists())->toBeTrue();
});

it('menormalkan nomor telepon ke format 62', function () {
    expect(Client::normalizePhone('081234567890'))->toBe('6281234567890')
        ->and(Client::normalizePhone('+62 812-3456-7890'))->toBe('6281234567890')
        ->and(Client::normalizePhone('81234567890'))->toBe('6281234567890');
});
