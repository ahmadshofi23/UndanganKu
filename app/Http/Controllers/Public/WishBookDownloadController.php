<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Invitation\WishBook;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan buku ucapan untuk customer.
 *
 * Penjaganya tanda tangan URL, bukan pemeriksaan ulang kode dan nomor.
 * Tautannya dibuat saat customer baru saja lolos di /cek-pesanan dan
 * berumur pendek: tidak ada kredensial baru yang harus diterbitkan,
 * disimpan atau dicabut, dan tautan yang terlanjur tersalin ke mana-mana
 * mati dengan sendirinya.
 */
class WishBookDownloadController extends Controller
{
    public function __invoke(Order $order, WishBook $book): Response
    {
        $invitation = $order->invitation;

        abort_if($invitation === null || $invitation->published_at === null, 404);

        return $book->render($invitation)->download($book->filename($invitation));
    }
}
