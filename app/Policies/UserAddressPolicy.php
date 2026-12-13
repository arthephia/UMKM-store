<?php

namespace App\Policies;

use App\Models\UserAddress;
use App\Models\User;

class UserAddressPolicy
{
    /** Pengguna hanya boleh mengelola alamatnya sendiri. */
    public function manage(User $user, UserAddress $address): bool
    {
        return $address->user_id !== null && $address->user_id === $user->id;
    }
}