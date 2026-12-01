<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool { return true; }

    public function view(User $user, Shipment $s): bool
    {
        return $user->isStaff() || $s->customer_id === $user->id;
    }

    public function create(User $user): bool { return $user->isStaff(); }
    public function update(User $user, Shipment $s): bool { return $user->isStaff(); }
    public function delete(User $user, Shipment $s): bool { return $user->isAdmin(); }
}
