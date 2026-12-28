<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Invitation $invitation): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $user->is_active;
    }

    /**
     * Menerbitkan membuat undangan terlihat semua tamu dan memulai masa
     * aktifnya — keputusan admin, bukan editor.
     */
    public function publish(User $user, Invitation $invitation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /**
     * Memperpanjang menggeser tanggal mati undangan dan biasanya
     * menyertakan uang — sekelas menerbitkan, bukan menyunting.
     */
    public function extend(User $user, Invitation $invitation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /** Domain kustom mengubah alamat publik undangan — setara menerbitkan. */
    public function manageDomain(User $user, Invitation $invitation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function manageGuests(User $user, Invitation $invitation): bool
    {
        return $user->is_active;
    }
}
