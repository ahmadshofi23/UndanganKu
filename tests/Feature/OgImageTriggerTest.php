<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Enums\VersionStatus;
use App\Jobs\GenerateOgImage;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Theme;
use App\Models\ThemeVersion;
use App\Models\User;
use App\Services\Invitation\IssueMagicLink;
use Database\Seeders\SectionVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function undanganPortal(): array
{
    $invitation = Invitation::factory()->create();
    Order::factory()->create([
        'invitation_id' => $invitation->id,
        'status' => OrderStatus::WaitingData,
    ]);
    $link = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::DataIntake);

    return [$invitation, $link->token];
}

beforeEach(function (): void {
    Queue::fake();
});

// Pemindahan versi menolak versi terbit yang tidak lolos PublishValidator,
// dan validator butuh daftar varian yang nyata.
function siapkanVarian(): void
{
    test()->seed(SectionVariantSeeder::class);
}

// ------------------------------------------------- autosave portal

it('membuat ulang gambar OG setelah customer mengubah nama mempelai', function (): void {
    [$invitation, $token] = undanganPortal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'persons',
        'payload' => ['persons' => [
            ['role' => 'bride', 'nickname' => 'Erna', 'full_name' => 'Erna Wati'],
            ['role' => 'groom', 'nickname' => 'Dimas', 'full_name' => 'Dimas Putra'],
        ]],
    ])->assertNoContent();

    Queue::assertPushed(
        GenerateOgImage::class,
        fn (GenerateOgImage $job): bool => $job->invitationId === $invitation->id,
    );
});

it('membuat ulang gambar OG setelah customer mengubah tanggal acara', function (): void {
    [$invitation, $token] = undanganPortal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'events',
        'payload' => ['events' => [[
            'name' => 'Akad Nikah',
            'starts_at' => '2027-04-26 09:00',
            'is_primary' => true,
            'venue_name' => 'Masjid Agung',
        ]]],
    ])->assertNoContent();

    Queue::assertPushed(GenerateOgImage::class);
});

it('menunda pembuatannya supaya ketikan beruntun jadi satu render', function (): void {
    [, $token] = undanganPortal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'persons',
        'payload' => ['persons' => [
            ['role' => 'bride', 'nickname' => 'Erna', 'full_name' => 'Erna Wati'],
            ['role' => 'groom', 'nickname' => 'Dimas', 'full_name' => 'Dimas Putra'],
        ]],
    ]);

    Queue::assertPushed(
        GenerateOgImage::class,
        fn (GenerateOgImage $job): bool => $job->delay !== null,
    );
});

it('tidak membuatnya ulang untuk langkah yang tidak terbaca gambar OG', function (): void {
    [, $token] = undanganPortal();

    $this->patchJson("/isi/{$token}", [
        'step' => 'music',
        'payload' => ['music' => ['enabled' => false]],
    ]);

    Queue::assertNotPushed(GenerateOgImage::class);
});

// ------------------------------------------------- tema diganti

it('membuat ulang gambar OG setelah tema undangan diganti', function (): void {
    $invitation = Invitation::factory()->create();
    $lain = ThemeVersion::factory()->for(Theme::factory()->create())->create([
        'version' => 1,
        'status' => VersionStatus::Published,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.invitations.appearance', $invitation->slug), [
            'theme_version_id' => $lain->id,
            'theme_overrides' => [],
        ]);

    Queue::assertPushed(
        GenerateOgImage::class,
        fn (GenerateOgImage $job): bool => $job->invitationId === $invitation->id,
    );
});

// ------------------------------------------------- pindah versi tema

it('membuat ulang gambar OG untuk tiap undangan yang dipindahkan versinya', function (): void {
    siapkanVarian();

    $theme = Theme::factory()->create(['slug' => 'sage-arch']);
    $v1 = ThemeVersion::factory()->for($theme)->create([
        'version' => 1,
        'status' => VersionStatus::Archived,
    ]);
    ThemeVersion::factory()->for($theme)->create([
        'version' => 2,
        'status' => VersionStatus::Published,
        'config' => $v1->config,
    ]);

    foreach (['satu', 'dua'] as $slug) {
        Invitation::factory()->create(['theme_version_id' => $v1->id, 'slug' => $slug]);
    }

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.themes.versions.move', 'sage-arch'), ['slugs' => ['satu', 'dua']]);

    Queue::assertPushed(GenerateOgImage::class, 2);
});
