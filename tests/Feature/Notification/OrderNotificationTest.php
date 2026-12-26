<?php

declare(strict_types=1);

use App\Enums\MagicLinkType;
use App\Enums\OrderStatus;
use App\Mail\AdminOrderNotification;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\User;
use App\Services\Invitation\IssueMagicLink;
use App\Services\Notification\CustomerMessages;
use App\Services\Order\TransitionOrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** @return array{0: Invitation, 1: Order} */
function pesananNotifikasi(OrderStatus $status): array
{
    $invitation = Invitation::factory()->create();
    $order = Order::factory()->create(['invitation_id' => $invitation->id, 'status' => $status]);

    return [$invitation, $order];
}

beforeEach(function () {
    config()->set('undanganku.admin_email', 'admin@undanganku.test');
});

it('memberi tahu admin saat data customer masuk', function () {
    Mail::fake();
    [, $order] = pesananNotifikasi(OrderStatus::WaitingData);

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::DataReceived);

    Mail::assertQueued(AdminOrderNotification::class,
        fn (AdminOrderNotification $mail) => $mail->key === 'data_received'
            && $mail->order->is($order));
});

it('tidak mengirim surat untuk perpindahan yang dilakukan admin sendiri', function () {
    Mail::fake();
    [, $order] = pesananNotifikasi(OrderStatus::Paid);

    // Admin yang memindahkannya sudah tahu; surat di sini hanya menenggelamkan
    // pemberitahuan yang benar-benar butuh tindakan.
    app(TransitionOrderStatus::class)->handle($order, OrderStatus::WaitingData, User::factory()->create());

    Mail::assertNothingQueued();
});

it('memberi tahu admin saat customer minta revisi, lengkap dengan catatannya', function () {
    Mail::fake();
    [$invitation, $order] = pesananNotifikasi(OrderStatus::InReview);
    $token = app(IssueMagicLink::class)->handle($invitation, MagicLinkType::Review)->token;

    $this->post("/review/{$token}/revisi", ['items' => [
        ['section' => 'foto', 'note' => 'Foto sampul tolong diganti.'],
    ]]);

    Mail::assertQueued(AdminOrderNotification::class, function (AdminOrderNotification $mail) {
        return $mail->key === 'revision_requested'
            && str_contains((string) $mail->body, 'Foto sampul tolong diganti.');
    });
});

it('tidak bersurat saat kembali ke pengerjaan tanpa catatan revisi', function () {
    Mail::fake();
    [, $order] = pesananNotifikasi(OrderStatus::InReview);

    app(TransitionOrderStatus::class)->handle($order, OrderStatus::InProgress, User::factory()->create());

    Mail::assertNothingQueued();
});

it('diam saja bila alamat admin belum diisi', function () {
    Mail::fake();
    config()->set('undanganku.admin_email', '');
    [, $order] = pesananNotifikasi(OrderStatus::WaitingData);

    // Lebih baik tidak mengirim apa pun daripada gagal diam-diam ke alamat
    // yang salah.
    app(TransitionOrderStatus::class)->handle($order, OrderStatus::DataReceived);

    Mail::assertNothingQueued();
});

it('menyiapkan pesan yang sesuai tahap pesanan', function (OrderStatus $status, array $expected) {
    [, $order] = pesananNotifikasi($status);

    $keys = collect(app(CustomerMessages::class)->for($order))->pluck('key')->all();

    expect($keys)->toBe($expected);
})->with([
    [OrderStatus::Paid, ['paid']],
    [OrderStatus::WaitingData, ['paid', 'intake_reminder']],
    [OrderStatus::InReview, ['review_ready']],
    [OrderStatus::Published, ['published']],
    [OrderStatus::Inquiry, []],
]);

it('mengisi pesan dengan tautan dan angka yang benar', function () {
    [$invitation, $order] = pesananNotifikasi(OrderStatus::WaitingData);

    $pesan = collect(app(CustomerMessages::class)->for($order))->firstWhere('key', 'intake_reminder');
    $token = $invitation->links()->usable()->first()->token;

    expect($pesan['text'])
        ->toContain($order->code)
        ->toContain($order->client->name)
        ->toContain("/isi/{$token}")
        // Langkah yang belum terisi harus disebut namanya, bukan sekadar
        // "beberapa langkah".
        ->toContain('mempelai');
});

it('mengarahkan tautan WhatsApp ke nomor customer, bukan nomor admin', function () {
    [, $order] = pesananNotifikasi(OrderStatus::Paid);
    $order->client->forceFill(['phone' => '081234567890'])->save();

    $pesan = collect(app(CustomerMessages::class)->for($order->refresh()))->firstWhere('key', 'paid');

    // "08..." harus jadi "628..." supaya wa.me mengenalinya.
    expect($pesan['url'])->toStartWith('https://wa.me/6281234567890?text=');
});

it('tidak menawarkan pesan yang butuh undangan bila undangannya belum ada', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Paid, 'invitation_id' => null]);

    expect(app(CustomerMessages::class)->for($order))->toBe([]);
});
