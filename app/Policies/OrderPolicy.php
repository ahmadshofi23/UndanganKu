<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Editor mengerjakan pesanan; hal yang menyangkut uang dan pembatalan
 * hanya untuk admin (dokumen 09 §12).
 */
class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Order $order): bool
    {
        return $user->is_active;
    }

    public function transition(User $user, Order $order): bool
    {
        return $user->is_active;
    }

    /** Mencatat pembayaran menyentuh laporan pendapatan. */
    public function recordPayment(User $user, Order $order): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
